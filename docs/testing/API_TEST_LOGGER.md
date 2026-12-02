# Audit testing dan API Test Logger HAI+

## Pembaruan closed registration 1 Desember 2026

Hasil historis di bawah bukan hasil sesi terbaru. Lihat [laporan terkini](../audit/API_TEST_REPORT.md). Scope `MySqlApi` sekarang menjalankan seluruh tests/Feature/Api melalui phpunit.mysql-api.xml dan bootstrap opt-in. TestCase tetap memaksa SQLite memory pada runner biasa; jalur MySQL wajib melewati sentinel/datadir/port/schema/server UUID dan mapping connection yang sudah diverifikasi. Data disposable direset per scenario karena DDL trigger MySQL melakukan implicit commit; assertion rollback memakai trigger driver yang sesuai. Storage::fake MySQL memakai storage path per instance, sehingga tidak berbagi file dengan SQLite.

Jalankan full regression secara eksklusif terhadap directory logger: self-check membandingkan daftar file JSONL sebelum/sesudah child process. Menjalankan runner lain yang menulis directory sama saat self-check dapat menyebabkan failure jumlah file; assertion tersebut tidak dihapus. Setiap runner menyimpan JSONL sanitized sendiri. Header, token, link invitation, credential, internal IDs dan data pribadi tetap tidak ditulis. Service concurrency tidak dihitung sebagai HTTP coverage.

Commands: `./scripts/api-test.ps1 -Scope MySqlApi`, `-Scope MySql`, `-Scope Api`, `-Scope Module -Module HaiClosedRegistrationTest`, dan mandatory `php artisan test` setelah isolation preflight. Tidak ada raw native PHPUnit transcript disimpan.


Perbaikan F10 pada 1 Desember 2026 menambah `tests/bootstrap.php`, menonaktifkan printer Collision/Pao dalam proses test, dan membuat extension menggantikan output native PHPUnit. `php artisan test` serta kedua scope runner kini memakai redaksi yang sama. Assertion, exit code, fixture failure, dan guard database tetap dipertahankan. Hasil terbaru ada di [laporan implementasi backend](../backend/IMPLEMENTATION_REPORT.md).

Tanggal: 30 November 2026. Scope: observability testing Phase 1–2, tanpa perubahan aplikasi produksi, business logic, kontrak API, migration, frontend, atau aktivasi fitur.

## Audit dan perubahan

Sumber lokal diperiksa: `AGENTS.md`, skill API testing existing, PRD v1.1, `DESIGN.md`, kontrak Phase 1/Phase 2, laporan audit terdahulu, Composer/PHPUnit, base test Laravel, routes/API controllers, dan harness MySQL. Graphify dipakai untuk orientasi kemudian sumber PHP diperiksa langsung.

| Temuan | Tindakan |
|---|---|
| Output runner existing hanya memberi hasil agregat; belum ada request/assertion trace standar. | Extension event PHPUnit dan trait HTTP/database khusus `tests/Support/`. |
| Guard SQLite sudah menolak configuration cache dan koneksi non-memory sebelum provider boot. | Guard dipertahankan. Preflight read-only dijalankan sebelum suite mutasi. |
| MySQL memiliki sentinel, pemeriksaan identitas server, worker barrier dan verifikasi dua waiter. | Harness disposable dipertahankan; logger tidak diaktifkan pada worker atau mengubah protokol concurrency. |
| Pao mencetak detail failure mentah, termasuk nilai fixture, meski PHPUnit menerima `--no-output`. Terbukti dengan sentinel sintetis pada pengujian logger awal. | Runner mematikan Pao hanya dalam environment proses anak dan memakai `--no-output`; environment lama dipulihkan. Tidak ada perubahan global atau package. |
| Skill lama menyebut full regression kondisional. | Skill di tempat diperbarui: full regression wajib dan logging menjadi workflow standar. Semua aturan keselamatan tetap ada. |
| Signature override database count awal tidak cocok dengan Laravel terpasang. | Disesuaikan ke `?int $count = null`; targeted dan regression lulus. |
| Seleksi kosong awal menghitung durasi dari epoch. | Clock dimulai saat extension bootstrap, ditambah regression check untuk seleksi kosong. Seleksi tanpa tes tetap exit nonzero. |

