<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramMember;
use App\Support\AuditLog;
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
        $id = DB::table('missions')->insertGetId(['program_id' => $program->id, 'created_at' => now()] + $values);

        return response()->json(['data' => $this->missionData($this->missions()->where('missions.id', $id)->first())], 201);
    }

    public function update(Request $request, string $mission): JsonResponse
    {
        $record = DB::table('missions')->where('public_id', $mission)->first();
        abort_if($record === null, 404);
        $values = $this->values($request, $record->point_value);
        DB::table('missions')->where('id', $record->id)->update($values);

        return response()->json(['data' => $this->missionData($this->missions()->where('missions.id', $record->id)->first())]);
    }

    public function assign(Request $request, string $mission): Response
    {
        $data = $request->validate([
            'program_member_id' => ['bail', 'required', 'string', PublicId::RULE],
            'due_at' => ['required', 'date_format:Y-m-d\TH:i:sP'],
        ]);

        DB::transaction(function () use ($request, $mission, $data): void {
            $record = DB::table('missions')->where('public_id', $mission)->lockForUpdate()->first();
            abort_if($record === null, 404);
            $member = ProgramMember::query()->where('program_id', $record->program_id)
                ->whereIn('status', ['approved', 'active'])->forKol()->where('public_id', $data['program_member_id'])
                ->lockForUpdate()->firstOrFail();
            $assignments = DB::table('mission_assignments');
            abort_if((clone $assignments)->where('mission_id', $record->id)->where('program_member_id', $member->id)->exists(),
                409, 'The mission is already assigned.');

            $dueAt = CarbonImmutable::parse($data['due_at'])->utc()->toDateTimeString();
            $assignment = $assignments->insertGetId([
                'mission_id' => $record->id,
                'program_member_id' => $member->id,
                'assigned_at' => now(),
                'due_at' => $dueAt,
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
            'type' => ['required', 'string', 'max:32'],
            'brief' => ['required', 'string', 'max:65535'],
            'deadline_at' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'point_value' => ['required', 'integer', 'between:0,2147483647'],
            'status' => ['required', 'string', 'max:32'],
            'evidence.mode' => ['required', Rule::in(['link', 'screenshot', 'both', 'either', 'none'])],
            'evidence.late_submission_allowed' => ['required', 'boolean'],
            'evidence.late_revision_allowed' => ['required', 'boolean'],
        ]);

        $points = (int) $data['point_value'];
        abort_unless($points === ($existingPoints ?? 0) || config('hai.operational_mission_points_enabled') === true,
            403, 'Mission point settings are not delegated.');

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
