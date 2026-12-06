# Lanjutan MVP Phase 1, 3 Desember 2026

Branch `feat/kol-self-registration`; melanjutkan working tree existing tanpa reset, commit, push, merge atau deploy. Laporan ini memperbarui hasil checkpoint `OPEN_REGISTRATION_REPORT.md`, bukan audit ulang.

## Hasil dan alur

KOL membuka Login → Daftar Akun → mengisi identitas, password/konfirmasi, BB/TB dan consent berversi → akun langsung active → Login → dashboard. Invitation dan approval akun baru tidak diperlukan. Server tetap menentukan program/periode; tanpa cohort, login dan Profile tetap tersedia. Invitation akun legacy dipertahankan. Tidak ada perubahan lifecycle, rentang BB/TB, poin atau migration pada lanjutan ini.

Home, Tracker Aktivitas/Berat/Foto, Missions/detail/revisi, Rewards/ranking, Riwayat Poin, Profile dan menu Admin memakai API nyata. Untuk enrollment suspended/rejected/invited, UI memberi status akses program belum tersedia dan tidak mengirim request program yang akan ditolak; Profile tetap mengikuti izin akun. Error jaringan/server sungguhan tetap memiliki error/retry, tidak diubah menjadi data kosong.

Dashboard Admin sebelumnya menghitung halaman pertama (maksimal 25 baris), mencampur scope program, menyebut total check-in sebagai angka harian, dan belum memiliki tren aktual. Sekarang endpoint read-only `GET /api/admin/programs/{program}/dashboard` menghitung semua baris dalam program terpilih, empat KPI, tren check-in tujuh hari, maksimal lima misi jatuh tempo dan lima assignment submitted. Tidak membaca atau mengirim BB/TB. Definisi jendela tanggal/whitelist ada di API contract; tidak mengarang persentase, SLA atau data mockup.

Shortcut `/login` dan `/register` sekarang hanya menerima GET/HEAD. `Route::redirect` semula menerima semua method; POST shortcut kini 405 tanpa mengubah akun. POST registrasi tetap hanya pada API dengan CSRF/limiter/validasi existing. Tes terkait diselaraskan dengan method yang ditolak, bukan mengurangi pemeriksaan keamanan. Dua tes skenario policy nonaktif kini menetapkan konfigurasi secara eksplisit sehingga tidak bergantung pada `.env` lokal.

## Visual dan batasnya

MCP FigCraft membaca `design/hai-plus.figcraft` tanpa perubahan: Home 4884, Profile 5645 dan Admin 3052/4090/4364/4542/3902 sesuai inventaris `DESIGN.md`. Frame 3052 dirender dan dibandingkan dengan screenshot aplikasi. Shell, panel, Plus Jakarta Sans dan palet HAI+ existing dipertahankan; native meter memakai warna brand. Tren memakai jumlah aktual, bukan menyalin persentase contoh. Tidak ada redesign global atau aktivasi Phase 2.

Anti-Slop DURING, Ponytail full, Taste dan Web Design Guidelines digunakan. Kontrol memakai elemen native, state/loading/retry tersedia, tidak ada data produksi sintetis. Responsivitas/label/target/fokus diperiksa browser. Belum diklaim pixel-perfect atau lulus seluruh WCAG.

Taste Gate terakhir: **`GATE: FAIL 27 (round 1 of 3)`, exit 1**. Tiga pemanggilan mengulang hasil karena halaman tidak berubah; bukan tiga putaran perbaikan. Temuan: hero-fill, nav, cta, stagger, text-contrast tanda +, links navigasi hash, focus-ring, moment-none, hero-screen, section-height, section-air, one-section, container-edges, no-visual, off-grid dan container. Sebagian berupa aturan landing page pada form aplikasi, tetapi tidak semuanya diklaim false positive. Tidak ada waiver, perubahan kit atau bypass. Ini tetap kekurangan visual yang terbuka.

## Verifikasi yang benar-benar dijalankan

