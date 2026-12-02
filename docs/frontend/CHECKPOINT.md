# Checkpoint lokal FE Phase 1

Tanggal: 2 Desember 2026. Branch checkpoint: `feat/phase1-frontend`, dibuat dari `develop` pada `645435a`. Pesan commit: `feat: implement HAI+ phase 1 frontend foundation`. Branch berikutnya: `feat/kol-self-registration`.

Checkpoint menyimpan implementasi existing tanpa mengubah fitur, UI, endpoint, dependency atau schema. Dokumentasi ini mencatat pemeriksaan checkpoint, bukan pernyataan siap production. Temuan audit Phase 1 dan perubahan alur self-registration tetap perlu ditangani terpisah.

## Resolusi arsip desain

- Tiga arsip `HAI-plus-Design-System.figcraft`, `HAI-plus-MVP.figcraft` dan `HAI-plus-Webapp-Phase-1.figcraft` dipulihkan hanya dari HEAD. Sebelum pemulihan ketiganya tidak ada di working tree dan blob index sama dengan HEAD; tidak ada perubahan staged yang tertimpa. Hash blob setelah pemulihan sama dengan HEAD. Penghapusannya tidak termasuk checkpoint.
- `design/hai-plus.figcraft` tetap menjadi referensi MCP lokal. File tidak diubah, di-stage atau di-commit karena anonimitas nama/email dalam dokumen dan riwayat versinya belum terverifikasi. SHA-256 lokal: `69cd5a6e280ddc219ce86f117c52c3a8a6379a8aa0827ba505e53f97da87a93d`.
- Pengecualian `/design/hai-plus.figcraft` berada di `.git/info/exclude`, bukan `.gitignore`. Aturan ini lokal dan tidak ikut commit. Clone baru tidak akan memperoleh arsip tersebut; aplikasi tidak memerlukannya saat runtime. DESIGN.md merujuk referensi lokal ini, sementara arsip lama dan gambar referensi existing tetap tersedia di repository.
- Catatan lama bahwa arsip tidak tersedia atau MCP tidak tersedia merujuk kondisi sesi audit saat catatan ditulis. Pemulihan pada checkpoint ini tidak mengubah hasil historis tersebut.

## Diagnosis exit Artisan

`vendor/nunomaduro/collision/src/Adapters/Laravel/Commands/TestCommand.php::phpunitArguments()` sudah menambahkan `--no-output`. Pemanggilan sebelumnya `php artisan test --no-output` meneruskan opsi itu dua kali. PHPUnit CLI Builder menandai opsi berulang dengan warning; semua test dapat PASS sementara proses tetap exit 1.

Verifikasi lokal menggunakan test isolasi yang sama dan `PAO_DISABLE=true` hanya untuk child process:

| Pemanggilan | Hasil | Exit |
| --- | --- | --- |
| Artisan dengan `--no-output` eksplisit | 1 PASS / 30 assertions | 1 |
| PHPUnit langsung dengan dua `--no-output` | 1 PASS / 30 assertions | 1 |
| `php artisan test --filter=TestingDatabaseIsolationTest` tanpa opsi duplikat | 1 PASS / 30 assertions | 0 |
| `php artisan test` tanpa opsi duplikat | 192 PASS / 2.880 assertions, 0 FAIL / SKIP | 0 |

Tidak ada patch vendor, perubahan dependency, pelemahan tes atau business logic. Untuk output tersanitasi gunakan runner existing `./scripts/api-test.ps1`; untuk Artisan jangan tambahkan `--no-output` lagi. Environment proses dikembalikan sesudah pemeriksaan.

## Bukti pengujian

| Pemeriksaan | Hasil | Exit |
| --- | --- | --- |
| `npm run check:fe` | PASS, diulang saat checkpoint | 0 |
| `npm run test:fe` | 26 PASS, 0 FAIL / SKIP, diulang saat checkpoint | 0 |
| `npm run build` | PASS, 18 modules; aset/font lokal di output ignored | 0 |
| Isolasi testing | 1 PASS / 30 assertions; SQLite `:memory:` untuk semua SQL connection, Redis nonaktif | 0 |
| `./scripts/api-test.ps1 -Scope Module -Module SeederTest` | 8 PASS / 56 assertions; bukti run sebelumnya dipakai karena source seeder/test tidak berubah | 0 |
| `./scripts/api-test.ps1 -Scope Regression` | 192 PASS / 2.880 assertions; bukti runner resmi sebelumnya | 0 |
| `php artisan test` | 192 PASS / 2.880 assertions, 105 method/template teramati; diulang setelah diagnosis | 0 |

