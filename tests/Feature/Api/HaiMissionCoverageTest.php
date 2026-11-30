<?php

namespace Tests\Feature\Api;

use App\Models\Program;
use App\Models\ProgramMember;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

class HaiMissionCoverageTest extends HaiApiTestCase
{
    public function test_member_mission_download_requires_owner_valid_signature_matching_ancestry_and_present_file(): void
    {
        $disk = Storage::fake('local');
        $owner = $this->member();
        $peer = $this->member($owner->program);
        $this->consent($owner, 'program_terms');
        $this->consent($peer, 'program_terms');
        $assignment = $this->assignment($owner, status: 'submitted');
        $otherAssignment = $this->assignment($owner, status: 'submitted');
        $submission = $this->submission($assignment);
        $asset = $this->asset($submission);
        $disk->put($asset->private_file_key, 'private mission evidence');

        $parameters = ['membership' => $owner->public_id, 'assignment' => $assignment->public_id, 'asset' => $asset->public_id];
        $signed = URL::temporarySignedRoute('member.mission-assets.download', now()->addMinutes(5), $parameters);
        $this->getJson($signed)->assertUnauthorized();
        $this->actingAs($this->admin())->getJson($signed)->assertForbidden();
        $this->actingAs($peer->user)->getJson($signed)->assertNotFound();
        $this->getJson(URL::temporarySignedRoute('member.mission-assets.download', now()->addMinutes(5),
            array_replace($parameters, ['membership' => $peer->public_id])))->assertNotFound();

        $this->actingAs($owner->user);
        $detail = $this->getJson($this->memberAssignments($owner).'/'.$assignment->public_id)->assertOk();
        $link = $detail->json('data.submissions.0.assets.0.download_url');
        $detail->assertJsonPath('data.submissions.0.assets.0.id', $asset->public_id);
        $this->assertStringNotContainsString($asset->private_file_key, $detail->getContent());
        $this->getJson($link)->assertOk()->assertDownload(basename($asset->private_file_key))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertStreamedContent('private mission evidence');
        $this->getJson(strtok($link, '?'))->assertForbidden();
        $this->getJson($link.'&extra=1')->assertForbidden();
        $this->getJson(URL::temporarySignedRoute('member.mission-assets.download', now()->addMinutes(5),
            array_replace($parameters, ['assignment' => $otherAssignment->public_id])))->assertNotFound();

        $disk->delete($asset->private_file_key);
        $this->getJson($link)->assertNotFound();
        $this->travel(6)->minutes();
        $this->getJson($link)->assertForbidden();
    }

    public function test_admin_mission_download_checks_signature_assignment_and_missing_file(): void
    {
        $disk = Storage::fake('local');
        $owner = $this->member();
        $assignment = $this->assignment($owner, status: 'submitted');
        $otherAssignment = $this->assignment($owner, status: 'submitted');
        $asset = $this->asset($this->submission($assignment));
        $disk->put($asset->private_file_key, 'evidence');
        $parameters = ['assignment' => $assignment->public_id, 'asset' => $asset->public_id];
        $signed = URL::temporarySignedRoute('admin.mission-assets.download', now()->addMinutes(5), $parameters);

        $this->getJson($signed)->assertUnauthorized();
        $this->actingAs($this->admin())->getJson($signed.'&extra=1')->assertForbidden();
        $this->getJson(URL::temporarySignedRoute('admin.mission-assets.download', now()->addMinutes(5),
            array_replace($parameters, ['assignment' => $otherAssignment->public_id])))->assertNotFound();
        $disk->delete($asset->private_file_key);
        $this->getJson($signed)->assertNotFound();
        $this->travel(6)->minutes();
        $this->getJson($signed)->assertForbidden();
    }

