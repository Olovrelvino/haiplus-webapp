<?php

namespace Tests\Feature\Api;

use App\Support\AccountDeletion;
use App\Support\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HaiAccountDeletionTest extends HaiApiTestCase
{
    public function test_owner_erasure_revokes_access_anonymizes_evidence_and_preserves_report_history(): void
    {
        Storage::fake('local');
        $member = $this->member();
        $owner = $member->user;
        $owner->forceFill(['phone' => '+6281234567890', 'phone_e164' => '+6281234567890',
            'instagram_handle' => 'private.kol', 'gender' => 'female', 'password' => 'SyntheticPassword123!'])->save();
        $email = $owner->email;
        $peer = $this->member($member->program);
        $mission = $this->insert('missions', ['program_id' => $member->program_id, 'title' => 'Fixture mission',
            'type' => 'story', 'brief' => 'Fixture brief', 'deadline_at' => now()->addDay(), 'point_value' => 50,
            'status' => 'published', 'evidence_requirements_json' => '{}']);
        $assignment = $this->insert('mission_assignments', ['mission_id' => $mission->id, 'program_member_id' => $member->id,
            'status' => 'submitted', 'assigned_at' => now(), 'due_at' => now()->addDay()]);
        $submission = $this->insert('mission_submissions', ['mission_assignment_id' => $assignment->id,
            'version' => 1, 'content_url' => 'https://example.test/private-kol', 'status' => 'submitted', 'submitted_at' => now()]);
        Storage::disk('local')->put('mission-evidence/private.webp', 'fixture');
        $this->insert('submission_assets', ['submission_id' => $submission->id, 'asset_type' => 'screenshot',
            'private_file_key' => 'mission-evidence/private.webp', 'mime_type' => 'image/webp', 'size_bytes' => 7]);
        $this->insert('weight_entries', ['program_member_id' => $member->id, 'measured_on' => '2026-11-27',
            'weight_kg' => 65, 'created_at' => now()]);
        $this->insert('daily_checkins', ['program_member_id' => $member->id, 'checkin_date' => '2026-11-27',
            'checked_in_at' => now(), 'source' => 'member']);
        $this->insert('point_transactions', ['program_member_id' => $member->id, 'event_type' => 'daily_checkin',
            'points_delta' => 10, 'ranking_eligible' => true, 'ranking_date' => '2026-11-27',
            'idempotency_key' => 'erasure-fixture', 'created_at' => now()]);
        AuditLog::record($this->admin()->id, 'member_account.updated', 'user', $owner->id, $email, [], ['phone' => $owner->phone]);

        $this->deleteJson('/api/member/account')->assertUnauthorized();
        $this->actingAs($this->admin())->deleteJson('/api/member/account')->assertForbidden();
        $this->actingAs($owner)->deleteJson('/api/member/account')->assertNoContent();
        $this->assertGuest('web');
        $deleted = $owner->fresh();
        $this->assertSame('deleted', $deleted->status);
        $this->assertNotNull($deleted->deleted_at);
        $this->assertNotSame($email, $deleted->email);
        $this->assertNull($deleted->phone);
        $this->assertSame('female', $deleted->gender);
        $this->assertNull($deleted->instagram_handle);
        $this->assertDatabaseHas('program_members', ['id' => $member->id, 'status' => 'deleted']);
        $this->assertDatabaseHas('mission_assignments', ['id' => $assignment->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('mission_submissions', ['id' => $submission->id, 'content_url' => null]);
        $this->assertDatabaseEmpty('submission_assets');
        $this->assertDatabaseEmpty('weight_entries');
        Storage::disk('local')->assertMissing('mission-evidence/private.webp');
        $this->assertDatabaseCount('point_transactions', 1);
        $this->assertDatabaseCount('daily_checkins', 1);
        $this->assertSame('active', $peer->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'user', 'entity_id' => $owner->id,
            'action' => 'member_account.updated', 'after_json' => '{}', 'reason' => 'Personal data erased by account owner.']);
        AccountDeletion::erase($owner);
        $this->assertSame($deleted->auth_version, $owner->fresh()->auth_version);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'account.deleted')->count());
        $this->postJson('/api/login', ['email' => $email, 'password' => 'SyntheticPassword123!'])->assertUnprocessable();

        $this->actingAs($this->admin())->getJson('/api/admin/program-members?status=deleted')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'deleted')->assertJsonPath('data.0.user.phone', null);
        $this->patchJson('/api/admin/member-accounts/'.$deleted->public_id, ['name' => 'Restore personal data'])->assertForbidden();
        $this->postJson('/api/admin/program-members/'.$member->public_id.'/transitions', ['status' => 'active', 'reason' => 'Restore'])->assertConflict();
    }

    public function test_deleted_account_without_enrollment_remains_visible_as_an_anonymous_reference(): void
    {
        $owner = \App\Models\User::factory()->create(['status' => 'active']);
        $this->actingAs($owner)->deleteJson('/api/member/account')->assertNoContent();
        $this->actingAs($this->admin())->getJson('/api/admin/program-members?status=deleted')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $owner->public_id)
            ->assertJsonPath('data.0.program', null)->assertJsonPath('data.0.status', 'deleted');
    }
}
