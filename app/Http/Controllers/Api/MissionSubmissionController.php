<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProgramMember;
use App\Support\AuditLog;
use App\Support\InAppNotification;
use App\Support\PrivateMedia;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MissionSubmissionController extends Controller
{
    public function memberIndex(Request $request, string $membership): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);
        $assignments = $this->assignments()->where('a.program_member_id', $member->id)
            ->orderBy('a.due_at')->orderBy('a.id')->simplePaginate(25)
            ->through(fn (object $record) => $this->assignmentData($record));

        return response()->json($assignments, 200, ['Cache-Control' => 'no-store']);
    }

    public function memberShow(Request $request, string $membership, string $assignment): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);

        return $this->show($assignment, $member);
    }

    public function adminIndex(): JsonResponse
    {
        $assignments = $this->assignments()->where('a.status', 'submitted')
            ->orderBy('a.due_at')->orderBy('a.id')->simplePaginate(25)
            ->through(fn (object $record) => $this->assignmentData($record));

        return response()->json($assignments, 200, ['Cache-Control' => 'no-store']);
    }

    public function adminShow(string $assignment): JsonResponse
    {
        return $this->show($assignment, null);
    }

    public function store(Request $request, string $membership, string $assignment): JsonResponse
    {
        $member = $request->user()->accessibleMembership($membership);
        $key = null;
        $disk = Storage::disk('local');

        try {
            return DB::transaction(function () use ($request, $assignment, $member, $disk, &$key): JsonResponse {
                $record = $this->assignments($member->id)->where('a.public_id', $assignment)->lockForUpdate()->first();
                abort_if($record === null, 404);
                abort_unless($member->status === 'active' && in_array($record->status, ['to_do', 'revision'], true),
                    409, 'The assignment does not accept a submission.');

                $evidence = json_decode($record->evidence_requirements_json, true, flags: JSON_THROW_ON_ERROR);
                $lateKey = $record->status === 'revision' ? 'late_revision_allowed' : 'late_submission_allowed';
                abort_unless(is_bool($evidence[$lateKey] ?? null)
                    && in_array($evidence['mode'] ?? null, ['link', 'screenshot', 'both', 'either', 'none'], true),
                    503, 'The mission evidence policy is unavailable.');
                abort_if(CarbonImmutable::parse($record->due_at, 'UTC')->isPast() && ! $evidence[$lateKey],
                    409, 'The submission deadline has passed.');

                $data = $request->validate([
                    'content_url' => [in_array($evidence['mode'], ['link', 'both'], true) ? 'required' : 'nullable', 'url:http,https', 'max:2048'],
                    'screenshot' => [in_array($evidence['mode'], ['screenshot', 'both'], true) ? 'required' : 'nullable', 'file'],
                ]);
                $screenshot = $data['screenshot'] ?? null;

                if ($evidence['mode'] === 'either' && empty($data['content_url']) && $screenshot === null) {
                    throw ValidationException::withMessages(['content_url' => ['A link or screenshot is required.']]);
                }

                if ($screenshot !== null) {
                    $request->validate(['screenshot' => PrivateMedia::validationRules('submission')]);
                    $key = $disk->putFile('mission-evidence', $screenshot);
                    abort_if($key === false, 503, 'The screenshot could not be stored.');
                }

                $submissions = DB::table('mission_submissions')->where('mission_assignment_id', $record->id);
                $version = (int) $submissions->max('version') + 1;
                $publicId = (string) Str::uuid();
                $id = $submissions->insertGetId([
                    'public_id' => $publicId,
                    'mission_assignment_id' => $record->id,
                    'version' => $version,
                    'content_url' => $data['content_url'] ?? null,
                    'status' => 'submitted',
                    'submitted_at' => now(),
                ]);

                if ($screenshot !== null) {
                    DB::table('submission_assets')->insert([
                        'submission_id' => $id,
                        'asset_type' => 'screenshot',
                        'private_file_key' => $key,
                        'mime_type' => $screenshot->getMimeType(),
                        'size_bytes' => $screenshot->getSize(),
                    ]);
                }

                DB::table('mission_assignments')->where('id', $record->id)->update(['status' => 'submitted']);

                return response()->json(['data' => ['id' => $publicId, 'version' => $version, 'status' => 'submitted']], 201);
            });
        } catch (Throwable $exception) {
            if (is_string($key)) {
                $disk->delete($key);
            }

            throw $exception;
        }
    }

    public function review(Request $request, string $assignment, string $submission): Response
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,revision'],
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $data, $assignment, $submission): void {
            $record = $this->assignments()->where('a.public_id', $assignment)->lockForUpdate()->first();
            abort_if($record === null, 404);
            $versions = DB::table('mission_submissions')->where('mission_assignment_id', $record->id);
            $selected = (clone $versions)->where('public_id', $submission)->first();
            abort_if($selected === null, 404);
            abort_unless($record->status === 'submitted' && $selected->status === 'submitted'
                && (int) $selected->version === (int) $versions->max('version'), 409, 'Only the current submission can be reviewed.');

            $decision = $data['decision'];
            $actor = $request->user()->id;
            $points = (int) $record->point_value;

            if ($decision === 'approved' && $points > 0) {
                $ranking = config('hai.mission_ranking_eligible');
                abort_unless(config('hai.operational_mission_points_enabled') === true && is_bool($ranking),
                    503, 'The mission point policy is unavailable.');
                $credit = DB::table('point_transactions')->insertGetId([
                    'program_member_id' => $record->program_member_id,
                    'event_type' => 'mission_approved',
                    'points_delta' => $points,
                    'ranking_eligible' => $ranking,
                    'ranking_date' => CarbonImmutable::today($record->timezone)->toDateString(),
                    'idempotency_key' => "mission-approved:{$record->id}",
                    'created_at' => now(),
                ]);
                AuditLog::record($actor, 'point_transaction.credited', 'point_transaction', $credit, $data['comment'], [],
                    ['mission_assignment_id' => $record->id, 'points_delta' => $points]);
            }

            DB::table('mission_assignments')->where('id', $record->id)->update(['status' => $decision]);
            DB::table('mission_submissions')->where('id', $selected->id)->update(['status' => $decision]);
            DB::table('submission_reviews')->insert([
                'submission_id' => $selected->id,
                'reviewer_id' => $actor,
                'decision' => $decision,
                'comment' => $data['comment'],
                'reviewed_at' => now(),
            ]);
            AuditLog::record($actor, "mission_submission.{$decision}", 'mission_submission', $selected->id, $data['comment'],
                ['status' => 'submitted'], ['status' => $decision]);
            InAppNotification::send($record->program_member_id, 'mission_status', 'mission:'.$selected->public_id.':'.$decision,
                ['resource_id' => $record->public_id, 'status' => $decision]);
        });

        return response()->noContent();
    }

    public function memberDownload(Request $request, string $membership, string $assignment, string $asset): StreamedResponse
    {
        $member = $request->user()->accessibleMembership($membership);

        return $this->download($assignment, $asset, $member->id);
    }

    public function adminDownload(string $assignment, string $asset): StreamedResponse
    {
        return $this->download($assignment, $asset, null);
    }

    private function assignments(?int $membership = null): Builder
    {
        return DB::table('mission_assignments as a')->join('missions as m', 'm.id', '=', 'a.mission_id')
            ->join('program_members as pm', 'pm.id', '=', 'a.program_member_id')
            ->join('programs as p', 'p.id', '=', 'm.program_id')
            ->whereColumn('pm.program_id', 'm.program_id')
            ->when($membership !== null, fn (Builder $query) => $query->where('a.program_member_id', $membership))
            ->select(['a.id', 'a.public_id', 'a.program_member_id', 'a.status', 'a.assigned_at', 'a.due_at',
                'pm.public_id as member_public_id', 'm.public_id as mission_public_id', 'p.public_id as program_public_id',
                'p.timezone', 'm.title', 'm.brief', 'm.type', 'm.point_value', 'm.evidence_requirements_json']);
    }

    private function show(string $assignment, ?ProgramMember $membership): JsonResponse
    {
        $record = $this->assignments($membership?->id)->where('a.public_id', $assignment)->first();
        abort_if($record === null, 404);
        $versions = DB::table('mission_submissions')->where('mission_assignment_id', $record->id)->orderByDesc('version')
            ->get(['id', 'public_id', 'version', 'content_url', 'status', 'submitted_at']);
        $versionIds = $versions->pluck('id')->all();
        $reviews = DB::table('submission_reviews')->whereIn('submission_id', $versionIds)
            ->orderBy('id')->get(['submission_id', 'decision', 'comment', 'reviewed_at'])->groupBy('submission_id');
        $assets = DB::table('submission_assets')->whereIn('submission_id', $versionIds)
            ->orderBy('id')->get(['public_id', 'submission_id', 'asset_type'])->groupBy('submission_id');

        foreach ($versions as $version) {
            $internalId = $version->id;
            $version->id = $version->public_id;
            unset($version->public_id);
            $version->reviews = collect($reviews->get($internalId, []))->map(fn (object $review) => array_intersect_key((array) $review, array_flip(['decision', 'comment', 'reviewed_at'])));
            $version->assets = collect($assets->get($internalId, []))->map(fn (object $asset) => [
                'id' => $asset->public_id,
                'type' => $asset->asset_type,
                'download_url' => URL::temporarySignedRoute(
                    $membership === null ? 'admin.mission-assets.download' : 'member.mission-assets.download',
                    now()->addMinutes(5),
                    array_filter(['membership' => $membership?->public_id, 'assignment' => $record->public_id, 'asset' => $asset->public_id]),
                ),
            ]);
        }

        $record->submissions = $versions;

        return response()->json(['data' => $this->assignmentData($record)], 200, ['Cache-Control' => 'no-store']);
    }

    private function assignmentData(object $record): array
    {
        return [
            'id' => $record->public_id,
            'program_member_id' => $record->member_public_id,
            'mission_id' => $record->mission_public_id,
            'program_id' => $record->program_public_id,
            'evidence' => json_decode($record->evidence_requirements_json, true, flags: JSON_THROW_ON_ERROR),
            'overdue' => in_array($record->status, ['to_do', 'revision'], true)
                && CarbonImmutable::parse($record->due_at, 'UTC')->isPast(),
        ] + array_intersect_key((array) $record, array_flip(['status', 'assigned_at', 'due_at', 'title', 'brief',
            'type', 'point_value', 'submissions']));
    }

    private function download(string $assignment, string $asset, ?int $membership): StreamedResponse
    {
        $key = $this->assignments($membership)->where('a.public_id', $assignment)
            ->join('mission_submissions as s', 's.mission_assignment_id', '=', 'a.id')
            ->join('submission_assets as assets', 'assets.submission_id', '=', 's.id')
            ->where('assets.public_id', $asset)->select('assets.private_file_key')->value('assets.private_file_key');
        abort_if($key === null, 404);

        return PrivateMedia::download($key);
    }
}
