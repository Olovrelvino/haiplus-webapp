# REST API Phase 2 HAI+

Perubahan 1 Desember 2026 mengikuti [kontrak backend terbaru](../backend/API_CONTRACT.md), termasuk aturan poin melalui API, pending-expiry refund, bukti fulfillment, referral resubmission, dan kanal notifikasi. Ketentuan terbaru mengungguli uraian versi awal di bawah.

Status: implementasi provisional untuk review PIC, 30 November 2026. Sumber kebutuhan: PRD v1.1 §4.2, §7.7–7.8, §9.5–9.6, §10.3, §11.3, D15–D19. Dokumen ini melengkapi kontrak Phase 1 di `README.md`.

## Ketentuan bersama

Seluruh endpoint memakai sesi `web`, CSRF bawaan Laravel, dan limiter `hai-api` 120 request/menit/akun. Mutasi Phase 2 juga memakai `hai-phase2-writes` 20 request/menit/akun. Role diperiksa sebelum flag: Member KOL hanya route Member, Admin Operational aktif hanya route Admin. Role lain tidak didukung.

Semua resource memakai UUID v4 lowercase. Path malformed/internal ID menghasilkan 404; identifier payload invalid menghasilkan 422. Data anggota di-scope melalui enrollment milik caller, consent `program_terms` versi aktif, serta ancestry resource. Request tambahan tidak ditulis di luar allowlist. Respons tidak memuat PK/FK numerik, hash kontak, idempotency key, policy snapshot internal, private file key, atau data tracker.

`HAI_PHASE2_PIC_APPROVED=true` dan flag domain terkait harus aktif bersamaan. Default seluruh flag false. Flag tidak dapat diubah melalui API Admin Operational. Persetujuan PIC tetap merupakan proses organisasi di luar API.

Response detail/mutasi berbentuk `{"data": {...}}`. List memakai `simplePaginate(25)` Laravel, dengan `data`, URL halaman, dan metadata pagination; gunakan `page`. Katalog menserialisasi `is_active` sebagai boolean dan tanggal sebagai ISO 8601 UTC. Timestamp domain lain mengikuti format SQL UTC Phase 1 (`YYYY-MM-DD HH:MM:SS`), nullable jika belum terjadi. Tanggal program/reminder berupa tanggal lokal program.

Error: 401 tanpa sesi, 403 role/consent/akun ditolak, 404 resource tidak tersedia dalam scope, 409 konflik bisnis/transisi/idempotency, 422 validation fields, 429 dengan `Retry-After`, 503 flag/policy belum tersedia, 500 generik dengan redaksi error. Respons Phase 2 memakai `Cache-Control: no-store`.

Key idempotency Phase 2 wajib 1–128 karakter ASCII lowercase `[a-z0-9_-]`. Uppercase ditolak agar perilaku SQLite dan collation MySQL sama. Claim/referral key terikat enrollment; retry identik mengembalikan resource yang sama, 200. Claim baru/referral baru mengembalikan 201. Key sama dengan reward/kandidat berbeda menghasilkan 409. Transisi terminal yang sama bersifat idempoten; voucher verification juga mengharuskan key dan reason yang sama.

## D15: katalog

| Method | Path | Akses dan hasil |
|---|---|---|
| GET | `/api/member/programs/{membership}/rewards` | Member, katalog program sendiri, enrollment active dalam periode dan minimum day, item aktif/belum diarsipkan/dalam masa penawaran. Saldo, stok, kuota tetap diperiksa ulang saat claim. |
| GET / POST | `/api/admin/rewards` | Admin, list atau create 201. |
| GET / PUT / DELETE | `/api/admin/rewards/{reward}` | Admin, detail, penggantian field editable, atau arsip 204. DELETE membutuhkan reason dan mempertahankan seluruh histori. |

Payload POST/PUT: `program_id` UUID, `name` string ≤255, `reward_type` voucher/discount/gift, `point_cost` integer 1–2147483647, `stock` integer 0–2147483647, `starts_at`, `expires_at > starts_at`, `is_active` boolean, `per_member_quota` 1–1000, `minimum_program_day` 1–durasi program, `fulfillment: manual`, `voucher_valid_days` 1–365, `terms` ≤5000, `reason` ≤1000. Date input wajib dalam rentang TIMESTAMP MySQL sampai 2038-01-19T03:14:07Z. Waktu tanpa zona dianggap UTC; gunakan ISO dengan zona eksplisit.

Field response: `id`, `program_id` UUID, `name`, `reward_type`, `point_cost`, `stock`, `stock_reserved`, `starts_at`, `expires_at`, `is_active`, `per_member_quota`, `minimum_program_day`, `fulfillment`, `voucher_valid_days`, `terms`. Program/type tidak boleh diganti setelah ada claim. Stock tidak boleh lebih kecil dari reservasi. Audit menyimpan before/after seluruh field editable.

## D16: redemption