| Command | Hasil | Exit |
|---|---|---:|
| `php artisan test --filter=TestingDatabaseIsolationTest` | 1 PASS, 30 assertion; seluruh koneksi SQLite memory terverifikasi | 0 |
| `./scripts/api-test.ps1 -Scope Module -Module HaiOperationalDashboardTest` | 2 PASS, 33 assertion; guest/role/ID, empty, lebih dari 25 peserta, timezone/batas tanggal, scope dan whitelist privat | 0 |
| `./scripts/api-test.ps1 -Scope Module -Module HaiMvpApiTest` | 8 PASS, 223 assertion | 0 |
| `php artisan test` dengan proyeksi output logger ter-redaksi | **234 PASS, 3.355 assertion, 0 FAIL/SKIP/INCOMPLETE; 113/113 route method/template teramati** | 0 |
| `./scripts/api-test.ps1 -Scope MySql -Module RegistrationConcurrencyTest` | **5 PASS, 55 assertion**, MySQL disposable dengan dua worker | 0 |
| `./scripts/api-test.ps1 -Scope MySqlApi -Module HaiOperationalDashboardTest` | **2 PASS, 33 assertion**, HTTP Feature Test pada MySQL disposable | 0 |
| `npm run test:fe` | **28 PASS**, 0 FAIL/SKIP | 0 |
| `npm run check:fe` | Syntax PASS | 0 |
| `npm run build` | Vite PASS, 20 modul | 0 |
| `npm run test:fe:browser` | **51 responsive/state checks PASS**, ditambah assertion enrollment suspended/rejected/invited tanpa request program; fixture, bukan API Laravel | 0 |
| `npm run test:fe:e2e -- --populated` | **PASS**, enam tahap, empat viewport registrasi, API Laravel nyata dan lima koneksi SQLite file terisolasi | 0 |
| `npm run test:fe:e2e -- --no-program --gate` | E2E fungsional tanpa program **PASS**, empat tahap/viewport; Taste **FAIL 27** | 1 |
| Pint 10 file PHP terkait, lalu `--test` | PASS | 0 |
| `git diff --check` | PASS | 0 |
| `graphify update . --no-cluster`, `graphify cluster-only . --no-label` | Local AST, 1.561 node, 104 komunitas; tanpa upload/LLM | 0 |

Jumlah suite tidak dijumlahkan sebagai tes unik. Route teramati bukan coverage seluruh cabang. Root full regression log: `storage/logs/api-testing/20261203-013906-28984-2e110b28.jsonl`. MySQL/API instance/datadir/schema disposable dihentikan harness, bukan database development normal.

Kegagalan awal yang diselesaikan: fixture misi kekurangan field wajib; regresi menemukan method shortcut dan ketergantungan konfigurasi lokal; harness populated perlu membuka Kelola catatan sebelum foto privat serta kembali ke Profile sebelum logout dari detail misi. Tidak mengubah produk agar sesuai langkah test yang salah. Spawn EPERM tes Node diselesaikan melalui eksekusi berizin di luar sandbox. Suite akhir di tabel adalah hasil sesudah perbaikan.

## Bukti browser

- Populated: `storage/app/testing/registration-e2e/763a83481d5ae7765d1c27206f8b18a3/report.json`. Screenshot Home, Aktivitas, Berat, Foto/preview privat, empat detail misi, Rewards, Riwayat Poin, Profile, dashboard Admin, review dan ledger. Seluruh delapan menu Admin diperiksa terhadap selector error aktual `.data-state--error`; tidak ada exception JavaScript.
- Persistensi populated: akun baru active, joined, onboarding_count=1, BB/TB presisi dan audit tidak memuat nilainya. Browser review benar-benar menyetujui submission seeded melalui API; double-submit guard dipakai. Tidak ada approval registrasi akun baru.
- Tanpa program/gate: `storage/app/testing/registration-e2e/2e7fa2e0383f298106d7ed459b3266a2/report.json` dan `taste-gate.txt`; akun active, tanpa enrollment atau poin, baseline privat tersedia.
- MySQL concurrency: `storage/app/testing/mysql-phase2/0c0af8f5444440e79c07c07906a705cc/`; MySQL dashboard API: `storage/app/testing/mysql-phase2/8ccbb0d92ba641faaa51ebd6b3780364/`.

## File lanjutan

- Backend: `ParticipationController.php`, `routes/api.php`, `routes/web.php`.
- UI: `pages/admin.js`, `pages/program.js`, `pages/member.js`, `css/admin.css`.
- Tes: `HaiOperationalDashboardTest.php` baru; `HaiBackendCompletionTest.php`, `HaiClosedRegistrationTest.php`, `HaiMvpApiTest.php`, `FrontendFoundationTest.php`, `Frontend/browser-check.mjs`, `phase1-fixture.mjs`, `registration-e2e.mjs`, `Browser/prepare.php`, `Browser/verify.php`.
- Dokumen: API contract, checkpoint frontend dan laporan ini. Perubahan sebelum lanjutan tetap dipertahankan; inventory keseluruhan ada pada `git status --short`.

**Migration baru: tidak ada.** Migration additive 000016/000017 existing tidak diubah atau dijalankan ulang. `.env` dan data database biasa tidak diedit. Inspeksi read-only konfigurasi normal menemukan policy/cohort/fitur kini terisi; status kosong pada laporan sebelumnya bersifat historis. Tidak menganggap konfigurasi terisi sebagai persetujuan legal atau bukti kesiapan production.

**LAYAK untuk UAT lokal fungsional; TIDAK LAYAK dinyatakan siap production.** Taste masih gagal. Browser E2E memakai server/database disposable, bukan sesi akun nyata port 8000; sesi pengguna port 8000 belum diuji login langsung. Naskah legal final, perangkat fisik, load representatif serta deployment/backup/restore production belum diverifikasi. Seluruh proses tetap lokal.
