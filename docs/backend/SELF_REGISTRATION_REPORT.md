# Self-registration KOL HAI+ Phase 1

> Digantikan keputusan 3 Desember 2026: registrasi terbuka tanpa tautan/approval akun baru. Lihat [laporan terkini](OPEN_REGISTRATION_REPORT.md) dan [PRD aktif](../PRD_PHASE1.md). Seluruh uraian alur approval di bawah adalah arsip, bukan petunjuk operasi terbaru.

## Pembaruan kesiapan development lokal

Setelah persetujuan eksplisit pengguna pada 2 Desember 2026, migration `2026_12_02_000016_add_kol_self_registration` diterapkan pada database MySQL development lokal. Sebelum eksekusi diverifikasi `APP_ENV=local`, host loopback, database aktual sesuai konfigurasi, serta hanya migration tersebut yang pending. Eksekusi dan verifikasi exit 0: tabel/kolom baru tersedia, jumlah baris existing tetap sama, dan kolom baru seluruh enrollment legacy tetap null. Tidak ada reset, seed, atau akses production. Pernyataan bahwa database development belum disentuh pada laporan implementasi di bawah menggambarkan kondisi sebelum persetujuan ini.

Pemeriksaan Chrome pada `http://127.0.0.1:8000/#/register` berhasil: kolom tautan/kode pendaftaran tampil tanpa error pemuatan. Tes ulang tetap terisolasi: isolation 1 PASS/30 assertion, targeted 35 PASS/424 assertion, regresi `php artisan test` 227 PASS/3.299 assertion, dan `npm run test:fe:e2e` PASS (6 tahap, 4 viewport, onboarding sekali); seluruh command exit 0. Bukti E2E: `storage/app/testing/registration-e2e/a0230cf66882796c7eae5005da3ae3e6/report.json`. Sesi Admin pengguna pada database development tidak digunakan; approval/login/dashboard diuji dengan akun sintetis pada database E2E disposable. Taste Gate tidak dijalankan ulang; hasil OPEN sebelumnya tetap berlaku.

## Hasil implementasi sebelum penerapan lokal

Tanggal 2 Desember 2026. Branch `feat/kol-self-registration`, baseline `b7b8afd`. Pekerjaan melanjutkan checkpoint parsial tanpa mengulang audit. Tidak ada commit, push, merge, deploy, perubahan `.env`, instalasi dependency, atau akses database production/development.

**Status alur P0: LAYAK lanjut UAT lokal.** Registrasi–approval–login–dashboard sudah terbukti berjalan dengan API Laravel nyata dan seluruh regresi fungsional lulus. **Taste Gate: OPEN 23, exit 1**, sehingga tidak ada klaim seluruh checker visual lulus atau siap production.

## Alur yang diimplementasikan

1. Ops memilih program existing berstatus active, periode sesuai durasi program, expiry dan alasan. API menerbitkan tautan cohort terbatas, rahasianya tampil sekali. List hanya membawa metadata publik; pencabutan idempotent.
2. Calon KOL membuka tautan dari Login atau fragment URL. Token dibersihkan dari address bar, dikirim melalui POST dengan CSRF, dan ditukar menjadi grant sesi. Program/periode berasal dari server; expiry/revocation/program/durasi diperiksa lagi setelah lock saat submit.
3. KOL mengisi nama lengkap, email, HP, password dan konfirmasi, BB/TB awal serta consent terms/progress versi aktif. Email/HP dinormalisasi dan unique. Field tambahan seperti role/status/program/poin ditolak. Password memakai hashing model Laravel existing.
4. Akun inactive dan enrollment invited dibuat bersama pengukuran, consent dan audit dalam satu transaksi. UI/receipt menampilkan **Pending Approval**. Belum ada joined_at atau poin. Login dengan credential pending hanya membuka receipt; tidak membuat sesi auth atau akses program.
5. Ops approve melalui endpoint approval atau transitions existing. KOL dapat login tanpa invitation ulang. Bila consent dan agreement sudah memenuhi syarat, enrollment active, joined_at/onboarded_at dan onboarding ledger ditulis atomik. Nilai poin berasal dari aturan existing, memakai key unique per akun. Retry tidak menambah kredit atau mengubah joined_at.
6. Jika agreement pending atau consent berubah, akun approved dapat login untuk menyelesaikannya di profil. Middleware memblokir home/tracker/misi/poin sampai onboarding selesai. Acceptance agreement/consent dan penyelesaian onboarding bersifat atomik. Aktivitas setelah itu tetap mengikuti status/periode existing.
7. Pemilik membaca BB/TB di profil dan endpoint privat. Export mencakup data awal; delete_tracker dan retention men-null-kan BB/TB bersama penghapusan tracker. Admin API, CSV, ranking, audit, notifikasi dan logger tes tidak membawa pengukuran.