| Method | Path | Payload / hasil |
|---|---|---|
| GET / POST | `/api/member/programs/{membership}/reward-claims` | List sendiri / create dengan `reward_id`, `idempotency_key`. |
| GET | `/api/member/programs/{membership}/reward-claims/{claim}` | Histori/detail sendiri. |
| POST | `/api/member/programs/{membership}/reward-claims/{claim}/cancellation` | `reason`; hanya pending yang belum expired. Refund satu kali. |
| GET | `/api/admin/reward-claims` | Antrean/histori seluruh KOL sesuai scope Admin Phase 1. |
| GET | `/api/admin/reward-claims/{claim}` | Detail. |
| POST | `/api/admin/reward-claims/{claim}/transitions` | `action`: approve/reject/cancel/reverse/fulfill/expire; `reason` wajib. |

Field response: `id`, `reward_id`, `program_member_id` (semua UUID), `points_spent`, `status`, `claimed_at`, `expires_at`, `verified_at`. Claim menyimpan snapshot biaya, nama/terms, jenis, masa voucher, approval dan refund expiry. Edit katalog tidak mengubah debit/snapshot claim lama.

Claim memerlukan akun/enrollment active, tanggal dalam program, program reward cocok, minimum day, masa penawaran, stok tersedia, kuota dan saldo cukup. Lock membership dan account diikuti reward; saldo dibaca dengan current locking read. Claim, debit append-only, reservasi, audit dan auto-approval bila dikonfigurasi berada dalam satu transaksi MySQL dengan retry deadlock maksimal tiga percobaan.

`stock` adalah unit belum dikonsumsi; `stock_reserved` adalah subset yang ditahan claim pending. Approval mengurangi keduanya satu unit. Voucher/discount menghasilkan satu kode; gift menjadi issued untuk fulfillment manual. Cancel/reject pending melepas reservasi dan mengembalikan tepat `points_spent` melalui ledger baru dengan `reversal_of_id` unique menunjuk debit asli. Reversal issued default ditolak; bila diaktifkan, hanya issued yang belum dipakai/fulfilled, mengembalikan stok dan poin sekali. Semua refund/debit dikecualikan dari ranking.

```mermaid
stateDiagram-v2
    [*] --> pending_verification
    pending_verification --> issued: approve
    pending_verification --> cancelled: cancel sebelum expiry
    pending_verification --> rejected: reject sebelum expiry
    pending_verification --> reversed: admin reverse sebelum expiry
    pending_verification --> expired: scheduler atau admin expire
    issued --> fulfilled: gift diserahkan atau voucher digunakan
    issued --> reversed: policy aktif dan belum digunakan
    issued --> expired: seluruh voucher unused expired
```

Pending setelah batas expiry hanya dapat diproses melalui expire, sehingga late cancellation tidak melewati policy refund. Refund expired mengikuti snapshot, default false. Expiry pending melepas reservasi; expiry voucher issued tidak mengembalikan stok. Claim expired tetap memakai kuota lifetime walaupun poin direfund, sampai PIC menetapkan aturan lain. Gift issued tidak di-expire otomatis karena penyerahan fisik perlu rekonsiliasi operasional.

## D17: voucher

| Method | Path | Akses / payload |
|---|---|---|
| GET | `/api/member/programs/{membership}/vouchers` | Wallet voucher sendiri. |
| GET | `/api/member/programs/{membership}/vouchers/{voucher}` | Detail sendiri. |
| GET | `/api/admin/vouchers` | List Admin. |
| GET | `/api/admin/vouchers/{voucher}` | Detail Admin. |
| POST | `/api/admin/vouchers/{voucher}/verification` | `code` tepat 32 karakter HEX uppercase, `idempotency_key`, `reason`. |

Field response: `id`, `reward_claim_id`, `program_member_id` UUID, `code`, `status` available/used/expired, `issued_at`, `used_at`, `expires_at`. Code dihasilkan CSPRNG 128-bit dan UNIQUE. Kepemilikan code tidak memberi akses endpoint. Verifikasi harus oleh Admin aktif, cocok UUID+code, owner account aktif, enrollment active/completed, claim issued, voucher available dan belum expired. Penulisan status/audit atomik; pemakaian ulang dengan key lain menghasilkan 409. Status read menghitung expiry langsung meskipun scheduler terlambat. Claim legacy multi-voucher dapat memakai setiap voucher; fulfillment terjadi setelah tidak ada voucher available yang masih berlaku. Claim dengan sebagian voucher used tidak dapat direfund.

## D18: referral

| Method | Path | Payload / hasil |
|---|---|---|
| POST | `/api/member/programs/{membership}/referral-code` | Membuat/mengambil code unik sendiri, response `data.code`, 200. |
| GET / POST | `/api/member/programs/{membership}/referrals` | List / ajukan kandidat. |
| GET | `/api/member/programs/{membership}/referrals/{referral}` | Detail sendiri. |
| GET | `/api/admin/referrals` | List Admin. |
| GET | `/api/admin/referrals/{referral}` | Detail Admin. |
| POST | `/api/admin/referrals/{referral}/review` | `decision`: under_review/approved/rejected/joined; `reason`; `candidate_program_member_id` UUID wajib untuk joined. |

