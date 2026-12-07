<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramMember;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Support\MemberProgress;
use App\Support\ParticipationAnalytics;
use App\Support\PersonalDataCsv;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipationController extends Controller
{
    public function dashboard(Request $request, string $program): JsonResponse
    {
        $filters = $request->validate([
            'period' => ['bail', 'sometimes', 'string', 'in:week,month'],
            'only' => ['bail', 'sometimes', 'string', 'in:checkin_trend'],
        ]);
        $program = Program::query()->where('public_id', $program)->firstOrFail();
        $today = CarbonImmutable::today($program->timezone);
        $trendToday = CarbonImmutable::today('Asia/Jakarta');
        $days = ($filters['period'] ?? 'week') === 'month' ? 30 : 7;
        $checkins = DB::table('daily_checkins as c')
            ->join('program_members as pm', 'pm.id', '=', 'c.program_member_id')
            ->join('users as u', 'u.id', '=', 'pm.user_id')
            ->where('pm.program_id', $program->id)->where('u.role', User::MEMBER);
        $counts = (clone $checkins)->whereBetween('c.checkin_date', [$trendToday->subDays($days - 1)->toDateString(), $trendToday->toDateString()])
            ->whereColumn('c.checkin_date', '>=', 'pm.start_date')->whereColumn('c.checkin_date', '<=', 'pm.end_date')
            ->select('c.checkin_date')->selectRaw('COUNT(DISTINCT c.program_member_id) as total')
            ->groupBy('c.checkin_date')->pluck('total', 'checkin_date');
        $trend = collect(range($days - 1, 0))->map(fn (int $offset) => [
            'date' => $day = $trendToday->subDays($offset)->toDateString(),
            'checkins' => (int) ($counts[$day] ?? 0),
        ]);
        if (($filters['only'] ?? null) === 'checkin_trend') {
            return response()->json(['data' => ['checkin_trend' => $trend]], 200, ['Cache-Control' => 'no-store']);
        }
        $pending = DB::table('mission_assignments as a')
            ->join('missions as m', 'm.id', '=', 'a.mission_id')
            ->join('program_members as pm', 'pm.id', '=', 'a.program_member_id')
            ->join('users as u', 'u.id', '=', 'pm.user_id')
            ->where('pm.program_id', $program->id)->where('m.program_id', $program->id)
            ->where('u.role', User::MEMBER)->where('a.status', 'submitted');
        $due = DB::table('mission_assignments as a')->join('missions as m', 'm.id', '=', 'a.mission_id')
            ->where('m.program_id', $program->id)->where('m.status', 'published')
            ->whereIn('a.status', ['to_do', 'revision'])
            ->where('a.due_at', '>=', $today->utc())
            ->where('a.due_at', '<', $today->addDays(7)->utc());
        $missionCounts = DB::table('mission_assignments as a')
            ->join('missions as m', 'm.id', '=', 'a.mission_id')
            ->leftJoin('mission_submissions as s', 's.mission_assignment_id', '=', 'a.id')
            ->where('m.program_id', $program->id)
            ->groupBy('a.mission_id')->select('a.mission_id')
            ->selectRaw('COUNT(DISTINCT a.id) as recipient_count')
            ->selectRaw('COUNT(DISTINCT CASE WHEN s.submitted_at IS NOT NULL THEN a.id END) as submitted_count');

        return response()->json(['data' => [
            'today' => $today->toDateString(), 'timezone' => $program->timezone,
            'active_kols' => ProgramMember::query()->forKol()->where('program_id', $program->id)
                ->where('status', 'active')->whereRelation('user', 'status', 'active')->count(),
            'pending_submissions' => (clone $pending)->count(),
            'checkins_today' => (clone $checkins)->where('c.checkin_date', $today->toDateString())->count(),
            'missions_due' => (clone $due)->distinct()->count('m.id'),
            'checkin_trend' => $trend,
            'due_missions' => $due->joinSub($missionCounts, 'counts', 'counts.mission_id', '=', 'm.id')
                ->groupBy('m.id', 'm.public_id', 'm.title', 'm.point_value', 'counts.recipient_count', 'counts.submitted_count')
                ->select(['m.public_id as id', 'm.title', 'm.point_value', 'counts.recipient_count', 'counts.submitted_count'])
                ->selectRaw('MIN(a.due_at) as due_at')
                ->orderBy('due_at')->orderBy('m.id')->limit(5)->get()
                ->map(function (object $mission): object {
                    $mission->recipient_count = (int) $mission->recipient_count;
                    $mission->submitted_count = (int) $mission->submitted_count;

                    return $mission;
                }),
            'review_queue' => $pending->orderBy('a.due_at')->orderBy('a.id')->limit(5)
                ->get(['a.public_id as id', 'm.title', 'a.due_at', 'a.status']),
        ]], 200, ['Cache-Control' => 'no-store']);
    }

    public function index(Request $request, string $program): JsonResponse
    {
        if ($request->query('only') === 'analytics') {
            $filters = $this->analyticsFilters($request);
            return response()->json(['data' => ParticipationAnalytics::forProgram(Program::query()->where('public_id', $program)->firstOrFail(), $filters)],
                200, ['Cache-Control' => 'no-store']);
        }
        $data = $request->validate([
            'member' => ['nullable', 'uuid:4'],
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:invited,approved,active,suspended,completed,rejected,deleted'],
        ]);
        $programModel = Program::query()->where('public_id', $program)->firstOrFail();
        $members = ProgramMember::query()->forKol()->where('program_id', $programModel->id)
            ->select(['id', 'public_id', 'user_id', 'program_id', 'status', 'start_date', 'end_date', 'joined_at'])
            ->with('user:id,name,deleted_at')
            ->when($data['member'] ?? null, fn ($query, $id) => $query->where('public_id', $id))
            ->when($data['q'] ?? null, fn ($query, $name) => $query->whereHas('user', fn ($user) => $user->where('name', 'like', '%'.$name.'%')))
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('id')->simplePaginate(25)->withQueryString();
        $members->getCollection()->each(fn (ProgramMember $member) => $member->setRelation('program', $programModel));
        $progress = MemberProgress::forMembers($members->getCollection());
        $stats = $this->report($program)->whereIn('pm.id', $members->getCollection()->modelKeys())
            ->selectSub(DB::table('daily_checkins')->whereColumn('program_member_id', 'pm.id')
                ->selectRaw('MAX(checked_in_at)'), 'last_checkin_at')->get()->keyBy('id');
        $members->through(fn (ProgramMember $member) => [
            'id' => $member->public_id,
            'name' => $member->user->name,
            'deleted_at' => $member->user->deleted_at,
            'status' => $member->status,
            'start_date' => $member->start_date,
            'end_date' => $member->end_date,
            'checkins' => (int) $stats[$member->public_id]->checkins,
            'submitted_missions' => (int) $stats[$member->public_id]->submitted_missions,
            'approved_missions' => (int) $stats[$member->public_id]->approved_missions,
            'point_balance' => (int) $stats[$member->public_id]->point_balance,
            'last_checkin_at' => $stats[$member->public_id]->last_checkin_at,
            'progress' => $progress->get($member->public_id),
        ]);

        return response()->json($members, 200, ['Cache-Control' => 'no-store']);
    }

    public function export(Request $request, string $program): StreamedResponse
    {
        $filters = $request->validate(['scope' => ['sometimes', 'in:participation,analytics'],
            'q' => ['nullable', 'string', 'max:255'], 'status' => ['nullable', 'in:invited,approved,active,suspended,completed,rejected,deleted']]);
        if (($filters['scope'] ?? null) === 'analytics') {
            $data = ParticipationAnalytics::forProgram(Program::query()->where('public_id', $program)->firstOrFail(), $this->analyticsFilters($request));
            return PersonalDataCsv::download(['periode' => [array_intersect_key($data, array_flip(['from', 'to', 'timezone']))],
                'ringkasan' => [$data['summary']], 'tren_checkin' => $data['checkin_trend'], 'performa_misi_top_10' => $data['mission_performance'],
                'tipe_konten' => $data['content_types'], 'status_submission' => $data['submission_statuses']], 'reports-analytics.csv');
        }
        $report = $this->report($program)->addSelect('pm.id as cursor_id');
        $report->when($filters['q'] ?? null, fn ($q, $name) => $q->where('u.name', 'like', '%'.$name.'%'))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('pm.status', $status));

        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['id', 'status', 'start_date', 'end_date', 'checkins', 'submitted_missions', 'approved_missions', 'point_balance', 'name', 'deleted_at'], escape: '');

            foreach ($report->lazyById(500, 'pm.id', 'cursor_id') as $row) {
                $fields = (array) $row;
                unset($fields['cursor_id']);
                foreach ($fields as &$value) {
                    if (is_string($value) && preg_match('/^[\s\p{Z}\x{FEFF}]*[=+@-]|^[\t\r\n]/u', $value)) $value = "'".$value;
                }
                unset($value);
                fputcsv($output, $fields, escape: '');
            }

            fclose($output);
        }, 'participation.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public function checkins(string $programMember): JsonResponse
    {
        $member = ProgramMember::query()->forKol()->where('public_id', $programMember)->firstOrFail();
        $checkins = DB::table('daily_checkins')->where('program_member_id', $member->id)
            ->orderByDesc('checkin_date')->simplePaginate(25, ['public_id as id', 'checkin_date', 'checked_in_at', 'source']);

        return response()->json($checkins, 200, ['Cache-Control' => 'no-store']);
    }

    private function report(string $program): Builder
    {
        $programId = Program::query()->where('public_id', $program)->firstOrFail()->id;
        $missions = DB::table('mission_assignments')->whereColumn('program_member_id', 'pm.id')->selectRaw('COUNT(*)');

        return DB::table('program_members as pm')->join('users as u', 'u.id', '=', 'pm.user_id')
            ->where('pm.program_id', $programId)->where('u.role', User::MEMBER)
            ->select(['pm.public_id as id', 'pm.status', 'pm.start_date', 'pm.end_date'])
            ->selectSub(DB::table('daily_checkins')->whereColumn('program_member_id', 'pm.id')->selectRaw('COUNT(*)'), 'checkins')
            ->selectSub((clone $missions)->where('status', 'submitted'), 'submitted_missions')
            ->selectSub($missions->where('status', 'approved'), 'approved_missions')
            ->selectSub(DB::table('point_transactions')->whereColumn('program_member_id', 'pm.id')
                ->selectRaw('COALESCE(SUM(points_delta), 0)'), 'point_balance')->addSelect(['u.name', 'u.deleted_at']);
    }

    private function analyticsFilters(Request $request): array
    {
        return $request->validate(['range' => ['bail', 'sometimes', 'string', 'in:7,30,custom'],
            'from' => ['bail', 'required_if:range,custom', 'string', 'date_format:Y-m-d', 'before_or_equal:to'],
            'to' => ['bail', 'required_if:range,custom', 'string', 'date_format:Y-m-d', 'before_or_equal:'.CarbonImmutable::today('Asia/Jakarta')->toDateString(),
                function ($attribute, $value, $fail) use ($request): void {
                    $first = $request->input('from');
                    if (is_string($first) && preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $first)
                        && strtotime($value) - strtotime($first) > 365 * 86400) $fail('Rentang analytics maksimal 366 hari.');
                }],
        ]);
    }
}
