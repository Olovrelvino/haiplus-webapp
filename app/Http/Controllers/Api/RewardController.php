<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Support\AuditLog;
use App\Support\PublicId;
use App\Support\RewardImage;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RewardController extends Controller
{
    public const FIELDS = ['rewards.public_id as id', 'programs.public_id as program_id', 'rewards.name',
        'reward_type', 'point_cost', 'stock', 'stock_reserved', 'starts_at', 'expires_at', 'is_active',
        'per_member_quota', 'minimum_program_day', 'fulfillment', 'voucher_valid_days', 'terms', 'info',
        'how_to_use', 'image_path'];

    public function memberIndex(Request $request, string $membership): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);

        return response()->json($this->memberEligibleQuery($member)->orderBy('rewards.id')
            ->simplePaginate(15, self::FIELDS)->through($this->serialize(...)));
    }

    public function memberShow(Request $request, string $membership, string $reward): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);

        return response()->json(['data' => $this->serialize($this->memberEligibleQuery($member)
            ->where('rewards.public_id', $reward)->firstOrFail(self::FIELDS))]);
    }

    private function memberEligibleQuery(object $member): Builder
    {
        $today = CarbonImmutable::today($member->program->timezone)->toDateString();
        $day = (int) CarbonImmutable::parse($member->start_date, $member->program->timezone)
            ->diffInDays(CarbonImmutable::today($member->program->timezone)) + 1;
        $query = $this->query()->where('rewards.program_id', $member->program_id)->where('is_active', true)
            ->where('minimum_program_day', '<=', max(0, $day))
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        if ($member->status !== 'active' || $today < $member->start_date || $today > $member->end_date) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['program' => ['nullable', PublicId::RULE], 'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive']]);
        $search = trim((string) ($filters['q'] ?? ''));
        $query = $this->query()
            ->when($filters['program'] ?? null, fn ($query, $program) => $query->where('programs.public_id', $program))
            ->when($search !== '', fn ($query) => $query->where('rewards.name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($filters['status'] ?? null, fn ($query, $state) => $query->where('is_active', $state === 'active'));

        return response()->json($query->orderByDesc('rewards.id')->simplePaginate(15, self::FIELDS)->through($this->serialize(...)));
    }

    public function show(string $reward): JsonResponse
    {
        return response()->json(['data' => $this->serialize($this->query()->where('rewards.public_id', $reward)->firstOrFail(self::FIELDS))]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        return DB::transaction(function () use ($request, $data): JsonResponse {
            $id = DB::table('rewards')->insertGetId($data);
            AuditLog::record($request->user()->id, 'reward.created', 'reward', $id, $request->input('reason'), [], $data);

            return response()->json(['data' => $this->serialize($this->query()->where('rewards.id', $id)->first(self::FIELDS))], 201);
        }, 3);
    }

    public function update(Request $request, string $reward): JsonResponse
    {
        $data = $this->validated($request);
        $imageChanged = array_key_exists('image_path', $data);

        return DB::transaction(function () use ($request, $reward, $data, $imageChanged): JsonResponse {
            $record = DB::table('rewards')->where('public_id', $reward)->whereNull('archived_at')->lockForUpdate()->first();
            abort_if($record === null, 404);
            abort_if($data['stock'] < $record->stock_reserved, 409, 'Stock is already reserved.');
            $hasClaims = DB::table('reward_claims')->where('reward_id', $record->id)->exists();
            abort_if($hasClaims && ((int) $record->program_id !== $data['program_id']
                || $record->reward_type !== $data['reward_type']), 409, 'Claimed rewards retain their program and type.');
            $oldImagePath = $record->image_path;
            DB::table('rewards')->where('id', $record->id)->update($data);
            AuditLog::record($request->user()->id, 'reward.updated', 'reward', $record->id,
                $request->input('reason'), array_intersect_key((array) $record, $data), $data);
            if ($imageChanged && $oldImagePath && $oldImagePath !== $data['image_path']) {
                RewardImage::delete($oldImagePath);
            }

            return $this->show($reward);
        }, 3);
    }

    public function destroy(Request $request, string $reward): Response
    {
        $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $reward): void {
            $record = DB::table('rewards')->where('public_id', $reward)->lockForUpdate()->first();
            abort_if($record === null, 404);
            if ($record->archived_at !== null) {
                return;
            }
            DB::table('rewards')->where('id', $record->id)->update(['is_active' => false, 'archived_at' => now()]);
            AuditLog::record($request->user()->id, 'reward.archived', 'reward', $record->id,
                $request->input('reason'), ['is_active' => $record->is_active], ['is_active' => false]);
        }, 3);

        return response()->noContent();
    }

    private function query(): Builder
    {
        return DB::table('rewards')->leftJoin('programs', 'programs.id', '=', 'rewards.program_id')
            ->whereNull('archived_at');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'program_id' => ['required', PublicId::RULE],
            'name' => ['required', 'string', 'max:255'],
            'reward_type' => ['required', 'in:voucher,discount,gift'],
            'point_cost' => ['required', 'integer', 'between:1,2147483647'],
            'stock' => ['required', 'integer', 'between:0,2147483647'],
            'starts_at' => ['required', 'date', 'after_or_equal:1970-01-01T00:00:01Z', 'before_or_equal:2038-01-19T03:14:07Z'],
            'expires_at' => ['required', 'date', 'after:starts_at', 'before_or_equal:2038-01-19T03:14:07Z'],
            'is_active' => ['required', 'boolean'],
            'per_member_quota' => ['required', 'integer', 'between:1,1000'],
            'minimum_program_day' => ['required', 'integer', 'between:1,65535'],
            'fulfillment' => ['required', 'in:manual'],
            'voucher_valid_days' => ['required', 'integer', 'between:1,365'],
            'terms' => ['required', 'string', 'max:5000'],
            'info' => ['nullable', 'string', 'max:5000'],
            'how_to_use' => ['nullable', 'string', 'max:5000'],
            'image' => array_merge(['nullable'], RewardImage::validationRules()),
            'remove_image' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        unset($data['reason']);
        $program = Program::query()->where('public_id', $data['program_id'])->firstOrFail();
        if ($data['minimum_program_day'] > $program->duration_days) {
            throw ValidationException::withMessages(['minimum_program_day' => 'The day exceeds program duration.']);
        }
        $data['program_id'] = $program->id;
        foreach (['starts_at', 'expires_at'] as $field) {
            $data[$field] = CarbonImmutable::parse($data[$field])->utc();
        }
        $data['info'] = $data['info'] ?? null;
        $data['how_to_use'] = $data['how_to_use'] ?? null;
        $image = $data['image'] ?? null;
        $removeImage = filter_var($data['remove_image'] ?? false, FILTER_VALIDATE_BOOLEAN);
        unset($data['image'], $data['remove_image']);
        if ($image) {
            $data['image_path'] = RewardImage::store($image);
        } elseif ($removeImage) {
            $data['image_path'] = null;
        }

        return $data;
    }

    private function serialize(object $reward): object
    {
        $reward->is_active = (bool) $reward->is_active;
        foreach (['point_cost', 'stock', 'stock_reserved', 'per_member_quota', 'minimum_program_day', 'voucher_valid_days'] as $field) {
            $reward->{$field} = (int) $reward->{$field};
        }
        foreach (['starts_at', 'expires_at'] as $field) {
            $reward->{$field} = $reward->{$field} === null ? null : CarbonImmutable::parse($reward->{$field}, 'UTC')->toIso8601String();
        }
        $reward->image_url = RewardImage::url($reward->image_path);
        unset($reward->image_path);

        return $reward;
    }
}
