# Hasil pengujian Phase 2 HAI+

30 November 2026. Implementasi D15–D19 untuk Member KOL dan Admin Operational, seluruh flag default mati. Tidak ada aktivasi data riil. PHP 8.3.33, Laravel/PHPUnit existing project, SQLite memory dan MySQL 8.4.3 InnoDB disposable.

## Hasil aktual

| Perintah yang dijalankan | Hasil | Tes / assertion |
|---|---|---|
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' artisan test --filter=TestingDatabaseIsolationTest` | PASS sebelum mutasi; diulang oleh harness | 1 / 30 |
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' artisan test tests/Feature/Api/HaiRewardCatalogTest.php` | PASS D15 awal | 3 / 38, assertion diperluas pada regresi akhir |
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' artisan test tests/Feature/Api/HaiRewardRedemptionTest.php` | PASS D16 awal | 6 / 65, lalu bertambah menjadi 8 skenario |
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' artisan test tests/Feature/Api/HaiVoucherTest.php` | PASS D17 awal | 3 / 45, lalu bertambah menjadi 4 skenario |
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' artisan test tests/Feature/Api/HaiReferralTest.php` | PASS setelah fixture diperbaiki | 4 / 43, lalu bertambah menjadi 5 skenario |
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' artisan test tests/Feature/Api/HaiNotificationTest.php` | PASS setelah perbaikan review | 7 / 59, lalu bertambah menjadi 9 skenario |
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' artisan test --filter='HaiReward\|HaiVoucher\|HaiReferral\|HaiNotification\|HaiPhaseTwo'` | PASS pada checkpoint terarah, sebelum tes penolakan seed tambahan | 35 / 448 |
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' artisan test --filter=HaiPhaseTwoMigrationTest` | PASS backfill, default, NULL dan UNIQUE lima resource | 1 / 52 |
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' artisan test tests/Feature/Api` | PASS checkpoint API | 105 / 1617; assertion read-detail berikutnya tercakup run penuh akhir |
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' artisan test` | **PASS akhir, 0 failed, 0 skipped** | **119 / 1772** |
| `./scripts/phase2-mysql.ps1` | **PASS akhir, 0 failed, 0 skipped** | **40 / 391**, termasuk 12 safety, 4 smoke/schema, 24 concurrency cases |
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' vendor/bin/pint --test tests/MySql tests/Feature/HaiPhaseTwoMigrationTest.php` | PASS | Formatter existing; file aplikasi, migration, route dan tes Phase 2 juga diformat dengan Pint |
| `& 'C:/laragon/bin/php/php-8.3.33-Win32-vs16-x64/php.exe' artisan route:list --path=api --json` | PASS | 75 route API, 29 memakai middleware Phase 2 |
| `& 'C:/Users/genji/.local/bin/graphify.exe' update . --no-cluster` | PASS, local AST tanpa LLM | 891 nodes, 1969 raw edges |
| `& 'C:/Users/genji/.local/bin/graphify.exe' cluster-only . --no-label` | PASS | 78 communities, 1897 graph edges setelah pemrosesan multiedge |

Perintah filter memakai operator regex `|` tanpa escape ketika dieksekusi di PowerShell; backslash pada tabel hanya menghindari pemisah kolom Markdown. Jumlah tes antarbaris adalah run terpisah, tidak dijumlahkan sebagai tes unik. Run penuh memuat 83 skenario baseline Phase 1 dan 36 skenario baru (35 HTTP/API dan 1 migration). MySQL menjalankan suite terpisah, bukan salinan seluruh HTTP suite SQLite.

Run akhir MySQL memakai datadir `storage/app/testing/mysql-phase2/e47ea7d085f84f0987f8a29dc3be69b6/data`, port loopback 50930, schema disposable yang sesuai sentinel. Seluruh 16 migration selesai. Process dihentikan oleh finally harness, data dipertahankan untuk inspeksi. Tidak ada migrate/fresh/seed terhadap database development, staging atau production. `.env`, `phpunit.xml` dan guard `tests/TestCase.php` tidak diubah.

Graphify query/explain digunakan sebelum source inspection. Refresh akhir menghasilkan `graphify-out/graph.json`, `GRAPH_REPORT.md`, dan `graph.html`. Pemrosesan menggunakan local AST dan clustering tanpa semantic extraction atau layanan LLM, dengan biaya token LLM 0. Peringatan extractor untuk file konfigurasi/worker tanpa simbol tetap dicatat; graph tidak membuktikan dynamic relationship Laravel atau perilaku runtime. Runtime storage, datadir/sentinel, environment, credential, dependency dan aset tetap dikecualikan.

## Endpoint dan cakupan

Inventaris lengkap method/path dan payload ada di [API contract](API_CONTRACT.md). Ke-29 endpoint baru tersedia dan masuk tes role/auth. HTTP feature tests mencakup alur sukses serta field allowlist pada tiap domain. Cakupan baru:

