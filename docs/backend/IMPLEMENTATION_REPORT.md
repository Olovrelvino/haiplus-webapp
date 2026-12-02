# Implementasi authentication HAI+ tanpa OTP

Laporan historis sebelum keputusan notifikasi in-app saja. Bagian provider/outbox di bawah telah digantikan oleh [laporan in-app](IN_APP_ONLY_REPORT.md) dan [kontrak terkini](API_CONTRACT.md); hasil pengujian di sini tetap bukti sesi sebelumnya.

1 Desember 2026. Scope perubahan: backend/API/database dan automated tests/dokumentasi. Instruksi pengguna terbaru menyelesaikan keputusan D02 PRD: registrasi tertutup, invitation manual dan login email/password. PRD dibaca melalui ekstraksi lokal ulang dari `design/reference/PRD_HAIapp.pdf`, terutama 7.8–7.10, onboarding 8.1, acceptance criteria dan D02. Source dan kontrak backend/Phase 2 diperiksa setelah orientasi Graphify. Mockup tidak dijadikan aturan bisnis.

## Hasil dan perubahan flow

Ops membuat akun member inactive, enrollment invited, approval, lalu invitation. Respons Ops berisi link sekali untuk dikirim manual. Token random_bytes 256-bit disimpan sebagai hash SHA-256, expiry 24 jam. Reissue mencabut seluruh invitation lama akun, termasuk grant yang sudah dibuka. DELETE invitation mencabut akses tanpa mengubah akun atau ledger.

KOL menukar token melalui POST `/api/activation/session`. Sesi khusus maksimal 15 menit tidak memberi akses Member dan tidak melampaui expiry invitation. Token belum dikonsumsi pada pertukaran, sehingga form dapat diselesaikan ulang setelah validation failure. Setiap akses grant memeriksa kembali token, akun, role, auth_version, HP intake dan enrollment approved. Completion melakukan pemeriksaan ulang setelah row lock member, user, invitation dan agreement.

Profil, password hash, consent berversi, acceptance seluruh agreement pending, status akun/enrollment, bonus sekali per akun, auth_version, penghapusan sesi lama, konsumsi token dan audit masuk transaksi yang sama. Kegagalan audit terakhir dibuktikan membatalkan seluruh perubahan. Login tetap email/password untuk akun active dan eligible. Password baru minimal 12 karakter, mixed case/angka; maksimal 72 karakter dan byte agar aman untuk Bcrypt. Default Bcrypt dipertahankan, tanpa paket hash baru. Nomor HP tidak ditandai verified oleh aktivasi.

RBAC tetap hanya member dan operational_admin. UUID v4, ownership, file privat/signed-link, CSRF, cookie defaults, session rotation/revocation, named rate limits, audit, response/CSV allowlist dan database constraints dipertahankan. Tidak ada perubahan nilai poin, ranking, check-in, tracker, misi, reward/redemption/voucher/referral atau notification Phase 1 & 2 di sesi ini.

## Endpoint

Total **105** method/template API, HEAD tidak dihitung terpisah; baseline sesi 107. Dua endpoint ditambah, empat dihapus.

| Perubahan | Endpoint | Kontrak |
|---|---|---|
| Added | POST `/api/activation/session` | Token hex 64 lowercase; sesi grant, 200 atau 403 generik |
| Added | DELETE `/api/admin/program-members/{programMember}/invitations` | Ops, reason, 204 revoke outstanding invitations akun |
| Modified | POST `/api/admin/program-members/{programMember}/invitations` | 202 pending_delivery menjadi 201 pending_manual_delivery; link sekali, expiry 24 jam; tidak memakai outbox |
| Modified | POST `/api/activation/completion` | Tanpa OTP; token dikonsumsi hanya pada commit berhasil, tidak memverifikasi HP |
| Modified | GET activation policies/agreements/download | Grant selalu memeriksa invitation yang belum revoked/consumed/expired dan ownership |
| Modified | POST `/api/login` | Flow email/password existing; grant activation dibuang dan CSRF dirotasi setelah login |
| Modified | PATCH `/api/admin/member-accounts/{account}` | Koreksi HP intake mencabut invitation/grant lewat shared helper |
| Removed | POST `/api/activation/otp`, `/api/activation/verification` | 404, tanpa kode verifikasi atau service OTP |
| Disabled/removed | POST `/api/account-recovery`, `/api/member/phone-change` | 404, tanpa perubahan credential/HP atau pesan; menunggu kebijakan pengganti |