Invitation dan activation legacy tetap berjalan. Ops tidak membuat credential KOL; endpoint intake lama tetap 404. Tidak ada OTP/recovery atau pekerjaan Phase 2 baru.

Tautan cohort dapat dipakai beberapa calon KOL sampai expiry/revocation. Pembatasannya adalah possession tautan, program/periode server dan approval, bukan allowlist identitas atau verifikasi email/HP. Pembagian tautan kepada calon peserta tetap menjadi tugas Ops. Keputusan ini mengikuti permintaan tautan program/periode, tanpa menambahkan sistem verifikasi lain.

## Migration dan kompatibilitas

Migration baru: `database/migrations/2026_12_02_000016_add_kol_self_registration.php`.

- Tabel `registration_links`: BIGINT UNSIGNED PK/FK program, public UUID v4 lowercase NOT NULL UNIQUE dengan generator DB, token SHA-256 unique, periode, expiry, revocation dan created_at.
- Kolom nullable enrollment: `self_registered_at`, `initial_weight_kg DECIMAL(5,2)`, `initial_height_cm DECIMAL(5,2)`. Tidak mengubah migration lama, menghapus/rekey/backfill baris legacy, atau mengubah nilainya. Legacy tetap null.
- BB 20–350 kg dan TB 80–250 cm, maksimal dua desimal, adalah **validasi teknis Phase 1 yang ditetapkan pengguna; bukan standar kesehatan**. Kedua field disembunyikan dari serialisasi model, dan pembacaan memakai scope pemilik/consent.
- DDL MySQL tetap membutuhkan metadata lock pada tabel baru/yang diubah; durasi dan potensi antrean lock pada tabel production belum diukur. Rehearsal pada ukuran data representatif diperlukan sebelum penerapan. `down()` akan menghapus kolom/tabel baru dan datanya; rollback tersebut tidak dijalankan pada data aplikasi.
- Migration hanya diterapkan pada SQLite memory, SQLite file E2E disposable, dan instance MySQL disposable. Tidak ada `artisan migrate` terhadap database aplikasi biasa.

Perubahan API: delapan method/path baru, metadata `self_registered`/`onboarding_pending` pada daftar enrollment, dan bentuk respons login khusus pending. Klien harus membedakan receipt pending dari identitas Member. Detail payload, status dan rate limiter ada di [kontrak API](API_CONTRACT.md). Respons login akun active existing tetap memakai identitas publik seperti semula.

## Pengujian dan bukti

Sebelum mutasi, guard PHPUnit existing diperiksa dan `TestingDatabaseIsolationTest` dijalankan: **1 PASS, 30 assertion, exit 0**. Seluruh SQL connection suite Laravel menggunakan SQLite `:memory:`, DB_URL kosong, tanpa config cache/Redis. Guard existing tidak dilemahkan.

E2E menggunakan Laravel HTTP dan aset Vite nyata melalui PHP server loopback, tanpa mock API/interception. Harness baru menolak run di luar `storage/app/testing/registration-e2e/{random-id}`, memverifikasi marker/realpath dan `PRAGMA database_list` setiap SQL connection sebelum migrasi/fixture, serta menggunakan storage/cache/sesi disposable dan memblokir side effect eksternal. Akun, program dan policy E2E adalah data sintetis khusus tes, tidak ditanam ke database aplikasi.

MySQL memakai harness existing `scripts/phase2-mysql.ps1`, instance 8.4.3 loopback dengan datadir/schema/port/sentinel unik. Kedua worker harus terbukti menunggu lock InnoDB melalui performance_schema sebelum barrier dilepas. Server dimatikan oleh harness sesudah run; data tes lokal disimpan untuk inspeksi.