| Domain / test file | Kasus akhir | Bukti utama |
|---|---:|---|
| `tests/Feature/Api/HaiRewardCatalogTest.php` | 3 | Gate PIC/domain, Guest/Member/role staf lama ditolak, CRUD/arsip/audit, scope program/owner, UUID, tipe boolean/tanggal, stock reserved, validasi dan rollback audit. |
| `tests/Feature/Api/HaiRewardRedemptionTest.php` | 8 | Debit/reservasi/snapshot, retry/key conflict, saldo/stok/masa berlaku/kuota, cancel/reject/refund-linked sekali, gift fulfillment, audit rollback, expiry policy snapshot, late-cancel ditolak, suspended approval ditolak, auto-approval dan uppercase key ditolak. |
| `tests/Feature/Api/HaiVoucherTest.php` | 4 | Issuance sekali, UUID+code/Admin, Available/Used/Expired, pemakaian ulang/key conflict, ownership, reversal issued dan larangan used reversal, atomic audit rollback, multi-voucher fulfillment. |
| `tests/Feature/Api/HaiReferralTest.php` | 5 | Code unik/idempoten, notice, self/cross-referrer dedup, contact/role/active/Joined checks, bonus hanya Approved+Joined, cap nol, retry sekali, rollback, APP_KEY rotation, waktu joined asli dan eksklusi bonus pada endpoint leaderboard nyata. |
| `tests/Feature/Api/HaiNotificationTest.php` | 9 | Deduplikasi, read/unread/filter/owner, opt-in, local day/check-in/deadline reminder, scheduler idempoten, refund expiry, flag off, notification failure rollback, event review misi Phase 1, legacy nested/scalar redaction, sender recheck, corrupt-claim batch continuation dan multi-voucher expiry. |
| `tests/Feature/Api/HaiPhaseTwoSecurityTest.php` | 6 | Matriks 29 route untuk Guest/role salah/role staf lama, rate limit/Retry-After, malformed/internal/uppercase/non-v4 IDs, safe dummy seed dan penolakan persisted DB, payload private ditolak, CSRF browser. |
| `tests/Feature/HaiPhaseTwoMigrationTest.php` | 1 | Legacy rows/PK/FK/saldo dipertahankan; backfill, future UUID v4 generator, NOT NULL dan UNIQUE pada rewards/claims/vouchers/referrals/notifications. |

Security tests menggunakan Laravel HTTP client, bukan curl/Postman. Tidak ada endpoint yang belum diimplementasikan dalam inventaris Phase 2 ini. Kanal email/WA/push, registrasi publik, administrasi sistem tambahan, frontend dan integrasi fulfillment berada di luar scope laporan historis ini. Implementasi terbaru mengikuti dua role dan kontrak di `docs/backend/`.

## Konkurensi MySQL nyata

Harness memulai binary MySQL lokal dengan `--no-defaults`, datadir baru di workspace, bind loopback, port ephemeral, password/test user acak dan schema khusus. Sebelum write, guard membandingkan sentinel, realpath, server UUID, `@@datadir`, `@@port`, versi, bind address dan schema. Semua nama koneksi SQL dipetakan hanya ke instance tersebut sebelum provider boot; Redis dimatikan dan external HTTP/mail/queue/storage diarahkan ke test/fake.

Dua subprocess PHP boot aplikasi yang sama pada koneksi InnoDB berbeda. Parent menahan row lock, membuka barrier setelah kedua worker siap, memverifikasi dua waiter melalui `performance_schema.data_lock_waits`, lalu melepas lock. Ini contention aktual, bukan retry sekuensial atau sleep-only simulation.

- Last stock, double spend satu wallet, duplicate same key, same key/different rewards, approval vs cancellation, claim/issuance rollback, deaktivasi account saat claim menunggu, activation vs claim untuk enrollment approved dan active.
- Different/same verification key pada voucher, audit failure dan fulfilled-notification failure, satu status/audit tanpa double-use.
- Approval ganda, Joined ganda, approval vs Joined, notification failure rollback bonus/event, dua pengundang mengajukan kandidat sama, dua Joined berbeda berebut cap bonus.
- Event notification sama, reminder check-in ganda, opt-out dan check-in yang commit saat sender menunggu lock.

Race activation memanggil controller dengan Laravel Request terisolasi, sementara RBAC/CSRF/HTTP status endpoint diuji melalui HTTP suite. Operasi service mengembalikan record internal untuk assertion harness; respons REST tetap memakai serializer allowlist.

## Temuan yang diperbaiki

