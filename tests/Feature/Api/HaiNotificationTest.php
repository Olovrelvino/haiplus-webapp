<?php

namespace Tests\Feature\Api;

use App\Support\InAppNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class HaiNotificationTest extends HaiPhaseTwoTestCase
{
    public function test_notification_deduplication_read_unread_filters_and_owner_scope(): void
    {
        $member = $this->fundedMember();
        $payload = ['resource_id' => $member->public_id, 'status' => 'approved'];
        InAppNotification::send($member->id, 'mission_status', 'event-one', $payload);
        InAppNotification::send($member->id, 'mission_status', 'event-one', $payload);
        InAppNotification::send($member->id, 'mission_status', 'event-two', $payload);
        $this->assertDatabaseCount('notifications', 2);
        $notification = DB::table('notifications')->first();
        $url = '/api/member/programs/'.$member->public_id.'/notifications';
        $this->actingAs($member->user)->getJson($url)->assertOk()->assertJsonPath('unread_count', 2)
            ->assertJsonMissingPath('notifications.data.0.event_key')->assertJsonMissingPath('notifications.data.0.program_member_id');
        $this->patchJson($url.'/'.$notification->public_id, ['read' => true, 'program_member_id' => 99])->assertOk();
        $readAt = DB::table('notifications')->find($notification->id)->read_at;
        $this->travel(1)->minutes();
        $this->patchJson($url.'/'.$notification->public_id, ['read' => true])->assertOk();
        $this->assertSame($readAt, DB::table('notifications')->find($notification->id)->read_at);
        $this->getJson($url.'?read=unread')->assertOk()->assertJsonPath('unread_count', 1)->assertJsonCount(1, 'notifications.data');
        $this->getJson($url.'?read=read')->assertOk()->assertJsonCount(1, 'notifications.data');
        $this->patchJson($url.'/'.$notification->public_id, ['read' => false])->assertOk()->assertJsonPath('data.read_at', null);
        $this->getJson($url.'?read=bad')->assertUnprocessable();
        $other = $this->fundedMember();
        $this->actingAs($other->user)->patchJson('/api/member/programs/'.$other->public_id.'/notifications/'.$notification->public_id,
            ['read' => true])->assertNotFound();
        $this->getJson($url)->assertNotFound();
    }

    public function test_reminders_require_opt_in_and_use_local_day_and_event_deduplication(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-27 11:15:00', 'UTC'));
        config(['hai_phase2.reminders_enabled' => true]);
        $member = $this->fundedMember();
        $url = '/api/member/programs/'.$member->public_id.'/notification-preferences';
        $this->actingAs($member->user)->getJson($url)->assertOk()->assertExactJson(['data' => [
            'checkin_reminders' => false, 'mission_reminders' => false,
        ]]);
        $this->artisan('hai:phase2-tick')->assertSuccessful();
        $this->assertDatabaseCount('notifications', 0);
        $this->patchJson($url, ['checkin_reminders' => true, 'mission_reminders' => true, 'channel' => 'whatsapp'])
            ->assertOk()->assertJsonPath('data.checkin_reminders', true);
        $mission = $this->insert('missions', ['program_id' => $member->program_id, 'title' => 'Fixture mission',
            'type' => 'reflection', 'brief' => 'Dummy', 'deadline_at' => now()->addHours(2), 'point_value' => 0,
            'status' => 'published', 'evidence_requirements_json' => '{}']);
        $this->insert('mission_assignments', ['mission_id' => $mission->id, 'program_member_id' => $member->id,
            'status' => 'to_do', 'assigned_at' => now(), 'due_at' => now()->addHours(2)]);
        $this->artisan('hai:phase2-tick')->assertSuccessful();
        $this->artisan('hai:phase2-tick')->assertSuccessful();
        $this->assertSame(1, DB::table('notifications')->where('event_type', 'checkin_reminder')->count());
        $this->assertSame(1, DB::table('notifications')->where('event_type', 'mission_reminder')->count());
        $this->assertStringNotContainsString('email', DB::table('notifications')->pluck('payload_json')->implode(''));
        $this->travel(1)->days();
        DB::table('daily_checkins')->insert(['program_member_id' => $member->id, 'checkin_date' => '2026-11-28', 'checked_in_at' => now(), 'source' => 'member']);
        $this->artisan('hai:phase2-tick')->assertSuccessful();
        $this->assertSame(1, DB::table('notifications')->where('event_type', 'checkin_reminder')->count());
    }

    public function test_scheduler_expires_pending_and_issued_vouchers_and_refunds_only_configured_claims(): void
    {
        config(['hai_phase2.refund_expired' => true]);
        $member = $this->fundedMember();
        $pending = $this->submitClaim($member, $this->reward($member));
        $issued = $this->submitClaim($member, $this->reward($member), 'two');
        $this->actingAs($this->admin())->postJson('/api/admin/reward-claims/'.$issued.'/transitions', ['action' => 'approve', 'reason' => 'Issue'])->assertOk();
        $this->travel(8)->days();
        $this->artisan('hai:phase2-tick')->assertSuccessful();
        $this->artisan('hai:phase2-tick')->assertSuccessful();
        $this->assertDatabaseHas('reward_claims', ['public_id' => $pending, 'status' => 'expired']);
        $this->assertDatabaseHas('reward_claims', ['public_id' => $issued, 'status' => 'expired']);
        $this->assertDatabaseHas('issued_vouchers', ['status' => 'expired']);
        $this->assertSame(100, (int) DB::table('point_transactions')->sum('points_delta'));
        $this->assertSame(2, DB::table('point_transactions')->where('event_type', 'reward_refund')->count());
        $this->assertSame(2, DB::table('notifications')->where('event_type', 'reward_claim_status')->where('payload_json', 'like', '%expired%')->count());
    }

    public function test_disabled_notifications_and_scheduler_make_no_changes_and_notification_failure_rolls_back_approval(): void
    {
        $member = $this->fundedMember();
        $claim = $this->submitClaim($member, $this->reward($member));
        config(['hai_phase2.notifications_enabled' => false]);
        InAppNotification::send($member->id, 'mission_status', 'off', ['status' => 'approved']);
        $this->assertDatabaseCount('notifications', 0);
        $this->actingAs($member->user)->getJson('/api/member/programs/'.$member->public_id.'/notifications')->assertServiceUnavailable();
        config(['hai_phase2.notifications_enabled' => true]);
        DB::unprepared("CREATE TEMP TRIGGER deny_notification BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT, 'fixture failure'); END");
        $this->actingAs($this->admin())->postJson('/api/admin/reward-claims/'.$claim.'/transitions', ['action' => 'approve', 'reason' => 'Issue'])->assertInternalServerError();
        $this->assertDatabaseCount('issued_vouchers', 0);
        $this->assertDatabaseHas('reward_claims', ['public_id' => $claim, 'status' => 'pending_verification']);
        config(['hai_phase2.pic_approved' => false]);
        $this->travel(2)->days();
        $this->artisan('hai:phase2-tick')->assertSuccessful();
        $this->assertDatabaseHas('reward_claims', ['public_id' => $claim, 'status' => 'pending_verification']);
    }

    public function test_phase_one_mission_review_creates_status_event_without_private_evidence(): void
    {
        $member = $this->fundedMember();
        $mission = $this->insert('missions', ['program_id' => $member->program_id, 'title' => 'Fixture', 'type' => 'reflection',
            'brief' => 'Private brief', 'deadline_at' => now()->addDay(), 'point_value' => 0,
            'status' => 'published', 'evidence_requirements_json' => '{}']);
        $assignment = $this->insert('mission_assignments', ['mission_id' => $mission->id, 'program_member_id' => $member->id,
            'status' => 'submitted', 'assigned_at' => now(), 'due_at' => now()->addDay()]);
        $submission = $this->insert('mission_submissions', ['mission_assignment_id' => $assignment->id,
            'version' => 1, 'content_url' => 'https://private.example.test', 'status' => 'submitted', 'submitted_at' => now()]);
        $this->actingAs($this->admin())->postJson('/api/admin/mission-assignments/'.$assignment->public_id.'/submissions/'.$submission->public_id.'/review',
            ['decision' => 'revision', 'comment' => 'Private comment'])->assertNoContent();
        $notification = DB::table('notifications')->first();
        $this->assertSame('mission_status', $notification->event_type);
        $this->assertSame(['resource_id' => $assignment->public_id, 'status' => 'revision'], json_decode($notification->payload_json, true));
    }

    public function test_legacy_payload_values_cannot_expose_nested_sensitive_data_or_break_listing(): void
    {
        $member = $this->fundedMember();
        foreach (['null', '{"resource_id":42,"status":{"weight_kg":71,"private_file_key":"secret"}}', '"scalar"'] as $payload) {
            DB::table('notifications')->insert(['program_member_id' => $member->id, 'event_type' => 'mission_status',
                'channel' => 'in_app', 'payload_json' => $payload, 'status' => 'delivered', 'scheduled_at' => now(), 'sent_at' => now()]);
        }
        $response = $this->actingAs($member->user)->getJson('/api/member/programs/'.$member->public_id.'/notifications')->assertOk();
        $this->assertStringNotContainsString('weight_kg', $response->getContent());
        $this->assertStringNotContainsString('secret', $response->getContent());
        $response->assertJsonPath('notifications.data.0.payload', []);
    }

    public function test_sender_rechecks_opt_out_and_completed_checkin_before_reminder_delivery(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-27 11:15:00', 'UTC'));
        config(['hai_phase2.reminders_enabled' => true]);
        $member = $this->fundedMember();
        DB::table('notification_preferences')->insert(['program_member_id' => $member->id, 'checkin_reminders' => false]);
        InAppNotification::send($member->id, 'checkin_reminder', 'opt-out', ['date' => '2026-11-27']);
        DB::table('notification_preferences')->where('program_member_id', $member->id)->update(['checkin_reminders' => true]);
        DB::table('daily_checkins')->insert(['program_member_id' => $member->id, 'checkin_date' => '2026-11-27', 'checked_in_at' => now(), 'source' => 'member']);
        InAppNotification::send($member->id, 'checkin_reminder', 'completed', ['date' => '2026-11-27']);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_scheduler_reports_corrupt_claim_and_continues_other_expiries(): void
    {
        $member = $this->fundedMember();
        $broken = $this->submitClaim($member, $this->reward($member));
        $valid = $this->submitClaim($member, $this->reward($member), 'two');
        DB::table('reward_claims')->where('public_id', $broken)->update(['policy_json' => '{}']);
        $this->travel(2)->days();
        $this->artisan('hai:phase2-tick')->assertFailed();
        $this->assertDatabaseHas('reward_claims', ['public_id' => $broken, 'status' => 'pending_verification']);
        $this->assertDatabaseHas('reward_claims', ['public_id' => $valid, 'status' => 'expired']);
    }

    public function test_scheduler_waits_for_all_unused_vouchers_on_multi_voucher_claim(): void
    {
        $member = $this->fundedMember();
        $claim = $this->submitClaim($member, $this->reward($member));
        $this->actingAs($this->admin())->postJson('/api/admin/reward-claims/'.$claim.'/transitions', ['action' => 'approve', 'reason' => 'Issue'])->assertOk();
        $first = DB::table('issued_vouchers')->first();
        DB::table('issued_vouchers')->where('id', $first->id)->update(['expires_at' => now()->subSecond()]);
        DB::table('issued_vouchers')->insert(['reward_claim_id' => $first->reward_claim_id,
            'code' => strtoupper(bin2hex(random_bytes(16))), 'status' => 'available', 'issued_at' => now(), 'expires_at' => now()->addDay()]);
        $this->artisan('hai:phase2-tick')->assertSuccessful();
        $this->assertDatabaseHas('reward_claims', ['public_id' => $claim, 'status' => 'issued']);
        $this->travel(2)->days();
        $this->artisan('hai:phase2-tick')->assertSuccessful();
        $this->assertDatabaseHas('reward_claims', ['public_id' => $claim, 'status' => 'expired']);
    }
}