| Command | Hasil terverifikasi | Exit |
|---|---|---:|
| `php artisan test --filter=TestingDatabaseIsolationTest` | 1 PASS / 30 assertion | 0 |
| `php artisan test --filter='HaiSelfRegistrationTest\|HaiSelfRegistrationMigrationTest'` | 35 PASS / 424 assertion; 34 kasus API registrasi dan satu upgrade schema legacy | 0 |
| `php artisan test` | 227 PASS / 3.299 assertion; 0 FAIL/SKIP/INCOMPLETE; 112/112 method/template API teramati | 0 |
| `./scripts/phase2-mysql.ps1 -Filter RegistrationConcurrencyTest` | Run awal 4 PASS / 46 assertion | 0 |
| `./scripts/phase2-mysql.ps1` | 56 PASS / 581 assertion, 0 FAIL/SKIP; termasuk 5 tes concurrency registrasi | 0 |
| `npm run test:fe` | 28 PASS, 0 FAIL/SKIP | 0 |
| `npm run check:fe` | Syntax seluruh modul FE PASS | 0 |
| `npm run build` | Vite PASS, 20 modul; tidak ada dependency baru | 0 |
| `npm run test:fe:browser` | PASS, 51 responsive/state checks; fixture HTTP lokal untuk regresi legacy | 0 |
| `npm run test:fe:e2e -- --gate` | E2E nyata PASS: 6 tahap, 4 viewport, 5 SQL connection disposable, 12 mutasi FE memakai XSRF, keyboard, cross-site tanpa token ditolak, consoleErrors 0, onboarding sekali dan pengukuran presisi. Exit gabungan mengikuti gate yang belum lulus | 1 karena gate |
| Taste `gate.mjs --start <URL form lokal>` lalu `gate.mjs` (dijalankan harness) | Diaktifkan; hasil akhir `GATE: OPEN 23 (rounds used up)`, bukan PASS | 1 |
| `php vendor/bin/pint --test <seluruh PHP berubah>` | PASS | 0 |
| `git diff --check` | PASS | 0 |
| `graphify update . --no-cluster` lalu `graphify cluster-only . --no-label` | Refresh AST dan clustering lokal berhasil; tidak ada LLM/upload | 0 / 0 |

Hitungan antar-run tidak dijumlahkan sebagai tes unik. Logger route coverage mengukur pasangan method/template yang dipanggil, bukan seluruh branch, business rule atau HTTP concurrency MySQL. MySQL di atas adalah tes service/concurrency dan schema; E2E HTTP nyata menggunakan SQLite disposable.

Coverage baru mencakup batas BB/TB, tipe/array/desimal/exponent, password bytes/confirmation, consent usang/tidak tersedia, token malformed/expired/revoked, program/durasi/expiry invalid, strict payload allowlist, canonical/legacy duplicates, audit rollback, approval rollback, agreement/consent gating, owner/cross-account/role, private export setelah withdrawal, delete/retention, ranking/CSV/logger redaction, CSRF dan rate limits. Tes migration membangun schema sebelum 000016 dan memastikan row akun/enrollment/ledger beserta ID publik/numeriknya tidak berubah serta seluruh kolom baru null. Race lintas link/program sengaja melewati precheck duplicate pada kedua worker untuk menguji unique constraint. Onboarding simultan/replay tetap satu kredit.

Kegagalan yang diperbaiki selama pengerjaan: assertion kontrak daftar enrollment belum memuat metadata baru; handling token untuk navigasi hash dalam tab existing; validasi array password agar tidak mencapai strlen; sinkronisasi E2E/CDP; refresh agreement yang awalnya menutup panel legacy. Percobaan Node/Chrome di sandbox gagal EPERM/DevTools sebelum tes berjalan, lalu dijalankan di luar sandbox dengan approval. Tidak ada assertion keamanan yang dihapus atau test yang di-skip untuk menutupi kegagalan.