1. Fixture referral awal tidak mengisi `joined_at` karena field tersebut bukan mass-assignable. Tiga dari empat tes awal gagal 409. Fixture diperbaiki dengan explicit test DB update; validasi bisnis tidak dilemahkan.
2. Dedicated stable referral HMAC key menggantikan ketergantungan APP_KEY; waktu Joined menyalin enrollment, registry attribution diperiksa.
3. Account/role diperiksa ulang dengan current locking read sesudah menunggu membership. Aktivasi Phase 1 kini mengikuti membership → user dan retry transaction, menghindari lock-order inversion yang diperkenalkan integrasi baru. Tes paralel MySQL lulus.
4. Key lowercase menghilangkan perbedaan case-sensitive SQLite dan collation MySQL. Katalog memakai serializer boolean/UTC dan full before-state audit; backfill UUID menggunakan compare-and-set.
5. Multi-voucher legacy tidak lagi fulfilled pada penggunaan pertama. Expiry menunggu semua unused vouchers; sebagian used tidak bisa direfund.
6. Notification legacy scalar/nested/private values disaring; sender memeriksa ulang preferensi dan check-in. Claim rekonsiliasi yang gagal tidak menghentikan batch lain, tetapi command tetap failure.

Tidak ada temuan must-fix yang diketahui masih terbuka pada perubahan ini. Ini bukan persetujuan rilis data nyata.

## File berubah

Implementasi:

```text
app/Http/Controllers/Api/RewardController.php
app/Http/Controllers/Api/RewardClaimController.php
app/Http/Controllers/Api/VoucherController.php
app/Http/Controllers/Api/ReferralController.php
app/Http/Controllers/Api/InAppNotificationController.php
app/Http/Controllers/Api/MissionSubmissionController.php
app/Http/Controllers/Api/ProgramMemberController.php
app/Http/Middleware/RequirePhaseTwo.php
app/Support/PublicId.php
app/Support/RewardRedemption.php
app/Support/VoucherLifecycle.php
app/Support/ReferralWorkflow.php
app/Support/InAppNotification.php
app/Providers/AppServiceProvider.php
app/Console/Commands/PhaseTwoTick.php
config/hai_phase2.php
routes/api.php
routes/console.php
database/migrations/2026_11_30_000008_extend_reward_catalog.php
database/migrations/2026_11_30_000009_extend_reward_redemptions.php
database/migrations/2026_11_30_000010_extend_voucher_lifecycle.php
database/migrations/2026_11_30_000011_extend_referral_workflow.php
database/migrations/2026_11_30_000012_extend_in_app_notifications.php
database/seeders/PhaseTwoDemoSeeder.php
.env.example
```

Tests: tujuh file `tests/Feature/Api/HaiPhaseTwoTestCase.php`, `HaiRewardCatalogTest.php`, `HaiRewardRedemptionTest.php`, `HaiVoucherTest.php`, `HaiReferralTest.php`, `HaiNotificationTest.php`, `HaiPhaseTwoSecurityTest.php`; `tests/Feature/HaiPhaseTwoMigrationTest.php`; existing `tests/Feature/HaiSchemaTest.php` ditambah FK reversal; `tests/Feature/HaiPublicIdMigrationTest.php` membatasi fixture awal sampai migrasi sebelum UUID Phase 1.

Harness: `scripts/phase2-mysql.ps1`, `phpunit.mysql.xml`, serta `tests/MySql/{Application,Isolation,IsolationSafetyTest,MySqlSmokeTest,MySqlTestCase,PhaseTwoTestCase,RewardRedemptionConcurrencyTest,VoucherLifecycleConcurrencyTest,ReferralConcurrencyTest,NotificationConcurrencyTest,ReminderConcurrencyTest,bootstrap,console,worker}.php`.

Dokumentasi: `README.md`, `AGENTS.md` (path Antislop dipindah ke installed 4.0.1 setelah manifest/origin resmi diverifikasi), empat dokumen `docs/phase2/`, dan addendum audit Phase 1. Graphify output lokal diperbarui; extractor PRD dan artifacts MySQL berada di storage testing yang dikecualikan dari index. Tidak menginisialisasi Git, commit, push atau deploy.

## Batas dan blocker rilis

- D15–D19, daftar hadiah/penanggung jawab fulfillment, quota/expiry/refund, candidate notice/retensi, bonus/cap, kanal/jadwal dan SOP verifikasi belum disetujui PIC. Lihat [provisional policies](PROVISIONAL_POLICIES.md).
- Tidak mengaktifkan scheduler OS, feature flag atau real-data seed. Dedicated referral secret belum dikonfigurasi untuk pemakaian riil. Legacy claims/referrals tanpa snapshot memerlukan rekonsiliasi, bukan auto-approval/backpay.
- Belum menguji staging HTTPS/proxy/browser, backup/restore produksi, beban volume besar, downtime DDL representatif, provider eksternal dan race khusus reminder misi. Seluruh Phase 1 HTTP regression dijalankan pada SQLite; suite Phase 1 penuh tidak dijalankan ulang pada MySQL dalam sesi ini. Baseline audit lama tetap merupakan bukti historis, bukan hasil run baru.
- Konkurensi Phase 1 lain seperti approval misi/check-in tidak ditambahkan sebagai race baru; yang baru diuji adalah integrasi activation vs claim serta check-in commit vs reminder. Deployment memerlukan pengujian lingkungan target dan PIC approval.
