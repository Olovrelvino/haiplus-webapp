<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramMember;
use App\Models\User;
use App\Support\MemberConsent;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaderboardController extends Controller
{
    public function memberShow(Request $request, string $membership): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);

        return $this->show($request, $member->program, $member);
    }

    public function adminShow(Request $request, string $program): JsonResponse
    {
        return $this->show($request, Program::query()->where('public_id', $program)->firstOrFail());
    }

    private function show(Request $request, Program $program, ?ProgramMember $member = null): JsonResponse
    {
        $data = $request->validate(['period' => ['required', 'in:weekly,monthly']]);
        $policy = MemberConsent::policy('leaderboard_display');
        $settings = config('hai.leaderboard');
        $limit = filter_var($settings['limit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_unless($limit && in_array($settings['week_start'], ['monday', 'sunday'], true)
            && in_array($settings['tie_rule'], ['shared_rank', 'earliest_credit'], true), 503,
            'The leaderboard policy is unavailable.');

        $today = CarbonImmutable::today($program->timezone);
        $weekly = $data['period'] === 'weekly';
        $start = $weekly ? $today->startOfWeek($settings['week_start'] === 'monday' ? CarbonImmutable::MONDAY : CarbonImmutable::SUNDAY) : $today->startOfMonth();
        $end = $weekly ? $start->addDays(6) : $start->endOfMonth();

        $scores = DB::table('point_transactions as points')
            ->join('program_members as pm', 'pm.id', '=', 'points.program_member_id')
            ->join('users as u', 'u.id', '=', 'pm.user_id')
            ->where('pm.program_id', $program->id)->where('u.role', User::MEMBER)->where('u.status', 'active')
            ->whereIn('pm.status', ['active', 'completed'])
            ->whereIn('points.event_type', ['onboarding', 'daily_checkin', 'mission_approved', 'weekly_reflection',
                'healthy_habit_challenge', 'instagram_story', 'instagram_reels_tiktok', 'content_insights', 'participation_reversal'])
            ->where('points.ranking_eligible', true)
            ->whereBetween('points.ranking_date', [$start->toDateString(), $today->toDateString()])
            ->whereColumn('points.ranking_date', '>=', 'pm.start_date')
            ->whereColumn('points.ranking_date', '<=', 'pm.end_date')
            ->select(['pm.id', 'u.display_name'])->selectRaw('SUM(points.points_delta) as score, MAX(CASE WHEN points.points_delta > 0 THEN points.created_at END) as reached_at')
            ->groupBy('pm.id', 'u.display_name')->havingRaw('SUM(points.points_delta) > 0');
        $ranking = (clone $scores)->whereNotNull('u.display_name')->where('u.display_name', '<>', '')
            ->whereExists(function ($consents) use ($policy): void {
                $consents->selectRaw('1')->from('user_consents')->whereColumn('user_id', 'u.id')
                    ->where('consent_type', 'leaderboard_display')->where('policy_version', $policy['version'])
                    ->whereNull('withdrawn_at');
            });
        $total = DB::query()->fromSub(clone $ranking, 'ranking')->count();
        $leaders = (clone $ranking)->orderByDesc('score')
            ->when($settings['tie_rule'] === 'earliest_credit', fn ($query) => $query->orderBy('reached_at'))
            ->orderBy('pm.id')->limit($limit)->get();
        $lastRank = 0;
        $lastScore = null;
        $lastReachedAt = null;
        $results = [];

        foreach ($leaders as $index => $result) {
            if ($result->score !== $lastScore || ($settings['tie_rule'] === 'earliest_credit' && $result->reached_at !== $lastReachedAt)) {
                $lastRank = $index + 1;
            }

            $results[] = ['rank' => $lastRank, 'display_name' => $result->display_name, 'points' => (int) $result->score,
                'is_self' => $member !== null && (int) $result->id === $member->id];
            $lastScore = $result->score;
            $lastReachedAt = $result->reached_at;
        }

        $self = null;
        if ($member !== null) {
            $own = (clone $scores)->where('pm.id', $member->id)->first();
            $listed = (clone $ranking)->where('pm.id', $member->id)->first();
            $rank = null;
            if ($listed !== null) {
                $ahead = DB::query()->fromSub(clone $ranking, 'ranking')->where(function ($query) use ($listed, $settings): void {
                    $query->where('score', '>', $listed->score);
                    if ($settings['tie_rule'] === 'earliest_credit') {
                        $query->orWhere(fn ($tie) => $tie->where('score', $listed->score)->where('reached_at', '<', $listed->reached_at));
                    }
                })->count();
                $rank = $ahead + 1;
            }
            $self = ['rank' => $rank, 'points' => (int) ($own->score ?? 0),
                'display_name' => $request->user()->display_name,
                'display_enabled' => MemberConsent::accepted($request->user(), 'leaderboard_display', $policy['version'])];
        }

        return response()->json([
            'data' => $results,
            'period' => $data['period'],
            'starts_on' => $start->toDateString(),
            'ends_on' => $end->toDateString(),
            'timezone' => $program->timezone,
            'total' => $total,
            'limit' => $limit,
            'self' => $self,
        ], 200, ['Cache-Control' => 'no-store']);
    }
}