Satu assertion E2E CSRF awal juga diperbaiki setelah membaca middleware Laravel 13 terpasang: request `Sec-Fetch-Site: same-origin` boleh memakai origin verification, sehingga token invalid ditolak controller 403 dan bukan 419. Tes final memeriksa request cross-site tanpa token mendapat 419 serta seluruh 12 mutasi FE mengirim header X-XSRF-TOKEN. Middleware produksi tidak diubah atau dilemahkan.

Bukti akhir: `storage/app/testing/registration-e2e/59cbda5792d857ae325ef03b2ae83804/report.json`, `registration-{320,390,768,1440}.png`, `pending-approval.png`, `member-dashboard.png`, `taste-gate.txt` dan `server.log`. Server/Chrome sudah ditutup. Laporan berisi path API yang disanitasi dan boolean keberadaan header, tanpa nilai credential/token atau payload BB/TB. Log suite: `storage/logs/registration-isolation.txt`, `registration-targeted.txt`, `registration-regression.txt`, `registration-mysql-regression.txt`, `registration-browser-regression.txt`. Artefak runtime ignored.

## Visual, aksesibilitas dan Taste Gate

Anti-Slop DURING (session override), Taste Skill, Web Design Guidelines dan Ponytail full/review digunakan. MCP FigCraft `design/hai-plus.figcraft` tetap read-only; `dirty: false`, tanpa history mutation. Design read: ENERGY 1 / RHYTHM 1 / MOTION 1; shell Member existing maksimal 480px, Plus Jakarta Sans, cream/cokelat HAI+, satu kolom dan komponen form existing. Tidak ada aset baru atau redesign global.

Toast kanan bawah memakai live region, tombol tutup dan expiry 5/8 detik; dibersihkan saat logout. Form mempunyai label/autocomplete/inputmode, error inline dan fokus error, loading/disabled selama request, serta guard double-submit. Token tidak disimpan ke localStorage/sessionStorage dan tidak masuk query HTTP. Native validation dan API errors tidak dianggap keberhasilan.

Kontras dihitung dengan script Anti-Slop: ink `#422B23` pada cream `#FFF7EC` 12,34:1; primary `#823B22` pada putih 8,08:1; border control `#9B7B6B` pada putih 3,86:1 (melewati syarat non-text 3:1). Logo plus kuning dipertahankan sebagai identitas FigCraft; logo exempt dari persyaratan kontras teks WCAG. Tidak ada klaim audit aksesibilitas menyeluruh/real-device dari hasil ini.

Taste Gate telah **diaktifkan dan benar-benar dijalankan** pada URL form yang dilayani Laravel test. Hasil awal `GATE: FAIL 24 (round 1 of 3)`, child exit 1. Ini bukan Taste PASS. Gate memakai aturan situs marketing dan memperlakukan setiap child main sebagai section; banyak temuan bertentangan dengan scope aplikasi dan larangan redesign global. Tidak mengubah kit, menyembunyikan kontrol dari checker, menambah landing page/decorative assets, atau membuat waiver massal untuk mengubah hasil.

Setelah perbaikan kontras body/help, hasil akhir ronde 3 adalah **GATE: OPEN 23**, exit 1; tanpa waiver. Temuan terbuka: nav (1), CTA pada wordmark (1), kontras (2), hash-router link (1), focus CSS heuristic (2), moment (1), hero-screen (2), section-height (2), section-air (3), one-section (2), container-edges (5), container (1). Detail setiap selector tersimpan pada `.taste-skill/registration/.taste-skill/gate.json` dan log gate di artefak E2E.

Checker berulang juga mencapai limiter registrasi pada salah satu view dan melihat error 429. Temuan kontrasnya adalah logo plus (1,52:1; identitas logo) dan teks error 429 (5,71:1, melewati AA tetapi di bawah ambang body 7:1 checker). Rate limiter tidak dilonggarkan untuk checker. Sebagian hasil gate bukan pemeriksaan form normal pada semua view; 4 viewport form normal dibuktikan E2E terpisah. Temuan hash-link dan focus utility berasal dari heuristik file; navigasi/fokus kontrol benar-benar diuji browser.

