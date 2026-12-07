<?php

namespace App\Support;

use App\Models\ProgramMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class AccountDeletion
{
    public static function erase(User $owner): void
    {
        $files = DB::transaction(function () use ($owner): array {
            $user = User::query()->whereKey($owner->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->role === User::MEMBER, 403);
            if ($user->status === 'deleted') {
                return [];
            }
            $members = ProgramMember::query()->where('user_id', $user->id)->orderBy('id')->lockForUpdate()->get();
            $ids = $members->modelKeys();
            $assignments = DB::table('mission_assignments')->whereIn('program_member_id', $ids)->pluck('id');
            $submissions = DB::table('mission_submissions')->whereIn('mission_assignment_id', $assignments)->pluck('id');
            $referrals = DB::table('referral_invites')->whereIn('referrer_program_member_id', $ids)
                ->orWhereIn('candidate_program_member_id', $ids)
                ->when(strlen((string) config('hai_phase2.referral_hash_key')) >= 32,
                    fn ($query) => $query->orWhere('candidate_contact_hash', ReferralWorkflow::contactHash($user->email)))->pluck('id');
            $invitations = DB::table('account_invitations')->where('user_id', $user->id)->pluck('id');

            $files = DB::table('progress_photos')->whereIn('program_member_id', $ids)->pluck('private_file_key')
                ->merge(DB::table('agreements')->whereIn('program_member_id', $ids)->pluck('private_file_key'))
                ->merge(DB::table('submission_assets')->whereIn('submission_id', $submissions)->pluck('private_file_key'))
                ->filter()->unique()->values()->all();
            foreach ($files as $key) {
                DB::table('private_file_deletions')->insertOrIgnore(['file_key' => $key, 'created_at' => now()]);
            }

            // Free-text audit snapshots may contain old names, contacts, or evidence links.
            $entities = [
                'user' => [$user->id], 'program_member' => $ids, 'mission_assignment' => $assignments,
                'mission_submission' => $submissions, 'referral_invite' => $referrals, 'account_invitation' => $invitations,
            ];
            foreach (['agreement' => 'agreements', 'point_transaction' => 'point_transactions', 'reward_claim' => 'reward_claims',
                'privacy_request' => 'privacy_requests', 'weights' => 'weight_entries', 'activities' => 'activity_logs', 'photos' => 'progress_photos'] as $entity => $table) {
                $entities[$entity] = DB::table($table)->whereIn('program_member_id', $ids)->pluck('id');
            }
            DB::table('audit_logs')->where(function ($query) use ($user, $entities): void {
                $query->where('actor_id', $user->id);
                foreach ($entities as $type => $entityIds) {
                    $query->orWhere(fn ($row) => $row->where('entity_type', $type)->whereIn('entity_id', $entityIds));
                }
            })->update(['before_json' => '{}', 'after_json' => '{}', 'reason' => 'Personal data erased by account owner.']);

            foreach (['weight_entries', 'activity_logs', 'progress_photos', 'notifications', 'notification_preferences'] as $table) {
                DB::table($table)->whereIn('program_member_id', $ids)->delete();
            }
            DB::table('submission_assets')->whereIn('submission_id', $submissions)->delete();
            DB::table('submission_reviews')->whereIn('submission_id', $submissions)->update(['comment' => null]);
            DB::table('mission_submissions')->whereIn('id', $submissions)->update(['content_url' => null]);
            DB::table('agreements')->whereIn('program_member_id', $ids)->update(['private_file_key' => '', 'sha256' => null]);
            DB::table('reward_claims')->whereIn('program_member_id', $ids)->update(['fulfillment_reference' => null]);
            DB::table('mission_assignments')->whereIn('program_member_id', $ids)->whereIn('status', ['to_do', 'revision', 'submitted'])
                ->update(['status' => 'cancelled']);
            DB::table('privacy_requests')->whereIn('program_member_id', $ids)->where('status', 'pending')
                ->update(['status' => 'cancelled', 'completed_at' => now()]);
            DB::table('program_members')->whereIn('id', $ids)->update(['status' => 'deleted', 'initial_weight_kg' => null,
                'initial_height_cm' => null, 'referral_code' => null, 'updated_at' => now()]);
            DB::table('kol_registrations')->where('user_id', $user->id)->delete();
            DB::table('user_consents')->where('user_id', $user->id)->whereNull('withdrawn_at')->update(['withdrawn_at' => now()]);
            DB::table('otp_challenges')->whereIn('account_invitation_id', $invitations)->delete();
            DB::table('account_invitations')->where('user_id', $user->id)->delete();
            DB::table('outbound_messages')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [User::normalizeEmail($user->email)])->delete();
            DB::table('referral_candidates')->whereIn('referral_invite_id', $referrals)->delete();
            DB::table('referral_events')->whereIn('referral_invite_id', $referrals)->update(['reason' => null]);
            DB::table('referral_invites')->whereIn('id', $referrals)
                ->update(['candidate_contact_hash' => DB::raw('public_id'), 'contact_erased_at' => now()]);

            $user->forceFill(['name' => 'KOL Deleted '.$user->public_id, 'email' => $user->public_id.'@deleted.invalid',
                'phone' => null, 'phone_e164' => null, 'gender' => null, 'display_name' => null,
                'instagram_handle' => null, 'tiktok_handle' => null, 'email_verified_at' => null, 'phone_verified_at' => null,
                'password' => Str::random(64), 'remember_token' => null, 'status' => 'deleted', 'deleted_at' => now(),
                'auth_version' => $user->auth_version + 1])->save();
            AuditLog::record(null, 'account.deleted', 'user', $user->id, 'Account erased by its authenticated owner.', [], ['status' => 'deleted']);

            return $files;
        }, 3);

        if (config('session.driver') === 'database') {
            try {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $owner->id)->delete();
            } catch (\Throwable) {
                Log::warning('Deleted account sessions were revoked by auth version; session row cleanup failed.');
            }
        }
        // Commit the erasure and durable retry records before removing physical files.
        foreach ($files as $key) {
            try {
                if (Storage::disk('local')->delete($key)) {
                    DB::table('private_file_deletions')->where('file_key', $key)->delete();
                }
            } catch (\Throwable) {
                Log::warning('Account erasure file cleanup requires maintenance retry.');
            }
        }
    }
}