Payload submit: `candidate_email` RFC ASCII ≤255, `referral_code` sendiri, `data_notice_acknowledged: true`, `idempotency_key`. Email dinormalisasi trim/lowercase lalu disimpan sebagai HMAC SHA-256 dengan dedicated `HAI_PHASE2_REFERRAL_HASH_KEY`, minimal 32 karakter. Key ini harus stabil selama umur attribution dan terpisah dari APP_KEY; rotasi APP_KEY tidak mengubah attribution. Email mentah dan hash tidak dikembalikan. Tidak ada registrasi publik, pengiriman invite, ataupun aktivasi akun otomatis.

Response: `id`, `referrer_program_member_id` UUID, `status`, `bonus_points`, `candidate_joined_at`, `created_at`, `updated_at`. Submitted → UnderReview opsional → Approved/Rejected; Approved → Joined/Rejected. Joined dan Rejected terminal. Approval tidak memberi bonus.

Joined harus menunjuk enrollment KOL lain di program sama dengan account/enrollment active, joined_at terisi, tidak di masa depan atau sebelum invite, dalam periode, dan hash email cocok. `candidate_joined_at` menyalin waktu bergabung enrollment; event review menyimpan waktu proses terpisah. Kandidat hanya diatribusikan satu kali per program, termasuk lintas pengundang. Existing enrollment ditolak saat submit; self-referral dan bonus ganda ditolak. Program row lock, ordered membership/account locks, registry unique dan ledger unique menjaga race.

Bonus disnapshot saat submit; default 0. Cap poin referral lifetime per enrollment dievaluasi saat Joined; default 0. Jika bonus tidak muat cap tersisa, kandidat tetap Joined dengan `bonus_points: 0`, tanpa payout tertunda. Bonus >0 dicatat satu kali sebagai `referral_bonus`, `ranking_eligible=false`; query leaderboard Phase 1 juga memakai allowlist event yang mengecualikannya. Batas undangan default 1 lifetime, termasuk referral rejected. Kontak/notice, cakupan cap, dan dedup lintas program masih menunggu PIC.

## D19: in-app notification

| Method | Path | Payload / hasil |
|---|---|---|
| GET | `/api/member/programs/{membership}/notifications` | `read=all/read/unread`, `page`; response `notifications` paginator dan `unread_count`. |
| PATCH | `/api/member/programs/{membership}/notifications/{notification}` | `read` boolean, response `data.id/read_at`. True berulang mempertahankan waktu baca pertama; false membuat unread. |
| GET / PATCH | `/api/member/programs/{membership}/notification-preferences` | `checkin_reminders` dan `mission_reminders` boolean, keduanya wajib pada PATCH. Default false. Opsional `reminder_hour` 0..23 dan `channel: in_app`; channel lain 422. Respons `channel_consented: false` dipertahankan untuk kompatibilitas; input boolean field itu diabaikan. |

Notification: `id` UUID, `event_type`, `payload` dengan allowlist UUID/status/tanggal/tenggat, `read_at`, `sent_at`. Legacy payload non-object, nested/private values dan internal numeric references disaring. Hanya in_app delivered yang waktunya sudah tiba tersedia bagi owner.

Status misi approved/revision (termasuk alur Phase 1), claim issued/rejected/cancelled/reversed/fulfilled/expired, dan referral approved/rejected/joined menghasilkan event dalam transaksi bisnis yang sama. Event key unik per membership mencegah pengiriman berulang. Kegagalan insert notification saat domain notification diaktifkan membatalkan transaksi bisnis sehingga retry aman.

`php artisan hai:phase2-tick` terdaftar setiap 15 menit dengan `withoutOverlapping(10)`. Command hanya aktif setelah global approval; expiry memakai flag redemption. Reminder juga perlu flag notification, `reminders_enabled`, consent terms, account/enrollment active dalam periode, dan preferensi opt-in. Default reminder check-in pukul 18 lokal program, satu event/hari jika belum check-in; mission reminder dalam 24 jam sebelum due_at untuk to_do/revision, satu event per assignment+deadline. Sender memeriksa ulang preferensi/check-in/status di bawah lock membership sebelum insert. Expiry menunggu semua voucher unused expired. Kesalahan rekonsiliasi satu claim dicatat secara tersanitasi, batch lain diteruskan, command mengembalikan failure.

Keputusan pengguna 1 Desember 2026 menetapkan `in_app` sebagai satu-satunya channel. Tidak ada email/SMS/WhatsApp/push, provider integration, consent channel eksternal atau inbox staff. Kontrak frontend dan arsip metadata delivery lama dipertahankan; lihat [kontrak backend terkini](../backend/API_CONTRACT.md). Scheduler sistem operasi/cron tetap perlu diaktifkan oleh Infrastructure.

Lihat [provisional policies dan sumber resmi](PROVISIONAL_POLICIES.md), [ERD](ERD.md), dan [hasil pengujian](TEST_REPORT.md).