## Cara menjalankan

Jalankan dari root proyek menggunakan PowerShell:

```powershell
./scripts/api-test.ps1 -Scope Module -Module HaiRewardCatalogTest
./scripts/api-test.ps1 -Scope Module -Module Tracker
./scripts/api-test.ps1 -Scope Api
./scripts/api-test.ps1 -Scope Regression
./scripts/api-test.ps1 -Scope MySql
./scripts/api-test.ps1 -Scope MySql -Module VoucherLifecycleConcurrencyTest
```

`Module` adalah nama class atau fragmen nama class, bukan nama endpoint atau command shell. Scope `Module` hanya mencari `tests/Feature/Api`. Seleksi kosong gagal, bukan sukses nol tes. Runner mencari PHP CLI pada PATH, dengan fallback executable PHP Laragon existing. Tidak menjalankan Composer install, config clear, HTTP live, atau migration pada database development.

Preflight standar memakai PHPUnit dengan `phpunit.xml` dan filter `TestingDatabaseIsolationTest`; command wajib `php artisan test --filter=TestingDatabaseIsolationTest` juga dijalankan saat validasi pekerjaan ini. MySQL tetap melakukan safety checks sendiri sebelum membuat instance/schema disposable. Semua data test sintetis. Environment Pao dipulihkan dalam `finally`, termasuk ketika suite gagal. MySQL shutdown tetap dalam `finally` milik harness.

## Bentuk log dan maknanya

Setiap proses PHPUnit membuat file `storage/logs/api-testing/YYYYMMDD-HHMMSS-PID-random.jsonl`. Timestamp UTC aktual memakai clock sistem, bukan `now()` Laravel yang dapat dibekukan fixture. Setiap baris langsung ditulis ke file dan terminal dengan prefix `[api-test]`; tidak menunggu seluruh suite selesai. Satu run script dapat menghasilkan beberapa file untuk preflight, suite dan subprocess pemeriksaan logger. File runtime ini diabaikan oleh Git dan Graphify.

- `test_started`: timestamp, class, method scenario, modul, jenis awal non-HTTP atau service/concurrency.
- `http`: request aktual dari Laravel test client, method, template route terdaftar, controller, role sebelum request, sanitized body, actual status, elapsed time, dan jumlah write statement yang teramati selama request. URI/query mentah tidak pernah disimpan. Request tanpa response akibat exception memiliki actual status `null`; exception asli tetap diteruskan.
- `status_assertion`: expected vs actual dari `assertStatus()` dan alias Laravel, termasuk range `assertSuccessful()`/`assertServerError()`. Tidak menebak expected status dari respons. Record request awal memiliki expected `null`; record assertion dikorelasikan melalui class/scenario/request number.
- `database_assertion`: hasil aktual constraint `assertDatabaseHas/Missing/Count/Empty`. `actual` menunjukkan constraint terpenuhi/tidak terpenuhi, bukan dump tabel. `assertBusinessEffect($table, $expected, $actual)` menjalankan `assertSame` dan mencatat kedua nilai setelah sanitasi. Exceptions tidak ditelan dan assertions tidak dilemahkan.
- `service_outcome_assertion`: hasil worker aktual yang diperiksa `assertOutcomes()` pada harness concurrency. Angka 200/409 di sini adalah outcome service, **bukan** HTTP response dan tidak dihitung sebagai coverage endpoint.
- `test_finished`: PASS/FAIL/SKIP/INCOMPLETE/UNKNOWN berdasarkan event PHPUnit, jumlah assertion dari runner, duration, jumlah request/database assertions, dan alasan aman. Mismatch status/database memiliki kategori spesifik; detail failure/skip berupa free text tidak disimpan karena dapat mengandung data privat. Cari class/method sumber untuk investigasi lokal.
- `summary`: jumlah tes/assertion/outcome, durasi, inventory endpoint, endpoint yang benar-benar dipanggil, histogram status per method/template, serta route yang belum dipanggil. HEAD tidak dihitung dua kali terhadap GET.