    public function test_member_mission_list_and_detail_scope_and_redact_assignment_data(): void
    {
        $owner = $this->member();
        $peer = $this->member($owner->program);
        $this->consent($owner, 'program_terms');
        $late = $this->assignment($owner, due: '2026-11-26 00:00:00');
        $next = $this->assignment($owner, status: 'submitted');
        $foreign = $this->assignment($peer);
        $asset = $this->asset($this->submission($next));

        $base = $this->memberAssignments($owner);
        $this->getJson($base)->assertUnauthorized();
        $this->actingAs($this->admin())->getJson($base)->assertForbidden();
        $this->actingAs($owner->user)->getJson($base)->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $late->public_id)->assertJsonPath('data.0.overdue', true)
            ->assertJsonPath('data.0.status', 'to_do')->assertJsonPath('data.1.id', $next->public_id)
            ->assertJsonPath('data.1.overdue', false)->assertJsonPath('data.1.status', 'submitted');
        $this->getJson("$base/{$foreign->public_id}")->assertNotFound();
        $detail = $this->getJson("$base/{$next->public_id}")->assertOk()
            ->assertJsonPath('data.program_member_id', $owner->public_id)
            ->assertJsonPath('data.program_id', $owner->program->public_id)
            ->assertJsonPath('data.mission_id', DB::table('missions')->find($next->mission_id)->public_id);
        $this->assertEqualsCanonicalizing(['id', 'program_member_id', 'mission_id', 'program_id', 'evidence',
            'overdue', 'status', 'assigned_at', 'due_at', 'title', 'brief', 'type', 'point_value', 'submissions'],
            array_keys($detail->json('data')));
        $this->assertEqualsCanonicalizing(['id', 'version', 'content_url', 'status', 'submitted_at', 'reviews', 'assets'],
            array_keys($detail->json('data.submissions.0')));
        $this->assertEqualsCanonicalizing(['id', 'type', 'download_url'], array_keys($detail->json('data.submissions.0.assets.0')));
        $this->assertStringNotContainsString($asset->private_file_key, $detail->getContent());
        $this->postJson("$base/{$foreign->public_id}/submissions")->assertNotFound();
        $this->assertDatabaseCount('mission_submissions', 1);
    }

    #[DataProvider('evidenceModes')]
    public function test_submission_enforces_each_mission_evidence_mode(string $mode, bool $link, bool $screenshot, array $required): void
    {
        $disk = Storage::fake('local');
        $owner = $this->member();
        $this->consent($owner, 'program_terms');
        $assignment = $this->assignment($owner, $this->mission($owner->program, ['mode' => $mode]));
        $route = $this->memberAssignments($owner)."/{$assignment->public_id}/submissions";
        $this->actingAs($owner->user);

        if ($required !== []) {
            $this->postJson($route, [])->assertUnprocessable()->assertJsonValidationErrors($required);
            $this->assertDatabaseCount('mission_submissions', 0);
        }

        $payload = $link ? ['content_url' => 'https://example.test/story'] : [];
        if ($screenshot) {
            $payload['screenshot'] = $this->png();
        }
        $response = $this->postJson($route, $payload)->assertCreated()
            ->assertJsonPath('data.status', 'submitted')->assertJsonPath('data.version', 1);
        $this->assertDatabaseHas('mission_submissions', [
            'public_id' => $response->json('data.id'), 'mission_assignment_id' => $assignment->id,
            'content_url' => $payload['content_url'] ?? null,
        ]);
        $this->assertDatabaseCount('submission_assets', (int) $screenshot);
        $this->assertCount((int) $screenshot, $disk->allFiles());
    }

    public static function evidenceModes(): array
    {
        return [
            'link' => ['link', true, false, ['content_url']],
            'screenshot' => ['screenshot', false, true, ['screenshot']],
            'both' => ['both', true, true, ['content_url', 'screenshot']],
            'either with link' => ['either', true, false, ['content_url']],
            'either with screenshot' => ['either', false, true, ['content_url']],
            'none' => ['none', false, false, []],
        ];
    }

    public function test_submission_applies_late_policies_and_preserves_versions(): void
    {
        $owner = $this->member();
        $this->consent($owner, 'program_terms');
        $late = $this->mission($owner->program, ['late_submission_allowed' => true]);
        $revisable = $this->mission($owner->program, ['late_revision_allowed' => true]);
        $date = '2026-11-26 00:00:00';
        $blockedInitial = $this->assignment($owner, $revisable, due: $date);
        $blockedRevision = $this->assignment($owner, $late, 'revision', $date);
        $initial = $this->assignment($owner, $this->mission($owner->program, ['late_submission_allowed' => true]), due: $date);
        $revision = $this->assignment($owner, $this->mission($owner->program, ['late_revision_allowed' => true]), 'revision', $date);
        $prior = $this->submission($revision, status: 'revision');
        $base = $this->memberAssignments($owner);

        $this->postJson("$base/{$initial->public_id}/submissions")->assertUnauthorized();
        $this->actingAs($this->admin())->postJson("$base/{$initial->public_id}/submissions")->assertForbidden();
        $this->actingAs($owner->user);
        $this->postJson("$base/{$blockedInitial->public_id}/submissions")->assertConflict();
        $this->postJson("$base/{$blockedRevision->public_id}/submissions")->assertConflict();
        $this->postJson("$base/{$initial->public_id}/submissions")->assertCreated()->assertJsonPath('data.version', 1);
        $this->postJson("$base/{$revision->public_id}/submissions")->assertCreated()->assertJsonPath('data.version', 2);
        $this->assertDatabaseHas('mission_submissions', ['id' => $prior->id, 'status' => 'revision']);
        $this->assertDatabaseCount('mission_submissions', 3);
    }

    public function test_submission_rejects_bad_uploads_and_applies_its_upload_rate_limit(): void
    {
        $disk = Storage::fake('local');
        $owner = $this->member();
        $this->consent($owner, 'program_terms');
        $assignment = $this->assignment($owner, $this->mission($owner->program, ['mode' => 'screenshot']));
        $route = $this->memberAssignments($owner)."/{$assignment->public_id}/submissions";
        $this->actingAs($owner->user);
        $png = $this->png();
        $oversized = UploadedFile::fake()->createWithContent('oversized.png', $png->getContent().str_repeat(' ', 33 * 1024));
        $this->postJson($route, ['screenshot' => $oversized])
            ->assertUnprocessable()->assertJsonValidationErrors('screenshot');
        for ($attempt = 2; $attempt <= 15; $attempt++) {
            $fixture = UploadedFile::fake()->createWithContent('fake.png', 'not an image');
            $file = new UploadedFile($fixture->getPathname(), 'fake.png', 'image/png', UPLOAD_ERR_OK, true);
            $this->postJson($route, ['screenshot' => $file])->assertUnprocessable()->assertJsonValidationErrors('screenshot');
        }
        $this->postJson($route, ['screenshot' => $this->png()])->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertDatabaseHas('mission_assignments', ['id' => $assignment->id, 'status' => 'to_do']);
        $this->assertDatabaseCount('mission_submissions', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_admin_submission_queue_filters_status_across_programs_and_paginates_by_due_date(): void
    {
        $owner = $this->member();
        $other = $this->member();
        $route = '/api/admin/mission-submissions';
        $this->getJson($route)->assertUnauthorized();
        $this->actingAs($owner->user)->getJson($route)->assertForbidden();
        $this->actingAs($this->admin())->getJson($route)->assertOk()->assertJsonPath('data', []);
        $this->assignment($owner, status: 'revision', due: '2026-11-25 00:00:00');
        $this->assignment($owner, status: 'approved', due: '2026-11-25 00:00:00');
        $first = $this->assignment($other, status: 'submitted', due: '2026-11-27 00:00:00');
        $second = $this->assignment($owner, status: 'submitted', due: '2026-11-27 00:00:00');
        for ($i = 0; $i < 23; $i++) {
            $this->assignment($owner, status: 'submitted');
        }
        $last = $this->assignment($other, status: 'submitted', due: '2026-12-04 00:00:00');
        $this->getJson($route)->assertOk()->assertJsonCount(25, 'data')
            ->assertJsonPath('data.0.id', $first->public_id)->assertJsonPath('data.1.id', $second->public_id);
        $this->getJson("$route?page=2")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $last->public_id);
    }

    public function test_admin_assignment_preview_preserves_ordered_versions_and_rejects_inconsistent_program(): void
    {
        $owner = $this->member();
        $assignment = $this->assignment($owner, status: 'submitted');
        $mismatched = $this->assignment($owner, $this->mission($this->program()));
        $older = $this->submission($assignment, status: 'revision');
        $newer = $this->submission($assignment, 2);
        $asset = $this->asset($older);
        $admin = $this->admin();
        $this->insert('submission_reviews', ['submission_id' => $older->id, 'reviewer_id' => $admin->id,
            'decision' => 'revision', 'comment' => 'Replace screenshot', 'reviewed_at' => now()]);
        $base = '/api/admin/mission-assignments';
        $url = "$base/{$assignment->public_id}";
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs($owner->user)->getJson($url)->assertForbidden();
        $response = $this->actingAs($admin)->getJson($url)->assertOk()
            ->assertJsonCount(2, 'data.submissions')
            ->assertJsonPath('data.submissions.0.id', $newer->public_id)
            ->assertJsonPath('data.submissions.0.reviews', [])
            ->assertJsonPath('data.submissions.1.id', $older->public_id)
            ->assertJsonPath('data.submissions.1.reviews.0.comment', 'Replace screenshot')
            ->assertJsonPath('data.submissions.1.assets.0.id', $asset->public_id);
        $this->assertStringNotContainsString($asset->private_file_key, $response->getContent());
        $this->getJson("$base/{$mismatched->public_id}")->assertNotFound();
    }

    public function test_mission_review_rejects_foreign_submissions_and_applies_point_delegation(): void
    {
        $owner = $this->member();
        $free = $this->assignment($owner, status: 'submitted');
        $paid = $this->assignment($owner, $this->mission($owner->program, attributes: ['point_value' => 10]), 'submitted');
        $freeVersion = $this->submission($free);
        $paidVersion = $this->submission($paid);
        $base = '/api/admin/mission-assignments';
        $payload = ['decision' => 'approved', 'comment' => 'Checked'];
        $freeUrl = "$base/{$free->public_id}/submissions/{$freeVersion->public_id}/review";
        config(['hai.operational_mission_points_enabled' => false]);

        $this->postJson($freeUrl, $payload)->assertUnauthorized();
        $this->actingAs($this->admin())->postJson("$base/{$free->public_id}/submissions/{$paidVersion->public_id}/review", $payload)->assertNotFound();
        $this->postJson("$base/{$paid->public_id}/submissions/{$paidVersion->public_id}/review", $payload)->assertServiceUnavailable();
        $this->assertDatabaseCount('submission_reviews', 0);
        $this->assertDatabaseHas('mission_submissions', ['id' => $paidVersion->id, 'status' => 'submitted']);
        $this->postJson($freeUrl, $payload)->assertNoContent();
        $this->assertDatabaseHas('mission_submissions', ['id' => $freeVersion->id, 'status' => 'approved']);
        $this->assertDatabaseCount('point_transactions', 0);
    }

    public function test_mission_approval_rolls_back_credit_review_and_status_when_audit_fails(): void
    {
        config(['hai.operational_mission_points_enabled' => true, 'hai.mission_ranking_eligible' => true]);
        $owner = $this->member();
        $mission = $this->mission($owner->program, attributes: ['point_value' => 10]);
        $assignment = $this->assignment($owner, $mission, 'submitted');
        $submission = $this->submission($assignment);
        DB::unprepared("CREATE TEMP TRIGGER fail_mission_audit BEFORE INSERT ON audit_logs
            WHEN NEW.action = 'mission_submission.approved' BEGIN SELECT RAISE(ABORT, 'test audit failure'); END");

        $route = "/api/admin/mission-assignments/{$assignment->public_id}/submissions/{$submission->public_id}/review";
        $this->actingAs($this->admin())->postJson($route, ['decision' => 'approved', 'comment' => 'Checked'])
            ->assertInternalServerError();
        $this->assertDatabaseHas('mission_assignments', ['id' => $assignment->id, 'status' => 'submitted']);
        $this->assertDatabaseHas('mission_submissions', ['id' => $submission->id, 'status' => 'submitted']);
        $this->assertDatabaseCount('submission_reviews', 0);
        $this->assertDatabaseCount('point_transactions', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_home_calculates_each_cohort_and_keeps_only_owned_pending_mission_reminders(): void
    {
        $member = $this->member();
        $cohort = $this->member(attributes: ['start_date' => '2026-11-20'], user: $member->user);
        $peer = $this->member($member->program);
        $this->consent($member, 'program_terms');
        $pending = $this->assignment($member, due: '2026-11-28 12:00:00');
        $revision = $this->assignment($member, status: 'revision');
        $this->assignment($member, status: 'submitted');
        $this->assignment($member, status: 'approved');
        $this->assignment($peer);
        $this->assignment($member, $this->mission($cohort->program));
        foreach (['2026-10-30', '2026-11-25', '2026-11-26', '2026-11-28', '2026-11-29'] as $date) {
            DB::table('daily_checkins')->insert(['program_member_id' => $member->id,
                'checkin_date' => $date, 'checked_in_at' => now(), 'source' => 'member']);
        }
        DB::table('point_transactions')->insert(['program_member_id' => $member->id, 'event_type' => 'daily_checkin',
            'points_delta' => 7, 'idempotency_key' => 'home-fixture-credit', 'created_at' => now()]);
        $this->actingAs($member->user)->getJson("/api/member/programs/{$member->public_id}/home")->assertOk()
            ->assertExactJson(['data' => [
                'id' => $member->public_id, 'status' => 'active', 'timezone' => 'Asia/Jakarta',
                'today' => '2026-11-28', 'start_date' => '2026-11-01', 'end_date' => '2027-01-29',
                'day' => 28, 'streak' => 1, 'checkin_dates' => ['2026-11-28', '2026-11-26', '2026-11-25'],
                'wallet_balance' => 7, 'mission_reminders' => [
                    ['id' => $pending->public_id, 'title' => 'Test mission', 'status' => 'to_do', 'due_at' => $pending->due_at],
                    ['id' => $revision->public_id, 'title' => 'Test mission', 'status' => 'revision', 'due_at' => $revision->due_at],
                ],
            ]]);
        $this->getJson("/api/member/programs/{$cohort->public_id}/home")->assertOk()
            ->assertJsonPath('data.day', 9)->assertJsonPath('data.streak', 0)->assertJsonPath('data.mission_reminders', []);
    }

    public function test_admin_mission_index_validates_program_filter_and_paginates_only_the_selected_program(): void
    {
        $owner = $this->member();
        $other = $this->member();
        $route = '/api/admin/missions';
        $this->getJson($route)->assertUnauthorized();
        $this->actingAs($owner->user)->getJson($route)->assertForbidden();
        $this->actingAs($this->admin());
        $this->getJson("$route?program_id={$owner->program_id}")->assertUnprocessable()->assertJsonValidationErrors('program_id');
        $this->getJson("$route?program_id=".Str::uuid())->assertUnprocessable()->assertJsonValidationErrors('program_id');

        $first = $this->mission($owner->program, attributes: ['title' => 'First']);
        for ($i = 0; $i < 24; $i++) {
            $this->mission($owner->program);
        }
        $last = $this->mission($owner->program, attributes: ['title' => 'Last']);
        $foreign = $this->mission($other->program);
        $filtered = "$route?program_id={$owner->program->public_id}";
        $this->getJson($route)->assertOk()->assertJsonPath('data.0.id', $foreign->public_id);
        $this->getJson($filtered)->assertOk()->assertJsonCount(25, 'data')
            ->assertJsonPath('data.0.id', $last->public_id)->assertJsonMissing(['id' => $foreign->public_id]);
        $this->getJson("$filtered&page=2")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $first->public_id);
    }

    public function test_mission_authoring_checks_roles_input_and_delegation_and_preserves_assigned_program(): void
    {
        config(['hai.operational_mission_points_enabled' => false]);
        $member = $this->member();
        $other = $this->program();
        $route = '/api/admin/missions';
        $payload = [
            'program_id' => $member->program->public_id, 'title' => 'Brief title', 'type' => 'story',
            'brief' => 'Original brief', 'status' => 'draft', 'point_value' => 0,
            'deadline_at' => '2026-12-03T19:00:00+07:00',
            'evidence' => ['mode' => 'link', 'late_submission_allowed' => false, 'late_revision_allowed' => true],
        ];
        $this->postJson($route, $payload)->assertUnauthorized();
        $this->actingAs($member->user)->postJson($route, $payload)->assertForbidden();
        $admin = $this->admin();
        $this->actingAs($admin)->postJson($route, ['status' => str_repeat('x', 33), 'type' => ['story']])
            ->assertUnprocessable()->assertJsonValidationErrors('program_id');
        $invalid = array_replace($payload, [
            'title' => '', 'brief' => ['wrong'], 'type' => ['story'], 'status' => str_repeat('x', 33),
            'point_value' => -1, 'deadline_at' => '2026-12-03',
            'evidence' => ['mode' => 'invalid', 'late_submission_allowed' => 'maybe'],
        ]);
        $this->postJson($route, $invalid)->assertUnprocessable()->assertJsonValidationErrors([
            'title', 'type', 'brief', 'status', 'point_value', 'deadline_at', 'evidence.mode',
            'evidence.late_submission_allowed', 'evidence.late_revision_allowed',
        ]);
        $this->postJson($route, array_replace($payload, ['point_value' => 5]))->assertForbidden();
        $this->assertDatabaseCount('missions', 0);
        $created = $this->postJson($route, $payload)->assertCreated()
            ->assertJsonPath('data.status', 'draft')->assertJsonPath('data.deadline_at', '2026-12-03 12:00:00')
            ->assertJsonPath('data.type', 'story')->json('data.id');
        $target = "$route/$created";
        $edited = array_replace($payload, ['program_id' => $other->public_id, 'status' => 'published', 'brief' => 'New brief']);

        $this->actingAs($member->user)->putJson($target, $edited)->assertForbidden();
        $this->actingAs($admin)->putJson("$route/".Str::uuid(), $edited)->assertNotFound();
        $this->putJson($target, ['title' => 'x'])->assertUnprocessable()->assertJsonValidationErrors(['type', 'deadline_at']);
        $this->putJson($target, array_replace($edited, ['point_value' => 5]))->assertForbidden();

        $mission = DB::table('missions')->where('public_id', $created)->first();
        $assignment = $this->assignment($member, $mission);
        $this->putJson($target, $edited)->assertOk()->assertJsonPath('data.id', $created)
            ->assertJsonPath('data.program_id', $member->program->public_id)->assertJsonPath('data.brief', 'New brief')
            ->assertJsonPath('data.status', 'published')->assertJsonCount(3, 'data.evidence')
            ->assertJsonPath('data.evidence.mode', 'link')
            ->assertJsonPath('data.evidence.late_submission_allowed', false)
            ->assertJsonPath('data.evidence.late_revision_allowed', true);
        $this->assertDatabaseHas('missions', ['id' => $mission->id, 'program_id' => $member->program_id,
            'brief' => 'New brief', 'status' => 'published', 'point_value' => 0]);
        $this->assertDatabaseHas('mission_assignments', ['id' => $assignment->id, 'mission_id' => $mission->id,
            'status' => 'to_do', 'due_at' => $assignment->due_at]);
    }

    public function test_guests_cannot_edit_missions(): void
    {
        $mission = $this->mission($this->program());

        $this->putJson("/api/admin/missions/{$mission->public_id}")->assertUnauthorized();
    }

    public function test_assignment_validates_target_status_and_due_date_and_records_audit_atomically(): void
    {
        $member = $this->member(attributes: ['status' => 'approved']);
        $blocked = $this->member($member->program, ['status' => 'invited']);
        $admin = $this->admin();
        $staff = $this->member($member->program, user: $admin);
        $mission = $this->mission($member->program);
        $route = "/api/admin/missions/{$mission->public_id}/assignments";
        $payload = ['program_member_id' => $member->public_id, 'due_at' => '2026-12-03T19:00:00+07:00'];

        $this->postJson($route, $payload)->assertUnauthorized();
        $this->actingAs($member->user)->postJson($route, $payload)->assertForbidden();
        $this->actingAs($admin)->postJson($route, array_replace($payload, ['due_at' => '2026-12-03']))
            ->assertUnprocessable()->assertJsonValidationErrors('due_at');
        foreach ([$blocked, $staff] as $target) {
            $this->postJson($route, array_replace($payload, ['program_member_id' => $target->public_id]))->assertNotFound();
        }
        $this->postJson('/api/admin/missions/'.Str::uuid().'/assignments', $payload)->assertNotFound();
        $this->assertDatabaseCount('mission_assignments', 0);

        $this->postJson($route, $payload)->assertNoContent(201);
        $assignment = DB::table('mission_assignments')->sole();
        $this->assertDatabaseHas('mission_assignments', ['id' => $assignment->id,
            'mission_id' => $mission->id, 'program_member_id' => $member->id, 'status' => 'to_do',
            'due_at' => '2026-12-03 12:00:00']);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'mission_assignment.created',
            'entity_type' => 'mission_assignment', 'entity_id' => $assignment->id]);

        DB::unprepared("CREATE TEMP TRIGGER fail_assignment_audit BEFORE INSERT ON audit_logs
            WHEN NEW.action = 'mission_assignment.created' BEGIN SELECT RAISE(ABORT, 'fixture audit failure'); END");
        $ready = $this->member($member->program);
        $this->postJson($route, array_replace($payload, ['program_member_id' => $ready->public_id]))->assertInternalServerError();
        $this->assertDatabaseCount('mission_assignments', 1);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    private function mission(Program $program, array $evidence = [], array $attributes = []): object
    {
        return $this->insert('missions', $attributes + [
            'program_id' => $program->id,
            'title' => 'Test mission',
            'type' => 'story',
            'brief' => 'Test brief',
            'status' => 'published',
            'point_value' => 0,
            'deadline_at' => '2026-12-03 12:00:00',
            'evidence_requirements_json' => json_encode($evidence + [
                'mode' => 'none', 'late_submission_allowed' => false, 'late_revision_allowed' => false,
            ], JSON_THROW_ON_ERROR),
        ]);
    }

    private function assignment(ProgramMember $member, ?object $mission = null, string $status = 'to_do', string $due = '2026-12-03 12:00:00'): object
    {
        return $this->insert('mission_assignments', [
            'mission_id' => ($mission ?? $this->mission($member->program))->id,
            'program_member_id' => $member->id,
            'status' => $status,
            'assigned_at' => now(),
            'due_at' => $due,
        ]);
    }

    private function submission(object $assignment, int $version = 1, string $status = 'submitted'): object
    {
        return $this->insert('mission_submissions', [
            'mission_assignment_id' => $assignment->id, 'version' => $version,
            'status' => $status, 'submitted_at' => now(),
        ]);
    }

    private function asset(object $submission): object
    {
        return $this->insert('submission_assets', [
            'submission_id' => $submission->id, 'asset_type' => 'screenshot',
            'private_file_key' => 'mission-evidence/'.Str::uuid().'.png', 'mime_type' => 'image/png', 'size_bytes' => 8,
        ]);
    }

    private function memberAssignments(ProgramMember $member): string
    {
        return "/api/member/programs/{$member->public_id}/mission-assignments";
    }
}