Endpoint aktivasi enrollment administratif lama tetap memakai auth, role Ops, alasan, akun active dan enrollment approved. Ia tidak mengaktifkan akun inactive, tidak mengisi onboarded_at, dan tidak memberi bonus onboarding. Resume hanya untuk enrollment yang sudah joined. Tidak ada register/reset-password publik atau reset credential administratif baru.

Kontrak lengkap dan payload: [API_CONTRACT.md](API_CONTRACT.md). Seluruh route dan status aktual kedua database: [endpoint coverage](../audit/API_ENDPOINT_COVERAGE.md).

## Migration dan kompatibilitas

Forward migration `2026_12_01_000014_close_registration_without_otp.php` menambah revoked_at dan auth_version invitation. Semua invitation legacy outstanding dicabut. Hash OTP dibersihkan; payload outbox auth legacy dihapus dan pesan tertunda dibatalkan. Tidak ada penghapusan akun, enrollment, ledger, audit atau baris history. Tabel otp_challenges tetap arsip inert, tanpa reader/writer runtime; penghapusan schema historis memerlukan pekerjaan retensi terpisah.

Migration diuji pada SQLite memory dan instalasi MySQL disposable. Fixture upgrade SQLite membuktikan history dipertahankan, notification pending tidak dibatalkan, dan secret auth lama dihapus. Belum ada rehearsal upgrade data target. ALTER invitation membutuhkan metadata lock MySQL; UPDATE cleanup mengambil row lock, dan DDL MySQL tidak sepenuhnya transaksional. Hentikan traffic auth lama saat penerapan migration, lalu gunakan kode baru. Down sengaja menolak memulihkan token/OTP yang dicabut. Migration tidak dijalankan pada database aktif.

Breaking API: klien OTP/recovery/phone-change harus berhenti memakai route lama, undangan lama perlu diterbitkan ulang, dan respons create invitation kini mengandung bearer link yang hanya boleh diterima Ops berwenang. Link memakai APP_URL terpercaya dan fragment agar secret tidak masuk path/query. FE activation dan proses pengiriman manual belum dibangun dalam scope backend.

## Dependency dan kode OTP yang dihentikan

- Hapus requestOtp/verify dan credential/phone/recovery/phoneChange handling dari service/controller activation.
- Hapus route OTP, verification, recovery dan phone-change, limiter hai-otp/hai-verification, config activation_channel.
- Hapus cabang auth delivery serta retry OTP 30 detik dari MessageOutbox. Outbox hanya menerima notification; stale auth messages dibatalkan sebelum provider dipanggil. Notification terenkripsi, consent, idempotency dan retry 5 menit tetap ada.
- Hapus cleanup scheduler OTP runtime. Maintenance notification/privacy/retensi dan phase2-tick tetap ada; tidak ada scheduler OTP mandiri pada baseline.
- Ganti test happy-path OTP/recovery/phone-change dengan closed registration, retired-route denial dan token security. Race OTP diganti race completion/reissue/revocation.
- Tidak ada dependency Composer khusus OTP pada baseline; composer.json/lock tidak diubah. Tidak ada package baru, provider/account/plugin MySQL aktif atau credential aktif yang diubah.

## Pengujian aktual

| Run final | PASS | FAIL | SKIP | Assertions | Durasi logger | Endpoint HTTP |
|---|---:|---:|---:|---:|---:|---:|
| SQLite memory, `php artisan test` | 181 | 0 | 0 | 2687 | 29.319 s | 105/105 |
| MySQL 8.4.3 disposable, `./scripts/api-test.ps1 -Scope MySqlApi` | 160 | 0 | 0 | 2471 | 65.564 s | 105/105 |
| MySQL constraints/service/concurrency, `./scripts/api-test.ps1 -Scope MySql` | 51 | 0 | 0 | 525 | 49.402 s | 0/105 |

