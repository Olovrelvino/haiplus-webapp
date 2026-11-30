# Hasil pengujian API HAI+

Addendum 30 November 2026: lihat [hasil Phase 2](../phase2/TEST_REPORT.md) untuk 29 endpoint tambahan, regresi Phase 1, dan konkurensi MySQL disposable. Angka dan perintah pada audit 27 November berikut dipertahankan sebagai histori.

Dijalankan 27 November 2026 dengan PHP 8.3.33, Laravel 13.44.1, dan PHPUnit 12.5.45. Hasil di bawah membandingkan baseline dengan batch tambahan untuk tabel skenario E01–E46.

## Regresi E16, E27, E36 setelah perbaikan

| Perintah | Lingkungan | Status | Tes | Assertion |
|---|---|---|---:|---:|
| `php artisan test --filter=TestingDatabaseIsolationTest` | SQLite in-memory | PASS | 1 | 30 |
| Tes terarah E02, E16, E27, dan E36 | SQLite in-memory | PASS | 5 | 59 |
| `php artisan test tests/Feature/Api` | SQLite in-memory | PASS | 70 | 1.202 |
| `php artisan test` | SQLite in-memory | PASS | 83 | 1.295 |
| `php vendor/bin/phpunit --bootstrap <bootstrap-dummy> --do-not-cache-result --display-errors --display-notices --display-all-issues --fail-on-risky <suite-api-sementara>` | MySQL 8.4.3 lokal, `utf8mb4_unicode_ci` | PASS | 70 | 1.195 |

Semua run akhir selesai dengan exit code 0, tanpa kegagalan, error, skip, atau tes `risky`. MySQL memakai instance loopback dummy yang diverifikasi lewat `@@datadir`, dengan 11 migrasi proyek. Salinan suite menerjemahkan lima definisi trigger SQLite ke fixture MySQL untuk tes rollback dan cleanup. Assertion endpoint tetap sama. SQLite menjalankan tujuh assertion tambahan untuk kasus duplikat historis yang dapat tersimpan di SQLite. Bootstrap awal MySQL menghasilkan hasil `risky`. Run akhir memakai skema yang sudah dipersiapkan terpisah dan lulus dengan `--fail-on-risky`. Instance dan fixture sementara sudah dibersihkan. Staging dan production belum diuji.

