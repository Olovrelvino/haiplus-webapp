<?php

namespace App\Support;

use App\Models\ProgramMember;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class TrackerAccess
{
    public static function write(ProgramMember $member, User $actor, \Closure $write): void
    {
        DB::transaction(function () use ($member, $actor, $write): void {
            $member = ProgramMember::query()->where('user_id', $actor->id)->whereKey($member->id)->lockForUpdate()->firstOrFail();
            $user = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->role === User::MEMBER && $user->status === 'active', 403);
            foreach (['program_terms', 'progress_data'] as $type) {
                abort_unless(MemberConsent::accepted($user, $type, MemberConsent::policy($type)['version']), 403);
            }
            $date = CarbonImmutable::today($member->program->timezone)->toDateString();
            abort_unless($member->status === 'active' && $date >= $member->start_date && $date <= $member->end_date, 409);
            $write();
        }, 3);
    }
}
