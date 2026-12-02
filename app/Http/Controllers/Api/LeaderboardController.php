<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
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
        return $this->show($request, $request->user()->accessibleMembership($membership)->program);
    }

    public function adminShow(Request $request, string $program): JsonResponse
    {
        return $this->show($request, Program::query()->where('public_id', $program)->firstOrFail());
    }

    private function show(Request $request, Program $program): JsonResponse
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

        $ranking = DB::table('point_transactions as points')
            ->join('program_members as pm', 'pm.id', '=', 'points.program_member_id')
            ->join('users as u', 'u.id', '=', 'pm.user_id')
            ->where('pm.program_id', $program->id)->where('u.role', User::MEMBER)->where('u.status', 'active')
            ->whereIn('pm.status', ['active', 'completed'])
            ->whereNotNull('u.display_name')->where('u.display_name', '<>', '')
            ->whereExists(function ($consents) use ($policy): void {
                $consents->selectRaw('1')->from('user_consents')->whereColumn('user_id', 'u.id')
                    ->where('consent_type', 'leaderboard_display')->where('policy_version', $policy['version'])
                    ->whereNull('withdrawn_at');
            })
            ->whereIn('points.event_type', ['onboarding', 'daily_checkin', 'mission_approved', 'weekly_reflection',
                'healthy_habit_challenge', 'instagram_story', 'instagram_reels_tiktok', 'content_insights', 'participation_reversal'])
            ->where('points.ranking_eligible', true)
            ->whereBetween('points.ranking_date', [$start->toDateString(), $today->toDateString()])
            ->whereColumn('points.ranking_date', '>=', 'pm.start_date')
            ->whereColumn('points.ranking_date', '<=', 'pm.end_date')
            ->select(['pm.id', 'u.display_name'])->selectRaw('SUM(points.points_delta) as score, MAX(CASE WHEN points.points_delta > 0 THEN points.created_at END) as reached_at')
            ->groupBy('pm.id', 'u.display_name')->havingRaw('SUM(points.points_delta) > 0')->orderByDesc('score')
            ->when($settings['tie_rule'] === 'earliest_credit', fn ($query) => $query->orderBy('reached_at'))
            ->orderBy('pm.id')->limit($limit)->get();
        $lastRank = 0;
        $lastScore = null;
        $lastReachedAt = null;
        $results = [];

        foreach ($ranking as $index => $result) {
            if ($result->score !== $lastScore || ($settings['tie_rule'] === 'earliest_credit' && $result->reached_at !== $lastReachedAt)) {
                $lastRank = $index + 1;
            }

            $results[] = ['rank' => $lastRank, 'display_name' => $result->display_name, 'points' => (int) $result->score];
            $lastScore = $result->score;
            $lastReachedAt = $result->reached_at;
        }

        return response()->json([
            'data' => $results,
            'period' => $data['period'],
            'starts_on' => $start->toDateString(),
            'ends_on' => $end->toDateString(),
        ], 200, ['Cache-Control' => 'no-store']);
    }
}