Write statement bukan bukti commit: statement dalam transaksi yang kemudian rollback tetap dapat terlihat. Tidak ada query tambahan untuk membaca saldo atau data privat demi logging. Assertions PHPUnit biasa, termasuk `assertSame` atas hasil query yang sudah ada, tetap masuk total runner tetapi tidak otomatis diterjemahkan menjadi business effect semantik. Gunakan helper business effect untuk detail terstruktur pada tes baru. Record tes tanpa database assertion terinstrumentasi menyebutkannya secara eksplisit, bukan mengarang PASS database.

## Redaksi dan batas keamanan

Allowlist field/value bersifat deny-by-default. Angka hanya terbuka untuk field operasional seperti `point_cost`, stock, count, dan poin; enum/boolean terbatas diperbolehkan. Unknown field/subtree, identifier, nama, email, telepon, password, token, cookie, voucher/referral code, data kesehatan, file, signed URL, free text dan nilai nested privat dihapus. Nama field yang tidak dikenal juga diganti. List maksimal 30 item, kedalaman maksimal delapan. Non-JSON/stream/download bodies, SQL/bindings, headers dan exception traces tidak dicatat.

Gunakan runner PowerShell untuk terminal tersanitasi. Pemanggilan native Pao/PHPUnit di luar runner masih bisa mencetak detail failure mentah dari mekanisme existing; jangan simpan atau publikasikan transkrip tersebut. Logger JSONL tetap tersanitasi. Infrastructure failure sebelum extension dimuat, fatal PHP, penghentian paksa atau disk penuh tidak dapat dijamin menghasilkan summary lengkap. Kegagalan menulis log tidak diperlakukan sebagai keberhasilan.

## Hasil aktual

| Command final/checkpoint | Tes | Assertions | Hasil |
|---|---:|---:|---|
| `php artisan test --filter=TestingDatabaseIsolationTest` | 1 | 30 | PASS, SQLite memory terverifikasi |
| `./scripts/api-test.ps1 -Scope Module -Module HaiRewardCatalogTest` | 3 | 43 | PASS |
| `php vendor/phpunit/phpunit/phpunit --filter=ApiTestLoggerTest --no-output` | 4 | 36 | PASS final |
| `./scripts/api-test.ps1 -Scope Api` | 105 | 1.627 | PASS, 75/75 method/template dipanggil |
| `php artisan test` | 123 | 1.808 | PASS final, 0 fail/skip; runner 15.317 detik |
| `./scripts/api-test.ps1 -Scope MySql` | 40 | 391 | PASS; 24 concurrency cases, verifikasi real MySQL disposable |
| `pint --test` pada sembilan file PHP berubah | — | — | PASS |
| `./scripts/api-test.ps1 -Scope Module -Module NoSuchHaiModule` | 0 target | 0 target | Gagal sesuai desain; preflight 1/30 lulus |

Run `-Scope Regression` juga lulus pada checkpoint sebelum tambahan self-check terakhir: 122 tes/1.795 assertions. Hasil final seluruh perubahan ditunjukkan oleh command wajib `php artisan test` pada tabel. Run MySQL memiliki preflight tambahan 12 safety tests/13 assertions dan SQLite 1/30, terpisah dari 40/391. Wrapper juga menjalankan preflight SQLite sendiri; jangan menjumlahkan ulang sebagai coverage fitur.

Final log regresi: `storage/logs/api-testing/20261130-043056-15232-aa97016d.jsonl`. Summary logger: 123 PASS, 1.808 assertions, 15.362,320 ms; 102 tes memanggil HTTP dan 21 non-HTTP, 844 request aktual, 166 database assertion terinstrumentasi. Selisih durasi logger vs runner berasal dari batas pengukuran berbeda. Coverage 75/75 adalah pemanggilan route, **bukan** jaminan seluruh kombinasi izin/state atau coverage branch.

Final log MySQL: `storage/logs/api-testing/20261130-043131-7224-6bafbee5.jsonl`, 40 PASS/391 assertions, 23.448,782 ms. Terdiri dari 24 service/concurrency, 15 non-HTTP, dan satu HTTP smoke non-API; coverage API MySQL nol, bukan pengganti 75-route suite SQLite. Harness melaporkan shutdown dan port disposable 60740 memiliki nol listener setelah run. Proses MySQL lain yang sudah berjalan sebelum pekerjaan ini tidak disentuh. Inspeksi command line seluruh proses melalui CIM ditolak OS; tidak diperlukan untuk verifikasi identitas instance disposable yang sudah dilakukan harness.

