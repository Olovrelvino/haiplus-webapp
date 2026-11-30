<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramMember;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipationController extends Controller
{
    public function index(string $program): JsonResponse
    {
        $report = $this->report($program)->orderBy('pm.id')->simplePaginate(25)
            ->through(function (object $row): object {
                $row->point_balance = (int) $row->point_balance;

                return $row;
            });

        return response()->json($report, 200, ['Cache-Control' => 'no-store']);
    }

    public function export(string $program): StreamedResponse
    {
        $report = $this->report($program)->addSelect('pm.id as cursor_id');

        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['id', 'status', 'start_date', 'end_date', 'checkins', 'submitted_missions', 'approved_missions', 'point_balance'], escape: '');

            foreach ($report->lazyById(500, 'pm.id', 'cursor_id') as $row) {
                $fields = (array) $row;
                unset($fields['cursor_id']);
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
                ->selectRaw('COALESCE(SUM(points_delta), 0)'), 'point_balance');
    }
}