Jumlah final tiga suite: 392 eksekusi test, 5683 assertions. Test yang sama berjalan di database berbeda; angka ini bukan jumlah scenario unik. Preflight dan targeted rerun tidak dijumlahkan dua kali.

Log final, relatif terhadap `storage/logs/api-testing/`:

- `20261201-100346-15896-35aed564.jsonl`: SQLite memory, `php artisan test`.
- `20261201-100507-18656-a911dddf.jsonl`: MySQL 8.4.3 disposable, `./scripts/api-test.ps1 -Scope MySqlApi`.
- `20261201-100523-15188-0b7ef42e.jsonl`: MySQL constraints/service/concurrency, `./scripts/api-test.ps1 -Scope MySql`.

Sebelum suite mutasi, `php artisan test --filter=TestingDatabaseIsolationTest` benar-benar dijalankan: 1 PASS, 30 assertions. Runner juga memverifikasi setiap SQL connection, SQLite :memory: dan PRAGMA database_list; MySQL harness menjalankan 12 safety tests/13 assertions sebelum instance dibuat. Datadir workspace disposable, sentinel, port ephemeral loopback, server UUID, schema dan versi 8.4.3 diverifikasi sebelum write. Cache/Redis/network/notifications/mail/queue dipisahkan atau difake. Test SQLite default tidak dialihkan ke MySQL; phpunit.mysql-api.xml memakai bootstrap opt-in dan verifikasi independen yang sama.

Targeted runs yang dijalankan: HaiBackendCompletionTest (32 PASS/344 assertions), HaiClosedRegistrationTest pada SQLite (21 PASS/283 assertions) dan MySQL (21 PASS/286 assertions), ActivationConcurrencyTest (5 PASS/61 assertions). Setelah penambahan test audit terakhir dan pemeriksaan password multibyte/array, suite final menjalankan versi lengkap; test auth sekarang 22 dataset/case dan masuk kedua suite API final.

Coverage mencakup registration tertutup, login, duplicate email/HP canonical, invalid/expired/revoked/replayed token, reissue/revoke grant, malformed/internal/non-v4 ID, role/account/enrollment checks, agreement ownership, field allowlist, session/CSRF rotation, quota dan Retry-After, policy failure, audit terakhir rollback, serta bonus sekali. Full suite juga menguji seluruh fitur existing Phase 1 & 2.

Pada masing-masing database, seluruh 105 endpoint juga memiliki setidaknya satu respons 2xx aktual, bukan hanya denial. Scan tiga log final menemukan nol sentinel secret sintetis, plaintext password fixture, atau URL invitation mentah. Pemeriksaan socket pada sembilan port instance disposable sesi ini menunjukkan semuanya tidak memiliki listener setelah suite selesai.

Lima race aktivasi memakai dua worker dan observasi data_lock_waits InnoDB: completion ganda, reissue ganda, revocation saat completion menunggu, reissue saat completion menunggu, dan penolakan onboarding akun sama pada enrollment lain. Suite MySQL penuh mempertahankan race check-in, review misi, reversal, consent/tracker, poin, wallet/stok/redemption/refund, voucher, referral dan notification/reminder. Service outcomes tidak dihitung sebagai HTTP. SQLite membuktikan replay/rollback, bukan row-level concurrency MySQL.

Kegagalan awal diselidiki, bukan assertion dilemahkan: fixture memakai users.status suspended yang tidak sah di MySQL diganti active yang tetap tidak eligible; filesystem MySQL kehilangan flag serve=false saat mapping diperbaiki; key JSON MySQL diurutkan sebelum strict value comparison; demo seeder tetap menolak MySQL dan refusal itu kini diuji. Trigger failure fixtures memakai SQL sesuai driver dengan assertion rollback yang sama. Tabrakan Storage::fake antar-suite diperbaiki dengan storage path MySQL per instance. Self-test logger menghitung file baru secara eksklusif; full regression final dijalankan tanpa runner lain menulis log bersamaan. Negative child fixture logger sengaja berisi 2 FAIL/1 SKIP; parent mengassert hasil/redaksi dan PASS, bukan kegagalan yang disembunyikan.

## Review, file dan batas validasi