Log tersanitasi lokal yang tidak masuk commit:

- Seeder: `storage/logs/api-testing/20261202-143609-12664-9b73a6dc.jsonl`.
- Runner regresi resmi: `storage/logs/api-testing/20261202-143756-24364-2e80f5ed.jsonl`.
- Artisan tanpa opsi duplikat: `storage/logs/api-testing/20261202-144820-12032-bf6581ea.jsonl`.

Child log fixture negatif sanitizer memang berisi FAIL/SKIP yang sengaja dipicu oleh tes logger; hasil parent regresi di atas PASS. Observasi 105 endpoint bukan klaim seluruh business rule atau alur FE telah diuji end-to-end.

## Keamanan dan kelengkapan

Source, dokumentasi, seeder dan fixture diperiksa kembali sebelum staging. Tidak ditemukan credential nyata, private key atau token layanan dalam calon checkpoint. Password literal pada tests adalah fixture sintetis; URL berisi `user:pass` pada tes safeUrl merupakan input negatif di domain `.test`, bukan credential nyata. Runtime tidak mengimpor fixture tes. Seluruh import relatif JS mengarah ke file yang tersedia.

Seeder mengambil password dari environment dan model melakukan hashing. `LocalKolPreviewSeeder` memanggil guard `OperationalAdminSeeder` sebelum akses datanya; guard menolak production, cached configuration dan target database yang tidak sesuai. Keduanya tidak dipanggil oleh DatabaseSeeder. Data preview lokal tidak boleh dipindahkan sebagai data production; guard seeder tidak membatalkan akun yang disalin secara manual dari database lain.

`.env`, credential, backup/dump, database, log, screenshot, browser profile, output build, dependencies dan Graphify tidak termasuk checkpoint. Tidak ada seeding development, migration, akses database production, push, merge atau deployment pada proses ini. Graphify tidak diperbarui karena tidak ada edit source kode selama checkpoint; indeks existing sebelumnya sudah mencakup FE/seeder.

## Manifest file checkpoint

```text
DESIGN.md
package.json
vite.config.js
database/seeders/LocalKolPreviewSeeder.php
database/seeders/OperationalAdminSeeder.php
design/REFERENCE_AUDIT.md
docs/frontend/CHECKPOINT.md
docs/frontend/FOUNDATION.md
docs/frontend/LOCAL_ADMIN.md
docs/frontend/PHASE1.md
public/activation/index.html
public/images/hai-icons.svg
resources/css/admin.css
resources/css/app.css
resources/css/member.css
resources/css/tokens.css
resources/js/api/client.js
resources/js/app.js
resources/js/auth/store.js
resources/js/components/data.js
resources/js/components/forms.js
resources/js/components/ui.js
resources/js/layouts/shells.js
resources/js/pages/activation.js
resources/js/pages/admin.js
resources/js/pages/login.js
resources/js/pages/member.js
resources/js/pages/missions.js
resources/js/pages/points.js
resources/js/pages/program.js
resources/js/pages/tracker.js
resources/js/routing/routes.js
resources/views/welcome.blade.php
tests/Feature/Api/LocalKolPreviewSeederTest.php
tests/Feature/Api/OperationalAdminSeederTest.php
tests/Feature/FrontendFoundationTest.php
tests/Frontend/auth-routing.test.mjs
tests/Frontend/browser-check.mjs
tests/Frontend/check-syntax.mjs
tests/Frontend/client.test.mjs
tests/Frontend/phase1-fixture.mjs
tests/Frontend/phase1.test.mjs
```

Browser/real device tidak diuji ulang pada checkpoint ini. SHA-256 file existing dibandingkan sebelum dan sesudah operasi Git untuk memastikan fitur/UI dan arsip lokal tidak berubah; normalisasi CRLF ke LF oleh Git pada Blade tidak mengubah perilaku.