| Endpoint | Hasil di SQLite dan MySQL |
|---|---|
| E16 `GET /api/member/programs/{membership}/weights` | `weight_kg` berupa angka JSON untuk nilai pecahan dan bulat. Tes mempertahankan urutan, pagination, dan isolasi histori pemilik. [Tes tracker](../../tests/Feature/Api/HaiTrackerCoverageTest.php#L12) |
| E27 `POST /api/admin/member-accounts` | Pembuatan akun baru menerima email ASCII yang valid dan menyimpannya setelah trim dan lowercase. Variasi kapitalisasi, termasuk terhadap akun lama, menghasilkan 409. Alamat non-ASCII untuk akun baru menghasilkan 422. Indeks unik yang ada melindungi insert bersamaan. [Tes intake](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L53) |
| E02 `POST /api/login` | Login mengutamakan ejaan tersimpan, kemudian menerima variasi kapitalisasi jika hanya satu akun cocok. Jika SQLite memiliki duplikat kapitalisasi historis, masing-masing akun tetap memakai ejaan tersimpannya. Alamat internasional lama tetap bisa login dengan ejaan tersimpan. Pelipatan aksen oleh MySQL tidak memberi akses lewat alamat lain. Kunci rate limit memakai aturan trim dan lowercase yang sama. [Tes login](../../tests/Feature/Api/HaiFoundationTest.php#L111) |
| E36 `GET /api/admin/programs/{program}/participation` | `point_balance` berupa integer JSON untuk saldo nol dan saldo nonnol. Tes juga memverifikasi CSV E37 melewati batch 500 dengan agregat yang sama. [Tes partisipasi](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L169) |

Skema dan data akun lama tetap utuh. Pada data historis non-ASCII, indeks MySQL dapat menolak alamat ASCII baru yang setara menurut collation. SQLite menyimpan aksen sebagai pembeda. Kasus tersebut tidak mengubah aturan login di atas.

## Validasi sebelum perbaikan E16, E27, E36

| Pemeriksaan | Status | Hasil |
|---|---|---|
| `php artisan test --filter=TestingDatabaseIsolationTest` | PASS | 1 tes, 30 assertion. |
| Targeted `HaiFoundationTest`, `HaiSecurityTest`, `HaiMissionCoverageTest`, `HaiTrackerCoverageTest` | PASS | 44 tes, 736 assertion. |
| `php artisan test tests/Feature/Api` | PASS | 68 tes, 1.177 assertion. Suite mencakup panggilan HTTP ke E01–E46. |
| `php artisan test` | PASS | 81 tes, 1.270 assertion. Nol gagal dan nol skip. |
| `php artisan route:list --path=api --json` | PASS | Seluruh 46 pasangan metode dan path cocok dengan [inventaris E01–E46](API_ENDPOINT_COVERAGE.md). Middleware terpasang pada 46 route `web`, 44 route `auth:web`, 22 route dengan gate Member, 20 route dengan gate Admin Operasional, dan 3 route unduh `signed`. |
| Skema MySQL 8.4.3 lokal sementara | PASS | 11 migrasi, termasuk backfill UUID v4, dan 10 tes skema/migrasi lulus. Metadata menunjukkan 31 tabel InnoDB, 26 FK dengan tipe kolom yang cocok, PK/FK `BIGINT UNSIGNED`, berat `DECIMAL(6,2)`, durasi `SMALLINT UNSIGNED`, dan delta poin `INT` bertanda. Skema dan kolom email memakai `utf8mb4_unicode_ci`. |
| API pada MySQL 8.4.3 lokal sementara | FAIL | 65 dari 68 tes lulus, 3 gagal, 0 error, 0 skip. E16, E27, dan E36 berbeda dari ekspektasi suite SQLite. |
| Cookie, CSRF, dan file privat dalam klien Laravel | PASS | E01/E02 memeriksa cookie melalui request HTTPS simulasi dan sesi database. Cookie sesi memiliki `Secure`, `HttpOnly`, dan `SameSite=Lax`. Cookie `XSRF-TOKEN` dapat dibaca klien. Token kosong atau salah menghasilkan 419, token dari cookie mencapai validasi login. E22/E26/E46 mencakup unduh sah, modifikasi URL, kedaluwarsa, dan penolakan tanpa hak. E22 memeriksa isi attachment, header cache, dan penolakan akses langsung tanpa tanda tangan. |
| Staging | Belum dijalankan | Host, proxy HTTPS, akses database dummy, dan disk staging belum tersedia dari workspace. |

Validasi MySQL memakai bootstrap PHPUnit sementara untuk instance loopback terpisah yang diverifikasi melalui `@@datadir`. Run awal skema dan API mencatat 66 lulus, 4 assertion gagal, dan 8 error fixture `CREATE TEMP TRIGGER` SQLite. Run ulang API menggunakan trigger MySQL pada skema dummy untuk tujuh skenario rollback dan satu pembersihan file setelah insert gagal. Kedelapannya lulus. Tes edit misi juga lulus setelah memeriksa key dan tipe nilai JSON secara independen dari urutan key. Instance dan data dummy sementara sudah dibersihkan. Runner reguler tetap menggunakan guard SQLite di [TestCase](../../tests/TestCase.php).

| Endpoint | Perbedaan teramati |
|---|---|
| E16 `GET /api/member/programs/{membership}/weights` | MySQL mengirim `weight_kg` sebagai string `"71.25"`. Tes kontrak mengharapkan angka `71.25`. |
| E27 `POST /api/admin/member-accounts` | Alamat yang hanya berbeda kapitalisasi menghasilkan 409 di MySQL dan 201 di SQLite. Collation MySQL menyamakan keduanya. Kebijakan identitas email lintas lingkungan masih perlu keputusan. |
| E36 `GET /api/admin/programs/{program}/participation` | MySQL mengirim agregat `point_balance` sebagai string `"19"`. Tes kontrak mengharapkan integer `19`. |

### Verifikasi yang tersisa di staging

1. Sediakan hostname staging, akses MySQL dengan skema dan akun dummy terpisah, serta penyimpanan privat yang dapat ditulis proses aplikasi. Catat versi, engine, collation, dan konfigurasi koneksi efektif. Jalankan migrasi dan backfill pada fixture, lalu uji request paralel untuk check-in, approval misi, dan penyesuaian poin. Periksa satu kredit per event, saldo akhir, serta audit yang sesuai.
2. Gunakan URL HTTPS staging dan set `SESSION_SECURE_COOKIE=true` secara eksplisit. Default `Secure` bergantung pada `APP_ENV=production`. Periksa `HttpOnly` dan `SameSite=Lax`, redirect HTTP, serta host dan skema yang dilihat Laravel jika TLS berhenti di reverse proxy. Di browser, uji E01–E04 termasuk rotasi sesi, logout, dan penolakan request CSRF tanpa token yang sah.
3. Upload file dummy dengan layanan staging dan jalankan E22, E26, serta E46 melalui hostname publik staging. Periksa attachment untuk pengguna berhak, penolakan untuk guest dan akun lain, URL berubah atau kedaluwarsa, serta akses langsung tanpa tanda tangan. Arahkan document root ke `public/` dan pastikan hanya disk publik yang ditautkan. Konfigurasi Laravel saat ini juga mendaftarkan route generik `/storage/{path}` karena disk lokal memakai `serve=true`. HAI+ menghasilkan link unduhan API sendiri. Pastikan file privat hanya disajikan lewat endpoint yang memeriksa hak akses.

## Hasil aktual sebelum validasi lanjutan

| Perintah | Baseline PASS | Baseline assertions | PASS | FAIL | SKIPPED | Assertions |
|---|---:|---:|---:|---:|---:|---:|
| `php artisan test --filter=TestingDatabaseIsolationTest` | 1 | 30 | 1 | 0 | 0 | 30 |
| `php artisan test tests/Feature/Api` | 27 | 599 | 68 | 0 | 0 | 1.158 |
| `php artisan test` | 40 | 692 | 81 | 0 | 0 | 1.251 |
| `php artisan test --log-junit <path-sementara>` | 40 | 692 | 81 | 0 | 0 | 1.251 |

Semua perintah akhir selesai dengan exit code 0. Keempat batch targeted lulus. Nama, status, dan assertions per kasus diverifikasi dari keluaran JUnit. Suite menambah **41 kasus HTTP** dari 36 metode, termasuk enam dataset untuk lima mode bukti misi. Ke-40 kasus baseline tetap lulus.

Preflight dijalankan sebelum tes dengan perubahan data. `phpunit.xml` memaksa `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, dan `DB_URL` kosong. Guard bootstrap menolak config cache dan memetakan setiap nama koneksi SQL ke SQLite in-memory sebelum provider aktif. Redis dinonaktifkan pada bootstrap test. Assertion runtime mengecek PDO SQLite dan memastikan file kosong pada `PRAGMA database_list` di setiap koneksi. Test media memakai storage palsu dan suite memakai session/cache array. Hasil ini berlaku untuk SQLite in-memory. [phpunit.xml](../../phpunit.xml) · [TestCase](../../tests/TestCase.php) · [Isolation test](../../tests/Feature/TestingDatabaseIsolationTest.php#L10)

Kode E merujuk ke [inventaris endpoint](API_ENDPOINT_COVERAGE.md). Cakupan saat ini **26 Full, 20 Partial, 0 No coverage**. E26 sudah dipanggil langsung. Angka cakupan menghitung route. Satu kasus HTTP dapat mencakup beberapa route.

## Feature Tests API

### HaiFoundationTest — 12 kasus, 97 assertions

| ID / dataset | Nama test | Status | Assertions | Endpoint dan hasil |
|---|---|---|---:|---|
| F01 | [`test_guest_gets_json_and_can_bootstrap_csrf_protection`](../../tests/Feature/Api/HaiFoundationTest.php#L17) | PASS | 10 | **E01 E02 E04**. Guest `/me` 401 dengan JSON. Cookie XSRF diterbitkan. CSRF diaktifkan eksplisit dalam test. POST login tanpa token 419, token cocok mencapai validasi 422. |
| F02 | [`test_approved_member_can_log_in_and_end_the_session`](../../tests/Feature/Api/HaiFoundationTest.php#L38) | PASS | 8 | **E01 E02 E03 E04**. Member approved dengan akun aktif login 200, sesi berganti, cookie baru mengakses `/me`, logout 204 lalu `/me` 401. |
| F03 · inactive account | [`test_member_login_requires_account_activation_and_approved_membership`](../../tests/Feature/Api/HaiFoundationTest.php#L63) | PASS | 4 | **E02**. Lima dataset. Login ditolak 422 dan guard tetap Guest sesuai kondisi di nama dataset. |
| F03 · no enrollment | ↳ | PASS | 4 | Dataset tambahan untuk skenario yang sama. |
| F03 · awaiting approval | ↳ | PASS | 4 | Dataset tambahan untuk skenario yang sama. |
| F03 · suspended | ↳ | PASS | 4 | Dataset tambahan untuk skenario yang sama. |
| F03 · rejected | ↳ | PASS | 4 | Dataset tambahan untuk skenario yang sama. |
| F04 | [`test_staff_can_log_in_and_access_is_rechecked_on_each_request`](../../tests/Feature/Api/HaiFoundationTest.php#L87) | PASS | 6 | **E02 E03 E04 E29**. Admin aktif dapat login. Setelah dinonaktifkan, `/me` dan daftar enrollment 403. Logout tetap 204. |
| F05 | [`test_login_is_throttled_after_five_attempts`](../../tests/Feature/Api/HaiFoundationTest.php#L99) | PASS | 17 | **E02**. Lima login dengan password salah 422. Request berikutnya dari IP sama 429, meski kredensial benar. Guard tetap Guest. |
| F06 | [`test_enrollment_routes_require_operational_admin`](../../tests/Feature/Api/HaiFoundationTest.php#L112) | PASS | 10 | **E04 E29 E31**. Guest 401 pada list dan approval. Member dan Super Admin aktif dapat `/me` tetapi mendapat 403 pada kedua route admin. Enrollment dan audit tetap utuh. |
| F07 | [`test_operational_admin_lists_members_and_approves_once_with_audit`](../../tests/Feature/Api/HaiFoundationTest.php#L138) | PASS | 23 | **E29 E31**. Daftar hanya KOL tanpa email/password. Reason wajib. Target staff 404. Approve 204 satu kali, retry 409, field role diabaikan, audit lengkap. |
| F08 | [`test_approval_is_rolled_back_if_the_audit_cannot_be_saved`](../../tests/Feature/Api/HaiFoundationTest.php#L173) | PASS | 3 | **E31**. Trigger SQLite menggagalkan penyimpanan audit. Respons 5xx, status kembali invited dan audit kosong. |

### HaiMvpApiTest — 8 kasus, 230 assertions

| ID / dataset | Nama test | Status | Assertions | Endpoint dan hasil |
|---|---|---|---:|---|
| M01 | [`test_operational_admin_records_enrollment_and_activates_membership_for_an_active_account`](../../tests/Feature/Api/HaiMvpApiTest.php#L32) | PASS | 25 | **E10 E28 E30 E31 E32**. Admin melihat program, enroll KOL sesuai durasi, duplikat 409, staff/tanggal salah 422, Guest/Member ditolak pada enroll. Aktivasi sebelum approve 409 lalu berhasil setelah approve. Audit, status, dan daftar Member dicek. |
| M02 | [`test_operational_intake_creates_only_inactive_member_accounts`](../../tests/Feature/Api/HaiMvpApiTest.php#L61) | PASS | 13 | **E27**. Role Member ditolak. Nama/email invalid 422. Akun baru inactive/member dengan hash password buatan server, UUID input diabaikan, duplikat 409 dan audit tercatat. |
| M03 | [`test_consent_versions_and_profile_belong_to_the_authenticated_member`](../../tests/Feature/Api/HaiMvpApiTest.php#L79) | PASS | 30 | **E05 E06 E07 E08 E11 E13 E16**. Profil sendiri, write allowlist, consent berversi dan retry, versi lama 409, consent salah 422, home/berat tanpa consent yang diperlukan ditolak, home/agreement KOL lain 404, file key agreement disembunyikan. |
| M04 | [`test_checkin_uses_the_program_date_and_retry_cannot_credit_twice`](../../tests/Feature/Api/HaiMvpApiTest.php#L119) | PASS | 26 | **E11 E12 E34**. Flag off 503, Day 1/90 dan di luar periode, waktu lokal menggantikan tanggal klien, retry 200 tanpa entri/kredit ganda, streak 1→2, histori admin. |
| M05 | [`test_tracker_protects_raw_data_and_downloads_even_when_another_member_has_the_link`](../../tests/Feature/Api/HaiMvpApiTest.php#L154) | PASS | 39 | **E16 E17 E18 E19 E20 E21 E22**. Create dan list tracker, berat nol/MIME/ukuran invalid, config upload kosong 503, disk palsu dan link lima menit. Link tanpa signature, kedaluwarsa, antar-KOL, dan role Admin ditolak. Tidak ada poin tracker. |
| M06 | [`test_mission_revision_keeps_evidence_and_a_retried_approval_does_not_duplicate_points`](../../tests/Feature/Api/HaiMvpApiTest.php#L195) | PASS | 53 | **E23 E24 E25 E39 E40 E41 E42 E43 E44 E45 E46**. Create/edit/list misi, assign dalam program dan 404 lintas program, duplikat 409, lihat assignment sendiri, bukti wajib, dua versi submission tersimpan dengan komentar, admin download, Member ditolak pada review dan download admin, versi lama/retry 409, satu kredit. |
| M07 | [`test_operational_reports_exclude_body_data_and_point_adjustments_are_audited_and_idempotent`](../../tests/Feature/Api/HaiMvpApiTest.php#L270) | PASS | 22 | **E14 E33 E35 E36 E37**. Flag koreksi off 503, create dan retry idempoten, payload bertentangan/saldo negatif 409, audit, saldo Member/admin, laporan/CSV minimasi data tubuh dan larangan Member pada report/koreksi. |
| M08 | [`test_leaderboard_uses_configured_period_and_excludes_unapproved_disclosures_and_ineligible_events`](../../tests/Feature/Api/HaiMvpApiTest.php#L298) | PASS | 22 | **E08 E09 E15 E38**. Weekly Member dan monthly Admin dalam program tertentu. Tie earliest credit, consent/withdrawal, filter referral/redeem/berat, event flag off, tanggal dan program. Ranking tanpa ID. Kebijakan belum disetel 503. |

### HaiSecurityTest — 7 kasus, 272 assertions

| ID / dataset | Nama test | Status | Assertions | Endpoint dan hasil |
|---|---|---|---:|---|
| S01 | [`test_routes_and_write_payloads_accept_only_public_v4_identifiers`](../../tests/Feature/Api/HaiSecurityTest.php#L22) | PASS | 21 | **E30 E33**. UUID v4 valid mencapai handler; numeric, v7, rusak, uppercase dan v4 yang tidak ditemukan 404 di wallet. Body enrollment numeric, v7 dan array 422. Jumlah data tidak berubah. |
| S02 | [`test_admin_serialization_uses_public_ids_for_relationships_and_csv`](../../tests/Feature/Api/HaiSecurityTest.php#L47) | PASS | 10 | **E29 E37**. UUID pada enrollment, user, program dan CSV; referral code tidak diserialisasi, CSV 8 kolom. |
| S03 | [`test_valid_photos_and_signatures_still_require_role_ownership_and_the_correct_parent`](../../tests/Feature/Api/HaiSecurityTest.php#L66) | PASS | 7 | **E22**. Guest 401, pemilik mendapat attachment, KOL lain 404 walau tanda tangan valid, parent yang salah 404, Admin 403. |
| S04 | [`test_database_errors_are_generic_even_in_debug_and_validation_stays_structured`](../../tests/Feature/Api/HaiSecurityTest.php#L94) | PASS | 16 | **E02 E04**. Route sintetis melempar QueryException saat debug aktif. Body 500 generik, log hanya koneksi/SQL state, header no-store/nosniff. Validasi login tetap 422 terstruktur. POST ke URL GET `/me` 405 dengan Allow. |
| S05 | [`test_authenticated_rate_limit_is_scoped_to_the_account_and_keeps_retry_headers`](../../tests/Feature/Api/HaiSecurityTest.php#L113) | PASS | 126 | **E04**. Setelah 120 request pada akun sama, 429 dengan Retry-After dan limit 120. Akun lain masih 200. |
| S06 | [`test_upload_and_csrf_rate_limits_apply_before_expensive_work`](../../tests/Feature/Api/HaiSecurityTest.php#L127) | PASS | 80 | **E01 E21**. Request ke-31 CSRF bootstrap dan ke-16 unggah foto dibatasi 429 dengan Retry-After. Foto invalid tidak membuat row. |
| S07 | [`test_login_email_limit_spans_ips_and_email_casing`](../../tests/Feature/Api/HaiSecurityTest.php#L149) | PASS | 12 | **E02**. Batas 10 email lintas IP dan casing, request berikutnya 429. |

## Batch pengujian tambahan

Targeted command untuk setiap baris menggunakan `php artisan test tests/Feature/Api/<Class>.php`.

| Batch | PASS | FAIL | SKIPPED | Assertions |
|---|---:|---:|---:|---:|
| [HaiMemberCoverageTest](../../tests/Feature/Api/HaiMemberCoverageTest.php) | 6 | 0 | 0 | 90 |
| [HaiMissionCoverageTest](../../tests/Feature/Api/HaiMissionCoverageTest.php) | 20 | 0 | 0 | 276 |
| [HaiOperationalCoverageTest](../../tests/Feature/Api/HaiOperationalCoverageTest.php) | 10 | 0 | 0 | 121 |
| [HaiTrackerCoverageTest](../../tests/Feature/Api/HaiTrackerCoverageTest.php) | 5 | 0 | 0 | 72 |

### HaiMemberCoverageTest

| ID | Nama tes | Status | Assertions | Endpoint dan bukti |
|---|---|---|---:|---|
| <a id="n01"></a>N01 | [`test_a_live_session_loses_member_access_after_suspension_and_cannot_be_replayed_after_logout`](../../tests/Feature/Api/HaiMemberCoverageTest.php#L11) | PASS | 9 | **E03 E04**. Logout Guest 401, proteksi CSRF 419, token berputar, cookie lama gagal, dan penangguhan keikutsertaan memutus akses `/me` dari sesi hidup. |
| <a id="n02"></a>N02 | [`test_member_profile_whitelists_fields_checks_role_and_validates_csrf_and_boundaries`](../../tests/Feature/Api/HaiMemberCoverageTest.php#L35) | PASS | 23 | **E05 E06**. Skema profil eksak, Guest/Admin ditolak, tipe dan batas field, kosong/null, CSRF, dan persistensi patch. |
| <a id="n03"></a>N03 | [`test_consent_endpoints_handle_unconfigured_and_unknown_types_and_allow_reacceptance`](../../tests/Feature/Api/HaiMemberCoverageTest.php#L65) | PASS | 31 | **E07 E08 E09**. Konfigurasi kosong, 503 policy tidak aktif, 404 tipe asing, acceptance progres, withdrawal idempoten, re-accept versi sama dan cakupan per KOL. |
| <a id="n04"></a>N04 | [`test_program_history_lists_own_memberships_in_order_across_statuses`](../../tests/Feature/Api/HaiMemberCoverageTest.php#L106) | PASS | 10 | **E10**. Riwayat berurutan dengan status active/invited/completed, UUID relasi, peserta lain dikecualikan. |
| <a id="n05"></a>N05 | [`test_checkin_refuses_foreign_membership_and_prestart_and_rolls_back_overlapping_rules`](../../tests/Feature/Api/HaiMemberCoverageTest.php#L121) | PASS | 6 | **E12**. UUID keikutsertaan lain 404, sebelum hari pertama 409, aturan poin overlap 503 dan seluruh putaran write kosong. |
| <a id="n06"></a>N06 | [`test_agreements_require_member_role_and_paginate_private_metadata`](../../tests/Feature/Api/HaiMemberCoverageTest.php#L142) | PASS | 11 | **E13**. Guest/Admin ditolak, empty, urutan metadata, dua halaman, file key dikecualikan. Regresi bug pengurutan UUID. |

### HaiMissionCoverageTest

| ID | Nama tes | Status | Assertions | Endpoint dan bukti |
|---|---|---|---:|---|
| <a id="n07"></a>N07 | [`test_member_mission_download_requires_owner_valid_signature_matching_ancestry_and_present_file`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L16) | PASS | 19 | **E24 E26**. URL detail asli mengunduh isi dan header privat, Guest/Admin/peer ditolak, membership/assignment keliru, signature hilang/berubah/kedaluwarsa dan file hilang. |
| <a id="n08"></a>N08 | [`test_admin_mission_download_checks_signature_assignment_and_missing_file`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L57) | PASS | 5 | **E46**. Guest 401, signature tidak sah/kedaluwarsa 403, aset dari assignment lain dan file hilang 404. |
| <a id="n09"></a>N09 | [`test_member_mission_list_and_detail_scope_and_redact_assignment_data`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L78) | PASS | 21 | **E23 E24 E25**. Urutan dan overdue, isolasi daftar, UUID parent yang sah tetapi salah, whitelist detail/versi/aset, write ke assignment KOL lain ditolak. |
| <a id="n10"></a>N10 | [`test_submission_enforces_each_mission_evidence_mode`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L112) · `link` | PASS | 10 | **E25**. Lima mode bukti dalam enam dataset, termasuk kedua alternatif `either`. Respons, relasi DB dan jumlah file. |
| N10 | [`test_submission_enforces_each_mission_evidence_mode`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L112) · `screenshot` | PASS | 10 | **E25**. Lima mode bukti dalam enam dataset, termasuk kedua alternatif `either`. Respons, relasi DB dan jumlah file. |
| N10 | [`test_submission_enforces_each_mission_evidence_mode`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L112) · `both` | PASS | 11 | **E25**. Lima mode bukti dalam enam dataset, termasuk kedua alternatif `either`. Respons, relasi DB dan jumlah file. |
| N10 | [`test_submission_enforces_each_mission_evidence_mode`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L112) · `either with link` | PASS | 10 | **E25**. Lima mode bukti dalam enam dataset, termasuk kedua alternatif `either`. Respons, relasi DB dan jumlah file. |
| N10 | [`test_submission_enforces_each_mission_evidence_mode`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L112) · `either with screenshot` | PASS | 10 | **E25**. Lima mode bukti dalam enam dataset, termasuk kedua alternatif `either`. Respons, relasi DB dan jumlah file. |
| N10 | [`test_submission_enforces_each_mission_evidence_mode`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L112) · `none` | PASS | 6 | **E25**. Lima mode bukti dalam enam dataset, termasuk kedua alternatif `either`. Respons, relasi DB dan jumlah file. |
| <a id="n11"></a>N11 | [`test_submission_applies_late_policies_and_preserves_versions`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L152) | PASS | 10 | **E25**. Guest/Admin ditolak, aturan late initial/revision diuji terpisah, revisi menyimpan versi lama. |
| <a id="n12"></a>N12 | [`test_submission_rejects_bad_uploads_and_applies_its_upload_rate_limit`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L177) | PASS | 50 | **E25**. Ukuran aktual dan MIME file invalid 422, request ke-16 429, header retry dan tanpa efek DB/disk. |
| <a id="n13"></a>N13 | [`test_admin_submission_queue_filters_status_across_programs_and_paginates_by_due_date`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L200) | PASS | 11 | **E43**. Guest/Member ditolak, empty, hanya submitted dari dua program, urutan due dan ID, dua halaman. |
| <a id="n14"></a>N14 | [`test_admin_assignment_preview_preserves_ordered_versions_and_rejects_inconsistent_program`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L221) | PASS | 11 | **E44**. Guest/Member ditolak, parent program salah 404, versi terbaru dulu, aset dan komentar pada versi yang tepat. |
| <a id="n15"></a>N15 | [`test_mission_review_rejects_foreign_submissions_and_applies_point_delegation`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L247) | PASS | 9 | **E45**. Guest 401, submission dari assignment lain 404, misi berpoin saat delegasi off 503, approval nol poin tetap sah. |
| <a id="n16"></a>N16 | [`test_mission_approval_rolls_back_credit_review_and_status_when_audit_fails`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L269) | PASS | 6 | **E45**. Kegagalan audit terakhir membatalkan kredit, audit kredit, review dan status. |
| <a id="n17"></a>N17 | [`test_home_calculates_each_cohort_and_keeps_only_owned_pending_mission_reminders`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L289) | PASS | 6 | **E11**. Bentuk respons eksak, dua kohort, streak terputus, tanggal di luar scope dan reminder to_do/revision saja. |
| <a id="n18"></a>N18 | [`test_admin_mission_index_validates_program_filter_and_paginates_only_the_selected_program`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L321) | PASS | 17 | **E39**. Guest/Member ditolak, UUID query numeric/unknown 422, dua program, dua halaman. |
| <a id="n19"></a>N19 | [`test_mission_authoring_checks_roles_input_and_delegation_and_preserves_assigned_program`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L346) | PASS | 37 | **E40 E41**. Validasi payload, delegasi off, draft dan published, 404, edit brief tanpa pindah program atau mengubah assignment lama. |
| <a id="n20"></a>N20 | [`test_guests_cannot_edit_missions`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L396) | PASS | 1 | **E41**. Guest 401 pada PUT misi dengan UUID valid. |
| <a id="n21"></a>N21 | [`test_assignment_validates_target_status_and_due_date_and_records_audit_atomically`](../../tests/Feature/Api/HaiMissionCoverageTest.php#L403) | PASS | 16 | **E42**. Guest/Member ditolak, status target/staf tidak sah, format offset, UTC, audit dengan actor/ID, rollback atomik saat audit gagal. |

### HaiOperationalCoverageTest

| ID | Nama tes | Status | Assertions | Endpoint dan bukti |
|---|---|---|---:|---|
| <a id="n22"></a>N22 | [`test_account_intake_requires_login_and_rolls_back_when_the_audit_fails`](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L11) | PASS | 7 | **E27**. Guest 401, retry alamat identik mixed-case 409, audit gagal 500 tanpa menyisakan akun baru. |
| <a id="n23"></a>N23 | [`test_admin_programs_and_enrollments_show_empty_and_paginate_in_database_order`](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L25) | PASS | 21 | **E28 E29**. Guest/Member ditolak untuk program, empty/kedua halaman/urutan program dan enrollment. |
| <a id="n24"></a>N24 | [`test_account_intake_validates_and_stores_canonical_email_and_rejects_case_variants`](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L53) | PASS | 11 | **E27**. Regresi lintas driver menggantikan karakterisasi SQLite awal. Tes memeriksa nilai tersimpan, konflik kapitalisasi termasuk data lama, respons validasi, dan jumlah akun serta audit. |
| <a id="n25"></a>N25 | [`test_enrollment_creation_is_rolled_back_when_its_audit_fails`](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L64) | PASS | 3 | **E30**. Kegagalan audit mengembalikan 500 dan membatalkan enrollment baru di SQLite. |
| <a id="n26"></a>N26 | [`test_enrollment_activation_checks_role_reason_account_status_and_rolls_back_on_audit_failure`](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L77) | PASS | 10 | **E32**. Guest dan Member ditolak, reason invalid, akun inactive 409, audit gagal mempertahankan approved dan joined_at kosong. |
| <a id="n27"></a>N27 | [`test_member_and_admin_wallets_scope_ledgers_and_expose_only_public_fields`](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L97) | PASS | 18 | **E14 E33**. Wallet kosong, cakupan owner, Guest/Member di route Admin, staff target 404, urutan dan field UUID publik. |
| <a id="n28"></a>N28 | [`test_admin_checkin_history_denies_guests_members_and_staff_targets_and_minimizes_fields`](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L125) | PASS | 6 | **E34**. Guest/Member dan staff target ditolak, histori allowlist tepat. |
| <a id="n29"></a>N29 | [`test_adjustment_rejects_invalid_input_accepts_debit_and_rolls_back_on_audit_failure`](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L142) | PASS | 14 | **E33 E35**. 422, Guest 401, debit sah, audit gagal 500 dan saldo transaksi tetap benar. |
| <a id="n30"></a>N30 | [`test_participation_json_and_csv_filter_program_paginate_and_export_across_chunks`](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L163) | PASS | 22 | **E36 E37**. Role, program hilang dan isolasi program, agregat nonnol, pagination JSON, 501 baris CSV unik melewati chunk 500. Regresi bug cursor. |
| <a id="n31"></a>N31 | [`test_weekly_admin_and_monthly_member_ranking_apply_shared_ties_sunday_and_scope`](../../tests/Feature/Api/HaiOperationalCoverageTest.php#L213) | PASS | 16 | **E15 E38**. Peringkat Member bulanan, dua role mingguan dengan awal Minggu dan shared rank, 422/401/403/404, peserta lintas program dikecualikan. |

### HaiTrackerCoverageTest

| ID | Nama tes | Status | Assertions | Endpoint dan bukti |
|---|---|---|---:|---|
| <a id="n32"></a>N32 | [`test_weight_list_sorts_paginates_and_serializes_owned_values`](../../tests/Feature/Api/HaiTrackerCoverageTest.php#L12) | PASS | 8 | **E16**. Guest 401, nilai dan ID publik, urutan tanggal/ID, pagination dan data peer dikecualikan. |
| <a id="n33"></a>N33 | [`test_weight_write_rejects_foreign_membership_and_validates_dates_and_decimal_bounds`](../../tests/Feature/Api/HaiTrackerCoverageTest.php#L34) | PASS | 21 | **E17**. Write lintas KOL, tanggal/desimal invalid, batas 0,01 dan 9.999,99, penetapan FK oleh server. |
| <a id="n34"></a>N34 | [`test_activity_write_and_list_enforce_roles_validation_and_owned_optional_fields`](../../tests/Feature/Api/HaiTrackerCoverageTest.php#L61) | PASS | 20 | **E18 E19**. Guest/Admin dan lintas owner, 422, efek DB, urutan tanggal, nilai opsional lengkap termasuk null. |
| <a id="n35"></a>N35 | [`test_photo_list_is_owned_paginated_and_emits_only_public_metadata_and_signed_url`](../../tests/Feature/Api/HaiTrackerCoverageTest.php#L89) | PASS | 16 | **E20 E22**. Empty, isolation, pagination, metadata dan signed URL tanpa key file, file yang hilang 404. |
| <a id="n36"></a>N36 | [`test_photo_write_denies_other_roles_and_members_and_cleans_file_after_database_failure`](../../tests/Feature/Api/HaiTrackerCoverageTest.php#L116) | PASS | 7 | **E21**. Guest/Admin dan lintas KOL ditolak, insert yang gagal menghapus foto dari disk palsu. |

## Perbaikan dan verifikasi regresi

| Route | Hasil sebelum perbaikan | Perubahan dan bukti |
|---|---|---|
| E13 | Daftar memprioritaskan alias `id` yang berisi UUID. Data versi terbaru tidak konsisten di halaman pertama. | Kualifikasi `agreements.id`. N06 menguji v26 pertama, v1 di halaman kedua, dan respons yang tetap memuat UUID publik. [Controller](../../app/Http/Controllers/Api/MemberProgramController.php#L75) |
| E37 | CSV melaporkan error `cursor_id` setelah batch pertama karena properti cursor terhapus dari objek iterator. | Keluarkan cursor dari salinan kolom CSV. N30 menguji 501 peserta, ID unik, agregat, dan baris terakhir. [Controller](../../app/Http/Controllers/Api/ParticipationController.php#L21) |
| E42 | Penugasan sukses tanpa audit yang diwajibkan PRD §11.4. | Tambahkan aksi `mission_assignment.created` dalam transaksi penugasan. N21 memeriksa actor/resource dan rollback saat audit gagal. [Controller](../../app/Http/Controllers/Api/OperationalMissionController.php#L51) · [PRD](../../design/reference/PRD_HAIapp.pdf) |

Kegagalan awal fixture berasal dari data program yang tidak dapat diisi massal, atribut misi wajib yang belum diisi, dan ukuran file palsu yang berbeda dari byte yang diterima validator. Fixture diperbaiki dengan insert terkontrol, atribut lengkap, dan file sintetis dengan jumlah byte aktual. Untuk simulasi kegagalan audit atau insert, trigger sementara SQLite berada di dalam transaksi tes.

## Verifikasi yang masih terbuka

Suite membuktikan retry sekuensial dan rollback. Pengujian paralel InnoDB, browser HTTPS di belakang proxy, dan izin disk deploy masih perlu staging. Hasil lokal terbaru untuk tipe JSON dan kebijakan email tercatat pada bagian regresi di atas. Siklus publish dan aturan tenggat misi mengikuti keputusan produk. [Rincian per endpoint](API_ENDPOINT_COVERAGE.md#skenario-lanjutan-per-route)

## Kasus tambahan dalam regresi

| ID / dataset | Nama test | Status | Assertions | Endpoint dan hasil |
|---|---|---|---:|---|
| X01 | [`test_that_true_is_true`](../../tests/Unit/ExampleTest.php#L12) | PASS | 1 | Unit smoke. Tanpa endpoint. |
| W01 | [`test_the_application_returns_a_successful_response`](../../tests/Feature/ExampleTest.php#L13) | PASS | 1 | Smoke GET `/` melalui klien tes Laravel. Route web di luar inventaris REST. |
| U01 | [`test_backfill_preserves_foreign_keys_and_generates_unique_v4_ids_for_future_rows`](../../tests/Feature/HaiPublicIdMigrationTest.php#L13) | PASS | 49 | Migrasi SQLite in-memory dari fixture sebelum public ID; relasi dan metadata pada 13 tabel, UUID v4 untuk user lama/baru, serta duplikat ditolak. Bukti tidak langsung bagi endpoint ber-ID. |
| D01 · daily check-in | [`test_schema_enforces_unique_keys`](../../tests/Feature/HaiSchemaTest.php#L15) | PASS | 1 | Indeks unik delapan kasus schema. Check-in E12/E34, assignment E42, submission E25/E45 dan ledger E12/E35/E45; reward, voucher dan referral masih schema Phase 2. |
| D01 · mission assignment | ↳ | PASS | 1 | Dataset tambahan untuk skenario yang sama. |
| D01 · submission revision | ↳ | PASS | 1 | Dataset tambahan untuk skenario yang sama. |
| D01 · ledger event | ↳ | PASS | 1 | Dataset tambahan untuk skenario yang sama. |
| D01 · reward claim retry | ↳ | PASS | 1 | Dataset tambahan untuk skenario yang sama. |
| D01 · voucher code | ↳ | PASS | 1 | Dataset tambahan untuk skenario yang sama. |
| D01 · referral code | ↳ | PASS | 1 | Dataset tambahan untuk skenario yang sama. |
| D01 · duplicate invite | ↳ | PASS | 1 | Dataset tambahan untuk skenario yang sama. |
| D02 | [`test_evidence_ledger_and_referral_foreign_keys_reference_the_correct_parents`](../../tests/Feature/HaiSchemaTest.php#L36) | PASS | 4 | Empat kelompok FK untuk aset, review, ledger dan referral. Bukti schema untuk E25/E26/E45/E46 dan alur poin; referral tanpa REST endpoint. |
| I01 | [`test_every_configured_connection_uses_an_in_memory_database`](../../tests/Feature/TestingDatabaseIsolationTest.php#L10) | PASS | 30 | Semua lima nama koneksi dipetakan ke SQLite `:memory:`. Verifikasi PDO, kondisi bootstrap, Redis dan `PRAGMA database_list`. Berlaku untuk suite Laravel. |

Jumlah assertion dan status berasal dari run JUnit tersebut. S04 memakai route sintetis khusus runner. Rute web smoke W01 ikut dijalankan oleh regresi bawaan tanpa servis frontend. Tidak ada manual HTTP, server MySQL, atau layanan eksternal yang dipanggil. [Cakupan keamanan dan batas verifikasi](SECURITY_COVERAGE_REPORT.md)
