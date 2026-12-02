<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HaiOperationalCoverageTest extends HaiApiTestCase
{
    public function test_account_intake_requires_login_and_rolls_back_when_the_audit_fails(): void
    {
        $route = '/api/admin/member-accounts';
        $data = ['name' => 'New KOL', 'email' => 'Mixed.Case@example.test', 'phone' => '081234567890'];
        $this->postJson($route, $data)->assertUnauthorized();
        $this->actingAs($this->admin())->postJson($route, $data)->assertCreated();
        $this->postJson($route, $data)->assertConflict();
        $this->assertSame(1, DB::table('users')->where('email', 'mixed.case@example.test')->count());
        $this->denyAudit('member_account.created');
        $this->postJson($route, ['name' => 'Rollback KOL', 'email' => 'rollback@example.test', 'phone' => '081234567891'])->assertInternalServerError();
        $this->assertDatabaseMissing('users', ['email' => 'rollback@example.test']);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_admin_programs_and_enrollments_show_empty_and_paginate_in_database_order(): void
    {
        $programs = '/api/admin/programs';
        $enrollments = '/api/admin/program-members';
        $this->getJson($programs)->assertUnauthorized();
        $member = User::factory()->create(['status' => 'active']);
        $this->actingAs($member)->getJson($programs)->assertForbidden();
        $this->actingAs($this->admin());
        $this->getJson($programs)->assertOk()->assertJsonPath('data', []);
        $this->getJson($enrollments)->assertOk()->assertJsonPath('data', []);

        $first = $this->program(['name' => 'First']);
        $firstEnrollment = $this->member($first, user: $member);
        for ($i = 0; $i < 24; $i++) {
            $this->member($this->program(), user: $member);
        }
        $last = $this->program(['name' => 'Last']);
        $lastEnrollment = $this->member($last, user: $member);
        $this->getJson($programs)->assertOk()->assertJsonCount(25, 'data')
            ->assertJsonPath('data.0.id', $first->public_id)->assertJsonPath('data.0.name', 'First');
        $this->getJson("$programs?page=2")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $last->public_id)->assertJsonPath('next_page_url', null);
        $this->getJson($enrollments)->assertOk()->assertJsonCount(25, 'data')
            ->assertJsonPath('data.0.id', $firstEnrollment->public_id);
        $this->getJson("$enrollments?page=2")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $lastEnrollment->public_id)->assertJsonPath('next_page_url', null);
    }

    public function test_account_intake_validates_and_stores_canonical_email_and_rejects_case_variants(): void
    {
        $route = '/api/admin/member-accounts';
        $legacy = User::factory()->create(['email' => 'Legacy.Case@example.test']);
        $this->actingAs($this->admin())->postJson($route, ['name' => 'First', 'email' => ' Different.Case@Example.TEST ', 'phone' => '081234567890'])
            ->assertCreated()->assertJsonPath('data.email', 'different.case@example.test');
        $this->postJson($route, ['name' => 'Second', 'email' => 'DIFFERENT.case@example.test', 'phone' => '081234567891'])->assertConflict();
        $this->postJson($route, ['name' => 'Legacy duplicate', 'email' => 'legacy.case@example.test', 'phone' => '081234567891'])->assertConflict();
        $this->postJson($route, ['name' => 'International address', 'email' => 'josé@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertSame('different.case@example.test', DB::table('users')->where('name', 'First')->value('email'));
        $this->assertSame('Legacy.Case@example.test', $legacy->fresh()->email);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_enrollment_creation_is_rolled_back_when_its_audit_fails(): void
    {
        $member = User::factory()->create(['status' => 'active']);
        $program = $this->program();
        $this->denyAudit('program_member.created');
        $this->actingAs($this->admin())->postJson('/api/admin/program-members', [
            'user_id' => $member->fresh()->public_id, 'program_id' => $program->public_id,
            'start_date' => '2026-11-01', 'end_date' => '2027-01-29',
        ])->assertInternalServerError();
        $this->assertDatabaseCount('program_members', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_enrollment_activation_checks_role_reason_account_status_and_rolls_back_on_audit_failure(): void
    {
        $inactive = $this->member(attributes: ['status' => 'approved'], user: User::factory()->create(['status' => 'inactive']));
        $approved = $this->member(attributes: ['status' => 'approved']);
        $route = "/api/admin/program-members/{$approved->public_id}/activation";
        $reason = ['reason' => 'Ready to participate'];
        $this->patchJson($route, $reason)->assertUnauthorized();
        $this->actingAs($approved->user)->patchJson($route, $reason)->assertForbidden();
        $this->actingAs($this->admin())->patchJson($route, ['reason' => str_repeat('x', 1001)])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->patchJson("/api/admin/program-members/{$inactive->public_id}/activation", $reason)->assertConflict();

        $this->denyAudit('program_member.activated');
        $this->patchJson($route, $reason)->assertInternalServerError();
        foreach ([$approved, $inactive] as $member) {
            $this->assertDatabaseHas('program_members', ['id' => $member->id, 'status' => 'approved', 'joined_at' => null]);
        }
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_member_and_admin_wallets_scope_ledgers_and_expose_only_public_fields(): void
    {
        $owner = $this->member();
        $peer = $this->member($owner->program);
        $admin = $this->admin();
        $staff = $this->member($owner->program, user: $admin);
        $this->consent($owner, 'program_terms');
        $adminRoute = "/api/admin/program-members/{$owner->public_id}/wallet";
        $memberRoute = "/api/member/programs/{$owner->public_id}/wallet";
        $this->getJson($adminRoute)->assertUnauthorized();
        $this->actingAs($owner->user)->getJson($adminRoute)->assertForbidden();
        $this->getJson("/api/member/programs/{$peer->public_id}/wallet")->assertNotFound();
        $this->getJson($memberRoute)->assertOk()->assertJsonPath('balance', 0)->assertJsonPath('transactions.data', []);
        $older = $this->credit($owner->id, 4);
        $latest = $this->credit($owner->id, 8);
        $foreign = $this->credit($peer->id, 20);

        $memberWallet = $this->getJson($memberRoute)->assertOk()->assertJsonPath('balance', 12)->assertJsonCount(2, 'transactions.data');
        $adminWallet = $this->actingAs($admin)->getJson($adminRoute)->assertOk()
            ->assertJsonPath('balance', 12)->assertJsonMissing(['id' => $foreign->public_id]);
        $this->assertSame($memberWallet->json('transactions.data'), $adminWallet->json('transactions.data'));
        $adminWallet->assertJsonPath('transactions.data.0.id', $latest->public_id)
            ->assertJsonPath('transactions.data.0.points_delta', 8)->assertJsonPath('transactions.data.1.id', $older->public_id);
        $this->assertEqualsCanonicalizing(['id', 'event_type', 'points_delta', 'ranking_eligible', 'created_at'],
            array_keys($adminWallet->json('transactions.data.0')));
        $this->getJson("/api/admin/program-members/{$staff->public_id}/wallet")->assertNotFound();
    }

    public function test_admin_checkin_history_denies_guests_members_and_staff_targets_and_minimizes_fields(): void
    {
        $member = $this->member();
        $admin = $this->admin();
        $staff = $this->member($member->program, user: $admin);
        $route = "/api/admin/program-members/{$member->public_id}/checkins";
        $row = $this->insert('daily_checkins', ['program_member_id' => $member->id,
            'checkin_date' => '2026-11-28', 'checked_in_at' => now(), 'source' => 'member']);

        $this->getJson($route)->assertUnauthorized();
        $this->actingAs($member->user)->getJson($route)->assertForbidden();
        $this->actingAs($admin)->getJson($route)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0', ['id' => $row->public_id, 'checkin_date' => $row->checkin_date,
                'checked_in_at' => $row->checked_in_at, 'source' => 'member']);
        $this->getJson("/api/admin/program-members/{$staff->public_id}/checkins")->assertNotFound();
    }

    public function test_adjustment_rejects_invalid_input_accepts_debit_and_rolls_back_on_audit_failure(): void
    {
        config(['hai.point_adjustments_enabled' => true]);
        $member = $this->member();
        $this->credit($member->id, 10);
        $route = "/api/admin/program-members/{$member->public_id}/point-adjustments";
        $valid = ['points_delta' => -4, 'reason' => 'Duplicate credit', 'idempotency_key' => 'debit-test'];

        $this->postJson($route, $valid)->assertUnauthorized();
        $this->actingAs($this->admin())->postJson($route, ['points_delta' => 0, 'reason' => '', 'idempotency_key' => 'bad key'])
            ->assertUnprocessable()->assertJsonValidationErrors(['points_delta', 'reason', 'idempotency_key']);
        $id = $this->postJson($route, $valid)->assertCreated()->assertJsonPath('data.points_delta', -4)->json('data.id');
        $this->assertDatabaseHas('point_transactions', ['public_id' => $id, 'points_delta' => -4,
            'program_member_id' => $member->id, 'ranking_eligible' => false]);
        $this->denyAudit('point_transaction.adjusted');
        $this->postJson($route, array_replace($valid, ['idempotency_key' => 'rollback-test']))->assertInternalServerError();
        $this->assertDatabaseCount('point_transactions', 2);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->getJson("/api/admin/program-members/{$member->public_id}/wallet")->assertOk()->assertJsonPath('balance', 6);
    }

    public function test_participation_json_and_csv_filter_program_paginate_and_export_across_chunks(): void
    {
        $owner = $this->member();
        $foreign = $this->member();
        $program = $owner->program;
        $route = "/api/admin/programs/{$program->public_id}/participation";
        $export = "$route/export";
        $this->getJson($route)->assertUnauthorized();
        $this->getJson($export)->assertUnauthorized();
        $this->actingAs($owner->user)->getJson($export)->assertForbidden();

        $rows = [];
        $users = User::factory()->count(500)->make()->map(fn (User $user) => $user->getAttributes())->all();
        foreach (array_chunk($users, 100) as $batch) {
            DB::table('users')->insert($batch);
        }
        foreach (DB::table('users')->where('id', '>', $foreign->user_id)->orderBy('id')->pluck('id') as $id) {
            $rows[] = ['user_id' => $id, 'program_id' => $program->id, 'status' => 'invited',
                'start_date' => '2026-11-01', 'end_date' => '2027-01-29'];
        }
        foreach (array_chunk($rows, 100) as $batch) {
            DB::table('program_members')->insert($batch);
        }
        $last = DB::table('program_members')->where('program_id', $program->id)->orderByDesc('id')->first();
        $this->credit($owner->id, 19);
        $this->insert('daily_checkins', ['program_member_id' => $owner->id, 'checkin_date' => '2026-11-28',
            'checked_in_at' => now(), 'source' => 'member']);
        foreach (['submitted', 'approved'] as $status) {
            $mission = $this->insert('missions', ['program_id' => $program->id,
                'title' => $status, 'type' => 'story', 'brief' => 'Fixture', 'deadline_at' => now(),
                'point_value' => 0, 'status' => 'published', 'evidence_requirements_json' => '{}']);
            $this->insert('mission_assignments', ['mission_id' => $mission->id, 'program_member_id' => $owner->id,
                'status' => $status, 'assigned_at' => now(), 'due_at' => now()]);
        }

        $this->actingAs($this->admin())->getJson($route)->assertOk()->assertJsonCount(25, 'data')
            ->assertJsonPath('data.0.id', $owner->public_id)->assertJsonPath('data.0.checkins', 1)
            ->assertJsonPath('data.0.submitted_missions', 1)->assertJsonPath('data.0.approved_missions', 1)
            ->assertJsonPath('data.0.point_balance', 19)->assertJsonPath('data.1.point_balance', 0)
            ->assertJsonMissing(['id' => $foreign->public_id]);
        $this->getJson("$route?page=21")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $last->public_id);
        $this->getJson('/api/admin/programs/'.Str::uuid().'/participation/export')->assertNotFound();
        $body = $this->getJson($export)->assertOk()->assertDownload('participation.csv')->streamedContent();
        $csv = array_map(static fn ($line) => str_getcsv($line, escape: ''), preg_split('/\r?\n/', trim($body)));
        $this->assertCount(502, $csv);
        $this->assertCount(501, array_unique(array_column(array_slice($csv, 1), 0)));
        $this->assertSame([$owner->public_id, 'active', '2026-11-01', '2027-01-29', '1', '1', '1', '19'], $csv[1]);
        $this->assertSame($last->public_id, $csv[501][0]);
        $this->assertNotContains($foreign->public_id, array_column($csv, 0));
    }

    public function test_weekly_admin_and_monthly_member_ranking_apply_shared_ties_sunday_and_scope(): void
    {
        config(['hai.leaderboard' => ['limit' => 10, 'week_start' => 'sunday', 'tie_rule' => 'shared_rank']]);
        $owner = $this->member();
        $peer = $this->member($owner->program);
        $foreign = $this->member();
        $this->consent($owner, 'program_terms', 'leaderboard_display');
        $this->consent($peer, 'leaderboard_display');
        $this->consent($foreign, 'leaderboard_display');
        $owner->user->forceFill(['display_name' => 'One'])->save();
        $peer->user->forceFill(['display_name' => 'Two'])->save();
        $foreign->user->forceFill(['display_name' => 'Outside'])->save();
        $this->credit($owner->id, 10, '2026-11-22');
        $this->credit($owner->id, 5, '2026-11-21');
        $this->credit($peer->id, 10, '2026-11-23');
        $this->credit($foreign->id, 100);
        $member = "/api/member/programs/{$owner->public_id}/leaderboard";
        $admin = "/api/admin/programs/{$owner->program->public_id}/leaderboard";

        $this->getJson("$admin?period=weekly")->assertUnauthorized();
        $this->actingAs($owner->user)->getJson("$admin?period=weekly")->assertForbidden();
        $this->getJson($member)->assertUnprocessable()->assertJsonValidationErrors('period');
        $foreignMember = "/api/member/programs/{$foreign->public_id}/leaderboard";
        $this->getJson("$foreignMember?period=monthly")->assertNotFound();
        $this->getJson("$member?period=monthly")->assertOk()->assertExactJson([
            'period' => 'monthly', 'starts_on' => '2026-11-01', 'ends_on' => '2026-11-30', 'data' => [
                ['rank' => 1, 'display_name' => 'One', 'points' => 15], ['rank' => 2, 'display_name' => 'Two', 'points' => 10],
            ],
        ]);
        $weekly = $this->getJson("$member?period=weekly")->assertOk()->json();
        $this->actingAs($this->admin())->getJson("$member?period=monthly")->assertForbidden();
        $this->getJson("$admin?period=daily")->assertUnprocessable()->assertJsonValidationErrors('period');
        $this->getJson("$admin?period=weekly")->assertOk()->assertExactJson($weekly);
        $this->assertEquals([
            'period' => 'weekly', 'starts_on' => '2026-11-22', 'ends_on' => '2026-11-28', 'data' => [
                ['rank' => 1, 'display_name' => 'One', 'points' => 10], ['rank' => 1, 'display_name' => 'Two', 'points' => 10],
            ],
        ], $weekly);
    }

    private function credit(int $membershipId, int $points, string $date = '2026-11-28'): object
    {
        return $this->insert('point_transactions', ['program_member_id' => $membershipId, 'event_type' => 'daily_checkin',
            'points_delta' => $points, 'ranking_eligible' => true, 'ranking_date' => $date,
            'idempotency_key' => (string) Str::uuid(), 'created_at' => now()]);
    }

    private function denyAudit(string $action): void
    {
        $this->rejectDatabaseInsert('fail_operational_audit', 'audit_logs', "{$action}");
    }
}