Ada 9 WARN gate: assets, fold-card, copy-buttons, copy-actions, heading-scale, off-grid, skip-link, share-meta dan form-fields. Dipertahankan karena form bukan situs marketing: tanpa gambar/share hero, form panjang tumbuh mengikuti konten, copy/CTA Indonesia memakai tindakan nyata, heading/grid mengikuti shell HAI+, skip link existing diuji keyboard, dan field consent memakai nama berversi/nested yang diuji API. Tidak menambah dekorasi/section layar penuh untuk memenuhi heuristik tersebut.

Delivery Gate Anti-Slop untuk cakupan fitur ini:

- Hard gate PASS: tidak ada aset/statistik/akun contoh dalam runtime produk; semua kontrol baru memakai elemen native dan nama/label. Invalid/duplicate, loading, retry, approval/login/owner read/logout diuji browser; empat viewport tidak overflow. Ring fokus keyboard dan kontras AA teks/control di atas terbukti, dengan pengecualian logo yang dipertahankan sebagai identitas.
- Purpose gate PASS: warna/font mengikuti FigCraft; satu kolom dan spacing memisahkan identitas, pengukuran dan consent agar mudah diisi di ponsel. Shadow hanya pada toast untuk membedakan pesan sementara dari form; tidak menambah visual/animasi tanpa fungsi.
- Liveliness PASS: dials 1/1/1, identitas HAI+ dan satu CTA utama per form, whitespace sebagai pengelompokan data; konsisten dengan brief clean minimalis.
- Craftsmanship PASS pada alur P0: seluruh fungsi baru terhubung API nyata, double-submit dan error states diuji, backend/FE/regresi/MySQL lulus. Tidak mengubah hasil Taste checker menjadi PASS dan tidak mengklaim audit global seluruh aplikasi.

## File berubah dan review scope

- Backend baru: RegistrationController, SelfRegistration, RequireEnrollmentReady dan migration additive.
- Backend terhubung: ProgramMemberController, SessionController, AgreementController, MemberConsentController, MemberProgramController, PrivacyController, HaiMaintenance, ProgramMember model, AppServiceProvider dan routes/api.php.
- FE baru: pages/registration.js dan components/toast.js. Integrasi di app, routing, auth store, API client, forms, login/Admin/Member/program pages dan CSS existing.
- Tes: HaiSelfRegistrationTest, HaiSelfRegistrationMigrationTest, metadata contract HaiMemberCoverageTest, tiga suite intake lama yang sudah diubah pada checkpoint parsial, FE registration tests, browser fixture regression dan fixture, RegistrationConcurrencyTest/worker, serta harness Browser Application/prepare/router/verify dan registration-e2e.mjs. package.json menambah `test:fe:e2e`.
- Dokumentasi: kontrak API, provisional decisions, README, PHASE1, progress checkpoint dan laporan ini. .gitignore/.graphifyignore mengecualikan output/profil Taste yang dapat membawa token sintetis.

Review source/callers menelusuri kedua route approval, jalur aktivasi administratif, agreement/consent acceptance, all response/export selectors, retention, session guards dan legacy callers. Tidak ada bypass Member untuk status/poin/program atau raw pengukuran Ops yang ditemukan pada cakupan perubahan. Bukan audit ulang seluruh repo.

## Status dan batas

**LAYAK lanjut UAT lokal untuk alur P0 fungsional.** Registrasi sampai dashboard sudah berjalan, regresi BE/FE/build/browser lulus, migration legacy dan concurrency MySQL terbukti. **Belum layak dinyatakan siap production**: Taste Gate masih OPEN dan verifikasi lingkungan target bukan bagian pekerjaan lokal ini. Tidak ada blocker implementasi registrasi/approval/login yang tersisa.

Belum diuji: UAT PIC/real-device keyboard, load/throughput production, rehearsal migration pada ukuran tabel production, deployment/cookie/shared-cache infrastructure dan restore drill. Isi/URL kebijakan serta data program production harus tersedia sebelum penggunaan nyata; policy yang tidak dikonfigurasi membuat registrasi fail closed. Tautan adalah bearer link untuk cohort, sehingga Ops perlu membatasi distribusi dan mencabutnya bila bocor.

Tidak ada blocker keputusan bisnis BB/TB/lifecycle yang tertinggal dari checkpoint awal. Pemeriksaan Taste marketing tetap terbuka sebagaimana dicatat; tidak diubah menjadi PASS. Seluruh kegiatan tetap lokal.
