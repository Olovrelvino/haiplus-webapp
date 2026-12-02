<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramMember;
use App\Support\AuditLog;
use App\Support\PointReversal;
use App\Support\PointRules;
use App\Support\PublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OperationalMissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['program_id' => ['bail', 'sometimes', 'string', PublicId::RULE, 'exists:programs,public_id']]);
        $missions = $this->missions()
            ->when(isset($filters['program_id']), fn (Builder $query) => $query->where('programs.public_id', $filters['program_id']))
            ->orderByDesc('missions.id')->simplePaginate(25)
            ->through(fn (object $mission) => $this->missionData($mission));

        return response()->json($missions, 200, ['Cache-Control' => 'no-store']);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['program_id' => ['bail', 'required', 'string', PublicId::RULE, 'exists:programs,public_id']]);
        $program = Program::query()->where('public_id', $data['program_id'])->firstOrFail();
        $values = $this->values($request);
        if ($values['parent_mission_id'] !== null) {
            abort_unless(DB::table('missions')->where('id', $values['parent_mission_id'])->where('program_id', $program->id)->exists(), 422);
        }
        $id = DB::transaction(function () use ($request, $program, $values): int {
            $id = DB::table('missions')->insertGetId(['program_id' => $program->id, 'created_at' => now()] + $values);
            AuditLog::record($request->user()->id, 'mission.created', 'mission', $id, 'Operational mission creation.', [],
                ['status' => $values['status'], 'point_event' => $values['point_event'], 'point_value' => $values['point_value']]);

            return $id;
        }, 3);

        return response()->json(['data' => $this->missionData($this->missions()->where('missions.id', $id)->first())], 201);
    }

    public function update(Request $request, string $mission): JsonResponse
    {
        $record = DB::transaction(function () use ($request, $mission) {
            $record = DB::table('missions')->where('public_id', $mission)->lockForUpdate()->first();
            abort_if($record === null, 404);
            $values = $this->values($request, $record->point_value);
            if ($values['parent_mission_id'] !== null) {
                abort_unless(DB::table('missions')->where('id', $values['parent_mission_id'])->where('program_id', $record->program_id)->exists(), 422);
            }
            abort_unless(in_array($values['status'], ['draft', 'published', 'archived'], true), 422);
            abort_if($record->status === 'archived' && $values['status'] !== 'archived', 409);
            abort_if(DB::table('mission_assignments')->where('mission_id', $record->id)->exists()
                && ($values['type'] !== $record->type || $values['point_event'] !== $record->point_event
                    || $values['parent_mission_id'] !== $record->parent_mission_id), 409);
            DB::table('missions')->where('id', $record->id)->update($values);
            AuditLog::record($request->user()->id, 'mission.updated', 'mission', $record->id,
                'Operational mission update.', ['status' => $record->status, 'point_value' => $record->point_value],
                ['status' => $values['status'], 'point_value' => $values['point_value']]);

            return $record;
        }, 3);

        return response()->json(['data' => $this->missionData($this->missions()->where('missions.id', $record->id)->first())]);
    }

    public function assign(Request $request, string $mission): Response
    {
        $data = $request->validate([
            'program_member_id' => ['bail', 'required', 'string', PublicId::RULE],
            'due_at' => ['required', 'date_format:Y-m-d\TH:i:sP', 'after_or_equal:1970-01-01T00:00:01Z', 'before_or_equal:2038-01-19T03:14:07Z'],
        ]);

        DB::transaction(function () use ($request, $mission, $data): void {
            $record = DB::table('missions')->where('public_id', $mission)->lockForUpdate()->first();
            abort_if($record === null, 404);
            abort_unless($record->status === 'published', 409);
            $member = ProgramMember::query()->where('program_id', $record->program_id)
                ->whereIn('status', ['approved', 'active'])->forKol()->where('public_id', $data['program_member_id'])
                ->lockForUpdate()->firstOrFail();
            $assignments = DB::table('mission_assignments');
            abort_if((clone $assignments)->where('mission_id', $record->id)->where('program_member_id', $member->id)->exists(),
                409, 'The mission is already assigned.');

            $dueAt = CarbonImmutable::parse($data['due_at'])->utc()->toDateTimeString();
            abort_unless(CarbonImmutable::parse($dueAt)->lte(CarbonImmutable::parse($record->deadline_at)), 422);
            if ($record->point_event === 'content_insights') {
                abort_unless(PointRules::qualifyingParent($record->parent_mission_id, $member->id), 409);
            }
            $snapshot = $record->point_event ? PointRules::snapshot($record->point_event) : [
                'event' => 'mission_approved', 'points' => (int) $record->point_value,
                'ranking_eligible' => config('hai.mission_ranking_eligible') === true];
            $assignment = $assignments->insertGetId([
                'mission_id' => $record->id,
                'program_member_id' => $member->id,
                'assigned_at' => now(),
                'due_at' => $dueAt,
                'point_snapshot_json' => json_encode($snapshot, JSON_THROW_ON_ERROR),
            ]);
            AuditLog::record($request->user()->id, 'mission_assignment.created', 'mission_assignment', $assignment,
                'Mission assigned to a program member.', [], [
                    'mission_id' => $record->id,
                    'program_member_id' => $member->id,
                    'due_at' => $dueAt,
                    'status' => 'to_do',
                ]);
        });

        return response()->noContent(201);
    }

    private function values(Request $request, ?int $existingPoints = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['story', 'reels', 'tiktok', 'weekly_reflection', 'healthy_habit_challenge',
                'instagram_story', 'instagram_reels_tiktok', 'content_insights'])],
            'brief' => ['required', 'string', 'max:65535'],
            'deadline_at' => ['required', 'date_format:Y-m-d\TH:i:sP', 'after_or_equal:1970-01-01T00:00:01Z', 'before_or_equal:2038-01-19T03:14:07Z'],
            'point_value' => ['sometimes', 'integer', 'between:0,1000000'],
            'status' => ['required', 'in:draft,published,archived'],
            'parent_mission_id' => ['nullable', 'string', PublicId::RULE],
            'evidence.mode' => ['required', Rule::in(['link', 'screenshot', 'both', 'either', 'none'])],
            'evidence.late_submission_allowed' => ['required', 'boolean'],
            'evidence.late_revision_allowed' => ['required', 'boolean'],
        ]);

        $event = match ($data['type']) {
            'story' => 'instagram_story', 'reels', 'tiktok' => 'instagram_reels_tiktok', default => $data['type'],
        };
        $snapshot = PointRules::snapshot($event);
        abort_if(isset($data['point_value']) && (int) $data['point_value'] !== $snapshot['points'], 422);
        $data['point_value'] = $snapshot['points'];
        $data['point_event'] = $event;
        $data['parent_mission_id'] = isset($data['parent_mission_id'])
            ? DB::table('missions')->where('public_id', $data['parent_mission_id'])->value('id') : null;
        if ($event === 'content_insights') {
            $parent = DB::table('missions')->where('id', $data['parent_mission_id'])->first();
            abort_unless($parent && in_array($parent->point_event, ['instagram_story', 'instagram_reels_tiktok'], true), 422);
        }

        $data['deadline_at'] = CarbonImmutable::parse($data['deadline_at'])->utc();
        $data['evidence_requirements_json'] = json_encode([
            'mode' => $data['evidence']['mode'],
            'late_submission_allowed' => (bool) $data['evidence']['late_submission_allowed'],
            'late_revision_allowed' => (bool) $data['evidence']['late_revision_allowed'],
        ], JSON_THROW_ON_ERROR);
        $data['updated_at'] = now();
        unset($data['evidence']);

        return $data;
    }

    public function cancel(Request $request, string $assignment): Response
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $assignment, $data): void {
            $lookup = DB::table('mission_assignments')->where('public_id', $assignment)->first();
            abort_unless($lookup, 404);
            $member = ProgramMember::query()->forKol()->whereKey($lookup->program_member_id)->lockForUpdate()->firstOrFail();
            $record = DB::table('mission_assignments')->where('id', $lookup->id)->lockForUpdate()->first();
            if ($record->status === 'cancelled') {
                return;
            }
            $credit = DB::table('point_transactions')->where('idempotency_key', 'mission-approved:'.$record->id)->first();
            if ($credit && $credit->points_delta > 0) {
                PointReversal::reverse($member, $credit->public_id, $data['reason'], $request->user()->id);
            }
            DB::table('mission_assignments')->where('id', $record->id)->update(['status' => 'cancelled']);
            DB::table('mission_submissions')->where('mission_assignment_id', $record->id)->where('status', 'submitted')->update(['status' => 'cancelled']);
            AuditLog::record($request->user()->id, 'mission_assignment.cancelled', 'mission_assignment', $record->id,
                $data['reason'], ['status' => $record->status], ['status' => 'cancelled']);
            foreach (DB::table('mission_assignments as a')->join('missions as m', 'm.id', '=', 'a.mission_id')
                ->where('a.program_member_id', $member->id)->where('m.parent_mission_id', $record->mission_id)
                ->where('a.status', '<>', 'cancelled')->select('a.id', 'a.status')->orderBy('a.id')->lockForUpdate()->get() as $child) {
                $credit = DB::table('point_transactions')->where('idempotency_key', 'mission-approved:'.$child->id)->first();
                if ($credit && $credit->points_delta > 0) {
                    PointReversal::reverse($member, $credit->public_id, $data['reason'], $request->user()->id);
                }
                DB::table('mission_assignments')->where('id', $child->id)->update(['status' => 'cancelled']);
                DB::table('mission_submissions')->where('mission_assignment_id', $child->id)->where('status', 'submitted')->update(['status' => 'cancelled']);
                AuditLog::record($request->user()->id, 'mission_assignment.cancelled', 'mission_assignment', $child->id,
                    'Parent content was cancelled: '.$data['reason'], ['status' => $child->status], ['status' => 'cancelled']);
            }
        }, 3);

        return response()->noContent();
    }

    private function missionData(object $mission): array
    {
        return [
            'id' => $mission->public_id,
            'program_id' => $mission->program_public_id,
            'evidence' => json_decode($mission->evidence_requirements_json, true, flags: JSON_THROW_ON_ERROR),
        ] + array_intersect_key((array) $mission, array_flip(['title', 'type', 'brief', 'deadline_at',
            'point_value', 'status', 'created_at', 'updated_at']));
    }

    private function missions(): Builder
    {
        return DB::table('missions')->join('programs', 'programs.id', '=', 'missions.program_id')
            ->select(['missions.public_id', 'programs.public_id as program_public_id', 'missions.title',
                'missions.type', 'missions.brief', 'missions.deadline_at', 'missions.point_value',
                'missions.status', 'missions.evidence_requirements_json', 'missions.created_at', 'missions.updated_at']);
    }
}
