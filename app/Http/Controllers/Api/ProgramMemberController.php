<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramMember;
use App\Models\User;
use App\Support\AuditLog;
use App\Support\PublicId;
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
    public function storeAccount(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'ascii', 'email', 'max:255'],
        ]);

        $email = User::normalizeEmail($data['email']);
        abort_if(User::query()->whereEmailIgnoringCase($email)->exists(), 409, 'An account with that email already exists.');

        $account = DB::transaction(function () use ($request, $data, $email): User {
            $account = User::query()->createOrFirst(['email' => $email], [
                'name' => $data['name'],
                'password' => Str::random(64),
            ]);
            abort_unless($account->wasRecentlyCreated, 409, 'An account with that email already exists.');
            $account->refresh();
            AuditLog::record($request->user()->id, 'member_account.created', 'user', $account->id,
                'Operational member account intake.', [], $account->only(['role', 'status']));

            return $account;
        });

        return response()->json(['data' => ['id' => $account->public_id] + $account->only(['name', 'email', 'role', 'status'])],
            201, ['Cache-Control' => 'no-store']);
    }

    public function programs(): JsonResponse
    {
        $programs = Program::query()->select(['public_id', 'name', 'duration_days', 'timezone', 'status'])
            ->orderBy('id')->simplePaginate(25)
            ->through(fn (Program $program) => ['id' => $program->public_id] + $program->only(['name', 'duration_days', 'timezone', 'status']));

        return response()->json($programs, 200, ['Cache-Control' => 'no-store']);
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
            ->select(['public_id', 'user_id', 'program_id', 'status', 'start_date', 'end_date'])
            ->forKol()->with(['user:id,public_id,name', 'program:id,public_id,name,timezone'])
            ->orderBy('id')->simplePaginate(25)
            ->through(fn (ProgramMember $member) => [
                'id' => $member->public_id,
                'user_id' => $member->user->public_id,
                'program_id' => $member->program->public_id,
                'user' => ['id' => $member->user->public_id, 'name' => $member->user->name],
                'program' => ['id' => $member->program->public_id] + $member->program->only(['name', 'timezone']),
            ] + $member->only(['status', 'start_date', 'end_date']));

        return response()->json($members, 200, ['Cache-Control' => 'no-store']);
    }

    public function approve(Request $request, string $programMember): Response
    {
        $member = ProgramMember::query()->forKol()->where('public_id', $programMember)->firstOrFail();
        $validated = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($request, $member, $validated): void {
            $updated = ProgramMember::query()->whereKey($member->id)
                ->where('status', 'invited')
                ->forKol()
                ->update(['status' => 'approved']);

            abort_unless($updated === 1, 409, 'Only invited program members can be approved.');

            AuditLog::record($request->user()->id, 'program_member.approved', 'program_member', $member->id,
                $validated['reason'], ['status' => 'invited'], ['status' => 'approved']);
        });

        return response()->noContent();
    }

    public function activate(Request $request, string $programMember): Response
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($request, $programMember, $data): void {
            $member = ProgramMember::query()->forKol()->where('public_id', $programMember)->lockForUpdate()->firstOrFail();
            $user = User::query()->where('role', User::MEMBER)->lockForUpdate()->findOrFail($member->user_id);
            abort_unless($user->status === 'active' && $member->status === 'approved', 409,
                'Activation requires an active account and an approved program membership.');

            $member->forceFill(['status' => 'active', 'joined_at' => now()])->save();
            AuditLog::record($request->user()->id, 'program_member.activated', 'program_member', $member->id,
                $data['reason'], ['status' => 'approved'], ['status' => 'active']);
        }, 3);

        return response()->noContent();
    }
}
