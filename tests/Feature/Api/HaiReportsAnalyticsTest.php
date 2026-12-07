<?php

namespace Tests\Feature\Api;

class HaiReportsAnalyticsTest extends HaiApiTestCase
{
    public function test_reports_aggregate_wib_dates_unique_assignments_valid_credits_and_deleted_history(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-11-28 01:00:00', 'UTC'));
        $owner = $this->member(attributes: ['start_date' => '2026-11-26']);
        $owner->forceFill(['joined_at' => '2026-11-25 17:00:00', 'initial_weight_kg' => 63.25])->save();
        $owner->user->forceFill(['name' => '=Member', 'phone' => '+6281234567890'])->save();
        $deleted = $this->member($owner->program, ['start_date' => '2026-11-26', 'status' => 'deleted']);
        $deleted->forceFill(['joined_at' => '2026-11-25 17:00:00'])->save();
        $deleted->user->forceFill(['status' => 'deleted', 'name' => 'KOL Deleted fixture', 'deleted_at' => '2026-11-27 09:00:00'])->save();
        $this->member($owner->program, ['status' => 'invited']);
        foreach ([[$owner, '2026-11-26', '2026-11-26 01:00:00'], [$owner, '2026-11-28', '2026-11-28 01:00:00'],
            [$deleted, '2026-11-27', '2026-11-27 01:00:00']] as [$member, $day, $time]) {
            $this->insert('daily_checkins', ['program_member_id' => $member->id, 'checkin_date' => $day, 'checked_in_at' => $time, 'source' => 'member']);
        }
        foreach ([[$owner, 'story', 'approved'], [$owner, 'tiktok', 'revision'], [$deleted, 'story', 'cancelled']] as $i => [$member, $type, $state]) {
            $mission = $this->insert('missions', ['program_id' => $owner->program_id, 'title' => 'Fixture '.$i, 'type' => $type,
                'brief' => 'Fixture brief', 'deadline_at' => now()->addDay(), 'point_value' => 50, 'status' => 'published', 'evidence_requirements_json' => '{}']);
            $assignment = $this->insert('mission_assignments', ['mission_id' => $mission->id, 'program_member_id' => $member->id,
                'status' => $state, 'assigned_at' => '2026-11-25 17:00:00', 'due_at' => now()->addDay()]);
            for ($version = 1; $version <= ($i === 1 ? 2 : 1); $version++) {
                $this->insert('mission_submissions', ['mission_assignment_id' => $assignment->id, 'version' => $version,
                    'status' => $state === 'cancelled' ? 'submitted' : $state, 'submitted_at' => '2026-11-27 01:00:00']);
            }
        }
        foreach ([[$owner, 40, '2026-11-25 17:00:00'], [$deleted, 10, '2026-11-27 01:00:00'], [$owner, 999, '2026-11-25 16:59:59']] as $i => [$member, $points, $time]) {
            $this->insert('point_transactions', ['program_member_id' => $member->id, 'event_type' => 'daily_checkin',
                'points_delta' => $points, 'ranking_eligible' => true, 'idempotency_key' => 'report-credit-'.$i, 'created_at' => $time]);
        }
        $credit = $this->insert('point_transactions', ['program_member_id' => $owner->id, 'event_type' => 'mission_approved',
            'points_delta' => 90, 'ranking_eligible' => true, 'idempotency_key' => 'report-reversed', 'created_at' => now()]);
        $this->insert('point_transactions', ['program_member_id' => $owner->id, 'event_type' => 'participation_reversal',
            'points_delta' => -90, 'ranking_eligible' => true, 'reversal_of_id' => $credit->id, 'idempotency_key' => 'report-reversal', 'created_at' => now()]);
        $this->insert('point_transactions', ['program_member_id' => $owner->id, 'event_type' => 'reward_refund',
            'points_delta' => 20, 'ranking_eligible' => false, 'idempotency_key' => 'report-refund', 'created_at' => now()]);
        $base = '/api/admin/programs/'.$owner->program->public_id.'/participation';
        $query = '?only=analytics&range=custom&from=2026-11-26&to=2026-11-28';
        $this->getJson($base.$query)->assertUnauthorized();
        $this->actingAs($owner->user)->getJson($base.$query)->assertForbidden();
        $response = $this->actingAs($this->admin())->getJson($base.$query)->assertOk()
            ->assertJsonPath('data.timezone', 'Asia/Jakarta')->assertJsonPath('data.summary.total_members', 3)
            ->assertJsonPath('data.summary.eligible_days', 5)->assertJsonPath('data.summary.valid_checkins', 3)
            ->assertJsonPath('data.summary.checkin_compliance', 60)->assertJsonPath('data.summary.mission_completion_rate', 33.3)
            ->assertJsonPath('data.summary.total_points_issued', 50)->assertJsonCount(3, 'data.checkin_trend')
            ->assertJsonCount(2, 'data.content_types');
        $this->assertSame(3, array_sum(array_column($response->json('data.submission_statuses'), 'total')));
        $this->assertStringNotContainsString('63.25', $response->getContent());
        $this->assertStringNotContainsString('+6281234567890', $response->getContent());
        $this->getJson($base.'?only=analytics&range=7')->assertOk()->assertJsonCount(7, 'data.checkin_trend');
        $this->getJson($base.'?only=analytics&range=30')->assertOk()->assertJsonCount(30, 'data.checkin_trend');
        $this->getJson($base.'?only=analytics&range=custom&from=2020-01-01&to=2026-11-28')->assertUnprocessable();
        $this->getJson($base.'?only=analytics&range=custom&from=2026-11-28&to=2026-11-26')->assertUnprocessable();
        $this->getJson($base.'?only=analytics&range=custom&from=2026-11-26&to[]=bad')->assertUnprocessable();
        $csv = $this->get($base.'/export?q=%3DMember&status=active')->assertOk()->streamedContent();
        $rows = array_map(fn ($line) => str_getcsv($line, escape: ''), preg_split('/\r?\n/', trim($csv)));
        $this->assertCount(2, $rows);
        $this->assertSame("'=Member", $rows[1][8]);
        $this->get($base.'/export?scope=analytics&range=7')->assertOk()->assertDownload('reports-analytics.csv');
        $this->get('/admin/participation?program='.$owner->program->public_id)->assertRedirect('/admin/reports?program='.$owner->program->public_id);
    }
}