Self-check subprocess menjalankan delapan scenario nyata: lima PASS, dua FAIL disengaja (HTTP 201 vs 422 dan database missing row), satu SKIP disengaja. Parent mengassert hasil, redaksi, file sama persis dengan stream terminal, original exception, dan URI unmatched. Tes negatif fixture tidak ditemukan oleh suite utama karena berada di `tests/Fixtures`, di luar direktori suite. Self-check tambahan membuktikan seleksi kosong gagal dengan durasi wajar. Scan file JSONL menghasilkan nol kebocoran sentinel sintetis.

Contoh output aktual dari final regression, tanpa prefix `[api-test]` untuk keterbacaan:

```json
{"timestamp":"2026-11-30T04:30:58.617110Z","event":"http","test_class":"Tests\\Feature\\Api\\HaiFoundationTest","scenario":"test_guest_gets_json_and_can_bootstrap_csrf_protection","module":"Foundation","kind":"http","request_number":1,"method":"GET","uri":"/api/me","controller":"App\\Http\\Controllers\\Api\\SessionController@show","role":"guest","request":[],"response":{"[redacted_field]":"[redacted]"},"expected_status":null,"actual_status":401,"duration_ms":51.77,"observed_write_statements":{"insert sessions":1},"effects_note":"Statements observed, not proof of commit; see database assertions."}
{"timestamp":"2026-11-30T04:30:58.618188Z","event":"status_assertion","test_class":"Tests\\Feature\\Api\\HaiFoundationTest","scenario":"test_guest_gets_json_and_can_bootstrap_csrf_protection","module":"Foundation","request_number":1,"expected_status":401,"actual_status":401,"result":"PASS"}
{"timestamp":"2026-11-30T04:31:01.445201Z","event":"database_assertion","test_class":"Tests\\Feature\\Api\\HaiFoundationTest","scenario":"test_enrollment_routes_require_operational_admin","module":"Foundation","assertion":"has","table":"program_members","expected":{"[redacted_field]":"[redacted]","status":"[redacted]"},"result":"PASS","actual":"constraint satisfied"}
```

## File berubah

- Baru: `tests/Support/ApiTestLog.php`, `ApiTestExtension.php`, `LoggedTestResponse.php`, `LogsApiTests.php`.
- Baru: `tests/Unit/ApiTestLoggerTest.php`, `tests/Fixtures/ApiLoggerFixture.php`, `scripts/api-test.ps1`, dokumen ini.
- Integrasi test-only: `tests/TestCase.php`, `tests/MySql/MySqlTestCase.php`, `tests/MySql/PhaseTwoTestCase.php`, `phpunit.xml`, `phpunit.mysql.xml`, `scripts/phase2-mysql.ps1`.
- Workflow: `.agents/skills/laravel-api-testing/SKILL.md`, `README.md`.

Tidak ada perubahan pada `app/`, routes, migration, `.env`, dependency, kontrak API atau guard isolasi. Formatter merapikan import/spacing pada base test tanpa mengubah pemeriksaan keselamatan.

Graphify diperbarui lokal dengan `graphify update . --no-cluster` lalu `graphify cluster-only . --no-label`, keduanya exit 0: 976 nodes, 2.027 edges, 78 communities. Ketiga output lokal tersedia. Audit `source_file` tidak menemukan path storage, dependency, skill/config privat atau `.env`. Tidak ada LLM/upload. CLI menyebut PowerShell runner tidak menghasilkan simbol AST; pemeriksaan runner tetap melalui eksekusi aktual, bukan klaim dari graph.

## Batas dan blocker

Tidak ada blocker untuk workflow lokal yang diuji. Parallel runner/ParaTest, multi-host, retensi otomatis, disk-full/forced kill dan seluruh native printer pihak ketiga belum diuji. Log disimpan lokal; tetapkan retensi/akses filesystem sebelum penggunaan tim. Tidak ada upload, frontend atau deploy. Persetujuan PIC Phase 2 tetap berlaku; pekerjaan testing ini tidak mengaktifkan feature flag produksi.
