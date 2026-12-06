<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramMember;
use App\Models\User;
use App\Support\AccountActivation;
use App\Support\AuditLog;
use App\Support\AutomaticMissionAssignment;
use App\Support\IndonesianPhone;
use App\Support\PublicId;
use App\Support\SelfRegistration;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProgramMemberController extends Controller
{
    public function update(Request $request, string $programMember): JsonResponse
    {
        $data = $request->validate(['start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000']]);

        return DB::transaction(function () use ($request, $programMember, $data): JsonResponse {
            $member = ProgramMember::query()->forKol()->where('public_id', $programMember)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($member->status, ['invited', 'approved'], true) && $member->joined_at === null, 409);
            $days = CarbonImmutable::parse($data['start_date'])->diffInDays(CarbonImmutable::parse($data['end_date'])) + 1;
            abort_unless((int) $days === (int) $member->program->duration_days, 422);
            $before = $member->only(['start_date', 'end_date']);
            $member->forceFill(['start_date' => $data['start_date'], 'end_date' => $data['end_date']])->save();
            AuditLog::record($request->user()->id, 'program_member.updated', 'program_member', $member->id, $data['reason'],
                $before, $member->only(['start_date', 'end_date']));

            return response()->json(['data' => ['id' => $member->public_id] + $member->only(['start_date', 'end_date', 'status'])]);
        }, 3);
    }

    public function transition(Request $request, string $programMember): Response
    {
        $data = $request->validate(['status' => ['required', 'in:approved,active,suspended,rejected,completed'],
            'reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $programMember, $data): void {
            $member = ProgramMember::query()->forKol()->where('public_id', $programMember)->lockForUpdate()->firstOrFail();
            if ($data['status'] === 'approved' && $member->self_registered_at !== null) {
                SelfRegistration::approve($member, $request->user()->id, $data['reason']);

                return;
            }
            $allowed = ['invited' => ['approved', 'rejected'], 'approved' => ['suspended', 'rejected'],
                'active' => ['suspended', 'completed'], 'suspended' => ['active', 'rejected']];
            if ($member->status === $data['status']) {
                return;
            }
            abort_unless(in_array($data['status'], $allowed[$member->status] ?? [], true), 409);
            if ($data['status'] === 'active') {
                abort_unless($member->joined_at !== null && $member->user->status === 'active', 409);
            }
            if ($data['status'] === 'completed') {
                abort_unless(CarbonImmutable::today($member->program->timezone)->toDateString() >= $member->end_date, 409);
            }
            $before = $member->status;
            $member->forceFill(['status' => $data['status']])->save();
            if ($data['status'] === 'active') {
                AutomaticMissionAssignment::forMember($member, $request->user()->id);
            }
            AuditLog::record($request->user()->id, 'program_member.transitioned', 'program_member', $member->id,
                $data['reason'], ['status' => $before], ['status' => $data['status']]);
        }, 3);

        return response()->noContent();
    }

    public function updateAccount(Request $request, string $account): JsonResponse
    {
        abort_if(array_diff(array_keys($request->all()), ['name', 'phone', 'reason']), 422);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'],
            'phone' => ['sometimes', 'required', 'string', 'max:32'], 'reason' => ['sometimes', 'required', 'string', 'max:1000']]);

        return DB::transaction(function () use ($request, $account, $data): JsonResponse {
            $user = User::query()->where('role', User::MEMBER)->where('public_id', $account)->lockForUpdate()->firstOrFail();
            $before = $user->only(['name', 'phone']);
            if (isset($data['phone'])) {
                $phone = IndonesianPhone::normalize($data['phone']);
                if (User::query()->where('phone_e164', $phone)->where('id', '<>', $user->id)->exists()) {
                    throw ValidationException::withMessages(['phone' => ['Nomor HP sudah digunakan.']]);
                }
                if ($phone !== $user->phone_e164) {
                    $user->forceFill(['phone' => $phone, 'phone_e164' => $phone, 'phone_verified_at' => null,
                        'auth_version' => $user->auth_version + 1]);
                    AccountActivation::revoke($user->id);
                }
            }
            $user->forceFill(['name' => $data['name']])->save();
            AuditLog::record($request->user()->id, 'member_account.updated', 'user', $user->id,
                $data['reason'] ?? 'Admin memperbarui nama atau nomor HP Member KOL.', $before, $user->only(['name', 'phone']));

            return response()->json(['data' => ['id' => $user->public_id, 'name' => $user->name, 'phone' => $user->phone_e164 ?? $user->phone]],
                200, ['Cache-Control' => 'no-store']);
        }, 3);
    }

    public function programs(): JsonResponse
    {
        $programs = Program::query()->select(['public_id', 'name', 'duration_days', 'timezone', 'status'])
            ->orderBy('id')->simplePaginate(25)
            ->through(fn (Program $program) => ['id' => $program->public_id] + $program->only(['name', 'duration_days', 'timezone', 'status']));

        return response()->json($programs, 200, ['Cache-Control' => 'no-store']);
    }

    public function storeProgram(Request $request): JsonResponse
    {
        abort_if(array_diff(array_keys($request->all()), ['name', 'duration_days', 'timezone', 'status']), 422);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'duration_days' => ['required', 'integer', 'between:1,365'],
            'timezone' => ['required', 'string', 'timezone', 'max:64'],
            'status' => ['required', 'in:draft,active,archived'],
        ]);

        $program = DB::transaction(function () use ($request, $data): Program {
            $program = new Program;
            $program->forceFill([
                'public_id' => (string) Str::uuid(),
                'name' => trim($data['name']),
                'duration_days' => (int) $data['duration_days'],
                'timezone' => $data['timezone'],
                'status' => $data['status'],
            ])->save();

            AuditLog::record($request->user()->id, 'program.created', 'program', $program->id,
                'Operational program created.', [], $program->only(['name', 'duration_days', 'timezone', 'status']));

            return $program;
        }, 3);

        return response()->json(['data' => ['id' => $program->public_id] + $program->only(['name', 'duration_days', 'timezone', 'status'])], 201);
    }

    public function updateProgram(Request $request, string $program): JsonResponse
    {
        abort_if(array_diff(array_keys($request->all()), ['name', 'status', 'reason']), 422);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'in:draft,active,archived'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        abort_unless(isset($data['name']) || isset($data['status']), 422);

        $updated = DB::transaction(function () use ($request, $program, $data): Program {
            $record = Program::query()->where('public_id', $program)->lockForUpdate()->firstOrFail();
            $before = $record->only(['name', 'status']);
            if (isset($data['name'])) {
                $record->name = trim($data['name']);
            }
            if (isset($data['status'])) {
                $record->status = $data['status'];
            }
            $record->save();

            AuditLog::record($request->user()->id, 'program.updated', 'program', $record->id,
                $data['reason'], $before, $record->only(['name', 'status']));

            return $record;
        }, 3);

        return response()->json(['data' => ['id' => $updated->public_id] + $updated->only(['name', 'duration_days', 'timezone', 'status'])]);
    }

    public function accounts(): JsonResponse
    {
        return response()->json(User::query()->where('role', User::MEMBER)->orderByDesc('id')
            ->select(['public_id', 'name', 'status'])->simplePaginate(25)
            ->through(fn (User $user) => ['id' => $user->public_id] + $user->only(['name', 'status'])),
            200, ['Cache-Control' => 'no-store']);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['bail', 'required', 'string', PublicId::RULE, Rule::exists('users', 'public_id')->where('role', User::MEMBER)],
            'program_id' => ['bail', 'required', 'string', PublicId::RULE, 'exists:programs,public_id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        $member = DB::transaction(function () use ($request, $data): ProgramMember {
            $user = User::query()->where('role', User::MEMBER)->where('public_id', $data['user_id'])->lockForUpdate()->firstOrFail();
            $program = Program::query()->where('public_id', $data['program_id'])->firstOrFail();
            $days = CarbonImmutable::parse($data['start_date'], 'UTC')->diffInDays(CarbonImmutable::parse($data['end_date'], 'UTC')) + 1;

            if ((int) $days !== (int) $program->duration_days) {
                throw ValidationException::withMessages(['end_date' => ['The dates must match the configured program duration.']]);
            }

            $member = ProgramMember::query()->createOrFirst(
                ['user_id' => $user->id, 'program_id' => $program->id],
                ['start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'status' => 'invited'],
            );

            abort_unless($member->wasRecentlyCreated, 409, 'A program membership already exists.');

            if (DB::table('kol_registrations')->where('user_id', $user->id)->exists()) {
                abort_unless($program->status === 'active', 409);
                SelfRegistration::attach($user, $member);
            }

            AuditLog::record($request->user()->id, 'program_member.created', 'program_member', $member->id,
                'Program enrollment created.', [], $member->only(['status', 'start_date', 'end_date']));

            return $member->refresh();
        });

        return response()->json(['data' => [
            'id' => $member->public_id,
            'user_id' => $data['user_id'],
            'program_id' => $data['program_id'],
        ] + $member->only(['status', 'start_date', 'end_date'])], 201);
    }

    public function index(): JsonResponse
    {
        $members = ProgramMember::query()
            ->select(['id', 'public_id', 'user_id', 'program_id', 'status', 'start_date', 'end_date', 'joined_at', 'self_registered_at'])
            ->forKol()->with(['user:id,public_id,name,phone,phone_e164,instagram_handle,tiktok_handle', 'program:id,public_id,name,timezone'])
            ->orderBy('id')->simplePaginate(25);
        $progress = \App\Support\MemberProgress::forMembers($members->getCollection());
        $members->through(fn (ProgramMember $member) => [
                'id' => $member->public_id,
                'user_id' => $member->user->public_id,
                'program_id' => $member->program->public_id,
                'self_registered' => $member->self_registered_at !== null,
                'user' => ['id' => $member->user->public_id, 'name' => $member->user->name,
                    'phone' => $member->user->phone_e164 ?? $member->user->phone,
                    'instagram_handle' => $member->user->instagram_handle, 'tiktok_handle' => $member->user->tiktok_handle],
                'program' => ['id' => $member->program->public_id] + $member->program->only(['name', 'timezone']),
                'progress' => $progress->get($member->public_id),
            ] + $member->only(['status', 'start_date', 'end_date']));

        return response()->json($members, 200, ['Cache-Control' => 'no-store']);
    }

    public function approve(Request $request, string $programMember): Response
    {
        $member = ProgramMember::query()->forKol()->where('public_id', $programMember)->firstOrFail();
        $validated = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        SelfRegistration::approve($member, $request->user()->id, $validated['reason']);

        return response()->noContent();
    }

    public function activate(Request $request, string $programMember): Response
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($request, $programMember, $data): void {
            $member = ProgramMember::query()->forKol()->where('public_id', $programMember)->lockForUpdate()->firstOrFail();
            $user = User::query()->where('role', User::MEMBER)->lockForUpdate()->findOrFail($member->user_id);
            if ($member->self_registered_at !== null) {
                abort_unless($member->status === 'approved', 409);
                SelfRegistration::complete($member);
                abort_unless($member->fresh()->status === 'active', 409);

                return;
            }
            abort_unless($user->status === 'active' && $member->status === 'approved', 409,
                'Activation requires an active account and an approved program membership.');

            $member->forceFill(['status' => 'active', 'joined_at' => now()])->save();
            AutomaticMissionAssignment::forMember($member, $request->user()->id);
            AuditLog::record($request->user()->id, 'program_member.activated', 'program_member', $member->id,
                $data['reason'], ['status' => 'approved'], ['status' => 'active']);
        }, 3);

        return response()->noContent();
    }
}
