# Security coverage authentication HAI+

1 Desember 2026. Laporan ini menggantikan status authentication audit sebelumnya. Bukti source dan suite terisolasi; bukan penetration test atau validasi production.

| Run final | PASS | FAIL | SKIP | Assertions | Durasi logger | Endpoint HTTP |
|---|---:|---:|---:|---:|---:|---:|
| SQLite memory, `php artisan test` | 181 | 0 | 0 | 2687 | 29.319 s | 105/105 |
| MySQL 8.4.3 disposable, `./scripts/api-test.ps1 -Scope MySqlApi` | 160 | 0 | 0 | 2471 | 65.564 s | 105/105 |
| MySQL constraints/service/concurrency, `./scripts/api-test.ps1 -Scope MySql` | 51 | 0 | 0 | 525 | 49.402 s | 0/105 |

| Kontrol | Implementasi dan bukti |
|---|---|
| Closed registration | Ops-only intake/enrollment/approval/invitation; inactive member default. Public register/reset dan empat route retired 404 untuk guest/login. Legacy recovery grants tidak dapat completion. |
| Secret invitation | random_bytes(32), SHA-256, 24 jam, revocable, single-use completion. Token hanya link sekali dalam respons Ops, fragment memakai APP_URL, tanpa history retrieval/outbox/audit. Sanitized logger menolak field secret. |
| Account enumeration | Login unknown/inactive/ineligible dibandingkan strict JSON; invitation invalid/expired/revoked/consumed format valid memberi 403 sama; malformed 422 tanpa mengungkap akun. Timing/network target belum diukur. |
| Activation authorization | Read/download/completion mengecek purpose, revocation/consumption/expiry, role/status akun, onboarding, auth_version, phone intake, parent enrollment approved/belum joined. Ulang setelah lock pada completion. |
| UUID/ownership | UUID v4 path/payload, integer/UUID7/uppercase ditolak; download dan acceptance agreement asing ditolak. Tests existing signed-photo/asset role+owner+parent dipertahankan. PK/FK numerik tetap internal. |
| Password | >=12 karakter, mixed case/angka, confirmed, batas 72 byte/karakter; array dan multibyte overflow 422. Hash driver Bcrypt/Argon2id; test runtime default Bcrypt. Tidak ada response password. |
| HP | Normalisasi canonical dan unique tetap; activation tidak menulis phone_verified_at. Phone-change setelah onboarding/recovery nonaktif. Tidak ada klaim verifikasi HP dari link. |
| Mass assignment/RBAC | Hanya name/display_name/password/consent/agreement diterima completion; input role/status/email/phone/auth_version/public_id/poin diabaikan. Dua role existing, semua protected routes diuji guest/opposite role. |
| Session/CSRF | Grant khusus tanpa akses Member; rotasi sesi/CSRF saat start/login/logout/completion. Auth_version dan penghapusan sesi database; replay cookie/grant ditolak. Middleware CSRF dipaksa aktif dalam test. |
| Cookie | Default Secure production, HttpOnly dan SameSite=Lax tetap. Cookie diuji melalui Laravel HTTP client; browser HTTPS/proxy target belum diuji. |
| Rate limiting | Login IP/email, invitation Ops, activation IP/token/grant, API/uploads existing. Retry-After diuji. Shared cache/multi-host target belum diuji. |
| Race/idempotency | Dua proses InnoDB menunggu row locks nyata. Completion sekali, reissue satu token tersisa, revoke/reissue saat wait menolak kedua grant lama, onboarding per akun tidak ganda. SQLite hanya replay/transaction, bukan bukti InnoDB locks. |
| Atomic rollback | Audit terakhir dibuat gagal setelah semua writes; status, password, auth_version, consent, agreement, reward, session deletion dan token consumption kembali ke keadaan sebelumnya. Retry setelah error berhasil. |
| Constraint | UUID non-null/unique dan BIGINT UNSIGNED/FK existing diuji MySQL; email/HP canonical unique serta duplicate account/enrollment tetap dipertahankan. Migration forward tidak rekey/drop history. |
| Notification/outbox | Notification consent/filter/encryption/idempotency/retry tetap. Runtime tidak mengantrekan auth messages; stale event dibatalkan sebelum provider. Maintenance notification/privacy tetap. |
| Error/log redaction | API generic DB/internal errors, status/rate headers dan validation fields tetap. Logger self-check mempertahankan genuine failures/skips dan tidak menulis fixture secret/PII/raw transcript. |

Test utama baru: tests/Feature/Api/HaiClosedRegistrationTest.php (22 dataset/case), tests/MySql/ActivationConcurrencyTest.php (5), tests/Feature/HaiClosedRegistrationMigrationTest.php. Test backend completion dan semua feature Phase 1 & 2 dipertahankan; exception trigger fixtures portabel tanpa melemahkan assertion.

- `20261201-100346-15896-35aed564.jsonl`: SQLite memory, `php artisan test`.
- `20261201-100507-18656-a911dddf.jsonl`: MySQL 8.4.3 disposable, `./scripts/api-test.ps1 -Scope MySqlApi`.
- `20261201-100523-15188-0b7ef42e.jsonl`: MySQL constraints/service/concurrency, `./scripts/api-test.ps1 -Scope MySql`.

Matriks endpoint/status aktual tersedia di [API_ENDPOINT_COVERAGE.md](API_ENDPOINT_COVERAGE.md). Riwayat failure awal dan perbaikannya ada di [IMPLEMENTATION_REPORT.md](../backend/IMPLEMENTATION_REPORT.md).

Batas: kepemilikan link activation menggantikan OTP; keamanan pengiriman manual/SOP penerima tetap diperlukan. Recovery dan phone verification/change memerlukan kebijakan pengganti; tidak dibuat bypass. Belum ada pengujian target HTTPS, browser FE, multi-host limiter, load, provider notification nyata, rehearsal upgrade target, backup/restore atau pentest independen. Tidak dinyatakan production-ready.