Ponytail review menelusuri caller AccountActivation, controller, middleware, provider/limiter, outbox, scheduler, policy/poin/agreement, migration dan worker. Perubahan dibatasi auth serta dukungan test untuk memenuhi MySQL coverage. PHP Pint dijalankan hanya pada PHP yang diubah sesi ini. Source existing yang sudah uncommitted sebelum sesi tidak direvert. Repository ternyata sudah ada; Git hanya dibaca untuk inventaris, tanpa init/hook/commit/push.

File sesi (bukan seluruh git diff yang juga memuat pekerjaan sebelumnya):

```text
app/Console/Commands/HaiMaintenance.php
app/Http/Controllers/Api/ActivationController.php
app/Http/Controllers/Api/ProgramMemberController.php
app/Http/Controllers/Api/SessionController.php
app/Providers/AppServiceProvider.php
app/Support/AccountActivation.php
app/Support/MessageOutbox.php
config/hai.php
database/migrations/2026_12_01_000014_close_registration_without_otp.php
docs/audit/API_ENDPOINT_COVERAGE.md
docs/audit/API_TEST_REPORT.md
docs/audit/SECURITY_COVERAGE_REPORT.md
docs/backend/API_CONTRACT.md
docs/backend/GRAPHIFY_REPORT.md
docs/backend/IMPLEMENTATION_REPORT.md
docs/backend/PROVISIONAL_DECISIONS.md
docs/testing/API_TEST_LOGGER.md
phpunit.mysql-api.xml
routes/api.php
scripts/api-test.ps1
scripts/phase2-mysql.ps1
tests/Feature/Api/HaiApiTestCase.php
tests/Feature/Api/HaiBackendCompletionTest.php
tests/Feature/Api/HaiClosedRegistrationTest.php
tests/Feature/Api/HaiFoundationTest.php
tests/Feature/Api/HaiMissionCoverageTest.php
tests/Feature/Api/HaiMvpApiTest.php
tests/Feature/Api/HaiNotificationTest.php
tests/Feature/Api/HaiOperationalCoverageTest.php
tests/Feature/Api/HaiPhaseTwoSecurityTest.php
tests/Feature/Api/HaiReferralTest.php
tests/Feature/Api/HaiRewardCatalogTest.php
tests/Feature/Api/HaiRewardRedemptionTest.php
tests/Feature/Api/HaiSecurityTest.php
tests/Feature/Api/HaiTrackerCoverageTest.php
tests/Feature/Api/HaiVoucherTest.php
tests/Feature/HaiBackendMigrationTest.php
tests/Feature/HaiClosedRegistrationMigrationTest.php
tests/MySql/ActivationConcurrencyTest.php
tests/MySql/Application.php
tests/MySql/PhaseOneConcurrencyTest.php
tests/MySql/api-bootstrap.php
tests/MySql/worker.php
tests/Support/RefreshIsolatedDatabase.php
tests/Support/RejectsDatabaseWrites.php
tests/TestCase.php
```

Artefak runtime: sanitized JSONL, temporary scripts/PRD extraction/route inventory dalam storage/app/testing, datadir MySQL disposable yang dihentikan, serta graphify-out/graph.json, GRAPH_REPORT.md dan graph.html. Semua dikecualikan dari index source sensitif.

Graphify dijalankan lokal: query/reflect, update . --no-cluster, cluster-only . --no-label, dan diagnose multigraph. Hasil terakhir 1.240 nodes, 2.739 post-build edges, 100 communities; biaya ekstraksi 0 input/0 output token LLM. Diagnostic melaporkan 0 missing/dangling endpoints, 2 self-loop dan 6 potensi collapsed edges undirected. Graph hanya orientasi struktur, bukan bukti runtime; detail ada di [GRAPHIFY_REPORT.md](GRAPHIFY_REPORT.md).

Blocker lingkungan/policy: FE penerima fragment invitation dan SOP pengiriman aman; kebijakan recovery/phone verification/phone-change; isi/versi legal serta agreement; APP_URL/HTTPS/proxy/cookie dan shared limiter pada target; adapter notification nyata; rehearsal migration/backup-restore, scheduler, monitoring, load/UAT. Database aktif, .env aktif, frontend, deployment dan credential/plugin MySQL aktif tidak disentuh. Tidak ada klaim production-ready.
