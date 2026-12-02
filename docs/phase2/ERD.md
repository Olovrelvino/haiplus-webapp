# ERD Phase 2 HAI+

Diagram menunjukkan schema implementasi aditif. Seluruh `id` internal dan numeric FK menggunakan Laravel `id()`/`foreignId()->constrained()` yang menjadi BIGINT UNSIGNED pada MySQL. API memakai `public_id` UUID v4 lowercase, NOT NULL/UNIQUE dan default generator; numeric key tidak disajikan.

```mermaid
erDiagram
    users ||--o{ program_members : owns
    programs ||--o{ program_members : enrolls
    programs ||--o{ rewards : offers
    program_members ||--o{ reward_claims : requests
    rewards ||--o{ reward_claims : claimed
    program_members ||--o{ point_transactions : wallet
    reward_claims o|--o{ point_transactions : debit_and_refund
    point_transactions o|--o| point_transactions : reversal_of_id_unique
    reward_claims ||--o{ issued_vouchers : issues
    users o|--o{ issued_vouchers : used_by
    program_members ||--o{ referral_invites : referrer
    program_members o|--o| referral_invites : candidate_membership_unique
    programs ||--o{ referral_candidates : candidate_registry
    referral_invites ||--o| referral_candidates : attribution_unique
    referral_invites ||--o{ referral_events : append_only_events
    users o|--o{ referral_events : actor
    program_members ||--o{ notifications : receives
    program_members ||--o| notification_preferences : reminder_opt_in
    users o|--o{ audit_logs : actor

    rewards {
        bigint id PK
        uuid public_id UK
        bigint program_id FK "nullable legacy"
        string name
        string reward_type
        uint point_cost
        uint stock
        uint stock_reserved
        uint per_member_quota
        ushort minimum_program_day
        string fulfillment
        ushort voucher_valid_days
        text terms
        timestamp starts_at
        timestamp expires_at
        boolean is_active
        timestamp archived_at
    }
    reward_claims {
        bigint id PK
        uuid public_id UK
        bigint program_member_id FK
        bigint reward_id FK
        uint points_spent
        string status
        string idempotency_key "unique within enrollment"
        json policy_json "nullable legacy"
        timestamp claimed_at
        timestamp expires_at
        timestamp verified_at
    }
    point_transactions {
        bigint id PK
        uuid public_id UK
        bigint program_member_id FK
        bigint reward_claim_id FK "nullable"
        bigint reversal_of_id FK,UK "nullable"
        int points_delta
        string event_type
        boolean ranking_eligible
        string idempotency_key UK
        timestamp created_at
    }
    issued_vouchers {
        bigint id PK
        uuid public_id UK
        bigint reward_claim_id FK
        string code UK
        string status
        bigint used_by FK "nullable"
        string use_key
        timestamp issued_at
        timestamp used_at
        timestamp expires_at
    }
    referral_invites {
        bigint id PK
        uuid public_id UK
        bigint referrer_program_member_id FK
        bigint candidate_program_member_id FK,UK "nullable"
        string candidate_contact_hash
        string idempotency_key "unique within referrer"
        string status
        uint bonus_points
        json policy_json
        timestamp candidate_joined_at
    }
    referral_candidates {
        bigint id PK
        bigint program_id FK
        bigint referral_invite_id FK,UK
        string candidate_contact_hash "unique with program_id"
    }
    notifications {
        bigint id PK
        uuid public_id UK
        bigint program_member_id FK
        string event_type
        string event_key "unique within enrollment"
        string channel
        json payload_json
        string status
        timestamp scheduled_at
        timestamp sent_at
        timestamp read_at
    }
    notification_preferences {
        bigint id PK
        bigint program_member_id FK,UK
        boolean checkin_reminders
        boolean mission_reminders
        tinyint reminder_hour
    }
```

`referral_events`, `referral_candidates`, `notification_preferences` dan audit merupakan child/internal record, tidak memiliki route resource ID sendiri. Preferences diakses sebagai singleton di bawah UUID enrollment. Point ledger tidak memiliki endpoint edit/delete. Redemption refund menambah row baru, UNIQUE reversal mencegah pengembalian debit yang sama dua kali. `referral_bonus` ditautkan ke invite melalui idempotency key dan audit internal, bukan FK baru pada ledger.

Schema tetap memungkinkan claim mempunyai beberapa voucher untuk kompatibilitas data lama, walaupun issuance baru menghasilkan satu voucher. Preference default false. Event uniqueness notifikasi berlaku pada event baru; event legacy dengan key null tidak dihapus. Seluruh FK memakai RESTRICT agar histori tidak terhapus lewat cascade.

Keputusan in-app saja memakai migration `2026_12_01_000015_use_in_app_notifications_only.php`: preferences menyimpan opt-in dan jam, tanpa kolom channel/consent eksternal. `notifications.channel` tetap ada untuk memfilter inbox `in_app` dan mempertahankan history lama. `outbound_messages` merupakan arsip inert untuk endpoint metadata existing, tanpa payload atau proses pengiriman; bukan bagian alur notifikasi aktif.

Migration: `2026_11_30_000008_extend_reward_catalog.php` sampai `2026_11_30_000012_extend_in_app_notifications.php`. Lihat [policy migrasi dan rollback](PROVISIONAL_POLICIES.md) sebelum menerapkan di luar test disposable.
