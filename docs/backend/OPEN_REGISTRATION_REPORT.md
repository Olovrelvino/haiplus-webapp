# HAI+ registrasi terbuka: hasil development lokal

> Pembaruan lanjutan 3 Desember: [laporan MVP terbaru](PHASE1_MVP_FOLLOWUP.md). Backend 234 PASS; dashboard agregat dan E2E populated selesai. Konfigurasi lokal kini terisi; blocker konfigurasi dan angka tes/gate dalam checkpoint di bawah adalah kondisi historis.

Tanggal 3 Desember 2026. Branch `feat/kol-self-registration`, baseline `b7b8afd`. Melanjutkan perubahan checkpoint; tidak mengulang audit, mereset tree atau mengubah migration lama. Keputusan pengguna terbaru menggantikan tautan Admin dan approval akun baru. Acuan aktif: [PRD Phase 1](../PRD_PHASE1.md) dan [API contract](API_CONTRACT.md).

**LAYAK untuk UAT lokal dengan konfigurasi lengkap/demo terisolasi. TIDAK LAYAK dinyatakan siap production.** Alur registrasi–login–dashboard dan akses Admin sudah teruji dengan API Laravel nyata. Port 8000 masih membutuhkan versi/URL policy dan konfigurasi cohort/fitur; Taste Gate OPEN 24, exit 1. Tidak ada commit, push, merge atau deploy.

## Alur aktual

1. Login menyediakan **Daftar Akun**. Form langsung memuat kebijakan dari API, tanpa tautan, kode, invitation, OTP atau approval akun.
2. KOL mengisi identitas, email/HP unik, password/konfirmasi, BB 20–350 kg, TB 80–250 cm dan consent berversi. Maksimal dua desimal; rentang adalah validasi teknis, bukan standar kesehatan.
3. POST registration memakai CSRF, limiter, strict allowlist, normalisasi, password hash, constraint unik dan transaksi. Akun langsung member/active. KOL diarahkan ke Login, belum mempunyai sesi Member sebelum login.
4. Cohort hanya dari konfigurasi server: UUID program active dan periode valid/current dengan durasi inklusif sesuai program. Enrollment dan baseline/joined_at/onboarding dibuat atomik. Kredit onboarding tetap sekali per akun dengan aturan existing; Member tidak menentukan status/role/program/tanggal/poin.
5. Tanpa cohort, registrasi dan login tetap berhasil. Dashboard memberi status belum ada program; profil dan hak data tersedia. Login berikutnya mencoba enrollment kembali. GET daftar program tidak membuat enrollment. Suspensi/penolakan enrollment tidak dibatalkan login.
6. Admin melihat akun baru pada **Seluruh akun KOL**, termasuk akun tanpa program, serta enrollment pada daftar existing. Admin tetap mengelola misi, review, periode/status peserta, partisipasi dan poin. Alur legacy tetap mempertahankan approval enrollment/invitation; tidak berlaku sebagai syarat akun baru.
7. Baseline tampil privat pada Tracker Berat dan Profile. Tanpa enrollment, baseline ditampung per akun; saat enrollment pertama, dipindah ke enrollment lalu penampungan dikosongkan dalam transaksi yang sama. Tidak otomatis disalin ke program berikutnya.
8. Baseline tidak masuk daftar Ops, CSV, ranking, audit, log atau notifikasi. Export/delete_tracker/retention enrollment existing tetap mencakup baseline. Penampungan tanpa program mempunyai read/export JSON/delete pemilik dan retention dari tanggal registrasi.

Home, tracker berat/aktivitas/foto, Missions, Rewards/Ranking, ledger dan Profile memakai API nyata. Data kosong tetap kosong dengan penjelasan; misi akun baru mengikuti assignment Admin, tidak disalin dari akun demo. Semua mutationForm memakai toast kanan bawah secara default, loading, error inline, double-submit guard serta konfirmasi pada tindakan hapus. Tidak ada aktivasi fitur Phase 2 atau redesign global.

## Migration dan database

- `2026_12_02_000016_add_kol_self_registration.php` dipertahankan dari pekerjaan sebelumnya. Kolom enrollment nullable dan baseline legacy tidak diubah. Tabel tautan lama tetap disimpan, tetapi endpoint dan grant tautan dihentikan.
- `2026_12_03_000017_add_open_kol_registrations.php` adalah migration additive baru: tabel `kol_registrations`, PK/FK bigint unsigned, public UUID v4 default/unique/not-null, unique user, nullable unique enrollment FK, BB/TB DECIMAL(5,2) nullable dan created_at. Tidak ada backfill/rekey/update baris lama.
- Migration baru diterapkan **hanya** pada MySQL development lokal setelah memverifikasi APP_ENV local, host loopback, tanpa DB URL, database aktual sesuai konfigurasi, tepat satu migration pending dan tabel target belum ada. Exit 0; migration tercatat, tabel baru kosong, jumlah baris users/programs/program_members/point_transactions tidak berubah. Tidak ada reset/seed database normal.
- Tes Laravel memakai SQLite memory dengan guards sebelum provider boot; isolation 1 PASS/30 assertion. Browser memakai SQLite file disposable, marker/path guard, seluruh lima SQL connection terikat file itu, storage/session/cache terpisah dan side effect eksternal diblokir. MySQL memakai instance/datadir/schema disposable loopback, bukan service development.
- DDL tabel baru tetap membutuhkan metadata lock pada referensi FK. Waktu/lock ukuran production dan backup/restore belum direhearsal. Down migration akan menghapus penampungan baseline; bukan rollback rutin setelah ada data.

## Hasil eksekusi

| Command | Hasil akhir | Exit |
|---|---|---:|
| `php artisan test --filter=TestingDatabaseIsolationTest` | 1 PASS, 30 assertion; guards tetap aktif | 0 |
| `./scripts/api-test.ps1 -Scope Module -Module HaiSelfRegistrationTest` | 36 PASS, 384 assertion, 0 FAIL/SKIP | 0 |
| `./scripts/api-test.ps1 -Scope Module -Module HaiPhaseOneDemoTest` | 2 PASS, 27 assertion; data seed, API Phase 1, review dan penolakan overwrite existing | 0 |
| `php artisan test` (output diringkas dari logger ter-redaksi) | **231 PASS, 3.300 assertion**, 0 FAIL/SKIP/INCOMPLETE; 110/110 pasangan method/template API teramati | 0 |
| `./scripts/api-test.ps1 -Scope MySql -Module RegistrationConcurrencyTest` | 5 PASS, 55 assertion | 0 |
| `./scripts/api-test.ps1 -Scope MySql` | **56 PASS, 580 assertion**, 0 FAIL/SKIP; instance dihentikan setelah run | 0 |
| `npm run test:fe` | 28 PASS, 0 FAIL/SKIP | 0 |
| `npm run check:fe` | Syntax JS PASS | 0 |
| `npm run build` | Vite PASS, 20 modul | 0 |
| `npm run test:fe:browser` | 51 responsive/state checks, fixture; bukan bukti API nyata | 0 |
| `npm run test:fe:e2e` | API nyata, 5 tahap, 4 viewport, persistensi/onboarding/privacy PASS | 0 |
| `npm run test:fe:e2e -- --no-program` | API nyata, 4 tahap, 4 viewport; akun active, tanpa enrollment/poin, baseline privat tersedia | 0 |
| `npm run test:fe:e2e -- --gate` | Fungsional API nyata PASS; **Taste OPEN 24**, tiga putaran, tanpa waiver/bypass | 1 |
| Bootstrap `tests/Browser/prepare.php --demo` pada folder disposable baru | Seed file SQLite terverifikasi, lima koneksi, tanpa database normal | 0 |
| Pint dengan daftar 19 file PHP terkait (`--test`) | PASS | 0 |
| `git diff --check` | PASS | 0 |
| `graphify update . --no-cluster`, `graphify cluster-only . --no-label` | Local AST, 1.540 node, 97 komunitas, tanpa LLM/upload | 0 |

Hitungan suite tidak dijumlahkan sebagai tes unik. 110/110 adalah observasi route, bukan seluruh branch. MySQL concurrency menguji service/controller dengan dua proses dan lock InnoDB nyata; tidak diklaim sebagai seluruh HTTP suite MySQL. Log subprocess gagal/skip sintetis milik tes redaction logger merupakan skenario yang memang diuji, bukan kegagalan suite induk.

Kegagalan sementara telah diperbaiki: metadata paginator Laravel memuat `current_page_url`; harness harus mengenali label aksesibilitas tombol `+ Tambah`; seed tidak boleh membuat dua kredit weekly_reflection pada minggu yang sama. Standar dan assertion keamanan tidak dilonggarkan. EPERM spawn browser tanpa-program diselesaikan melalui eksekusi berizin di luar sandbox; database tetap disposable. Pint `--dirty` gagal membaca folder skill read-only, lalu diganti cakupan file eksplisit yang lulus.

## Bukti E2E dan visual

- Program aktif: `storage/app/testing/registration-e2e/8af8671a492d5ce3dad80e48a58a6be5/report.json`.
- Tanpa program: `storage/app/testing/registration-e2e/f94489d65aa0aad7e742dfc131a80b86/report.json`.
- Run akhir dengan gate: `storage/app/testing/registration-e2e/8472d9e55c9f2e9a3b4679dbc1e391e6/report.json`, screenshot `registration-320/390/768/1440.png`, dashboard, tracker, missions, rewards, ledger, profile privat dan daftar akun Admin, serta `taste-gate.txt`.
- MySQL lengkap: `storage/app/testing/mysql-phase2/bcf24c64185842969287a13faa1a4f31/`.
- Log regresi ter-redaksi: `storage/logs/api-testing/20261202-173817-3744-0fc791db.jsonl`. Timestamp UTC malam 2 Desember adalah tanggal 3 Desember WIB.

Browser membuktikan validasi BB/password, konflik identitas server, satu request saat double-submit, redirect Login, sesi Member tanpa approval, check-in, create/edit/delete berat, aktivitas, baseline privat, view foto/misi/ranking/ledger, seluruh delapan menu Admin, akun baru terlihat tanpa BB/TB, CSRF header seluruh mutasi, logout dan zero console exception. Jalur foto/misi populated dan review diuji melalui Laravel Feature Test dengan seed; E2E browser memakai empty state foto/misi akun baru.

Anti-Slop DURING, Taste, Web Design Guidelines dan review source/callers diterapkan. UI memakai shell/components HAI+, Plus Jakarta Sans dan palet existing; gradient Home dipertahankan. Screenshot form 390 ditinjau langsung, serta overflow/label/tap/focus diperiksa browser. MCP FigCraft `design/hai-plus.figcraft` hanya dibaca; inspeksi akhir dirty false, undo kosong. Tidak ada aset baru atau modifikasi design file.

Taste OPEN 24 mencakup tuntutan hero/nav/moment/section-height/container landing page, navigasi hash SPA, fokus CSS dan kontras tanda + brand. Tidak ada klaim seluruhnya false positive, seluruh WCAG terpenuhi, atau Taste PASS. Permintaan mempertahankan shell aplikasi tanpa redesign global tetap dipatuhi. Anti-Slop: form punya tujuan nyata, semua aksi terkait API, state/loading/error/empty tersedia, tanpa angka produksi rekaan. Hasil visual tetap bersyarat karena gate terbuka.

## File yang berubah

Perubahan alur terbaru: `RegistrationController`, `SelfRegistration`, `SessionController`, `User`, `ProgramMemberController`, `MemberProgramController`, `HaiMaintenance`, `config/hai.php`, `routes/api.php`; migration 000017; `PhaseOneDemoSeeder`; `.env.example`; JS registration/login/admin/member/program/tracker/app/routes/auth-store dan default toast forms; API contract, PRD, provisional decisions, checkpoint FE dan README; `HaiSelfRegistrationTest`, `HaiPhaseOneDemoTest`, migration test, MySQL registration/worker, Browser Application/prepare/verify, FE registration/E2E/fixture; script demo.

Perubahan checkpoint sebelumnya tetap dipertahankan: migration 000016, private measurement casts/hiding, agreement/consent completion, RequireEnrollmentReady, PrivacyController export, CSRF client, toast component/CSS, penutupan intake Admin, tes legacy yang terdampak, browser harness/fixture dan ignore artefak. Inventory aktual dapat diperiksa dengan `git status --short`; file baru masih untracked sesuai larangan commit. Tidak ada refactor besar, dependency baru atau perubahan `.env`.

## Blocker dan batas kelayakan

1. Inspeksi konfigurasi normal port 8000: terms/progress/leaderboard policy belum berisi versi/URL; cohort registrasi kosong, check-in nonaktif, ranking belum dikonfigurasi. Tanpa legal policy, registrasi fail-closed 503 dengan pesan yang jelas. Versi/URL terms dan privacy sudah diminta kepada pengguna; belum diterima saat laporan ini ditulis. Tidak dibuat policy legal rekaan atau data dummy pada database normal.
2. Demo lengkap tersedia melalui [script demo terisolasi](PHASE1_DEMO.md), dengan password khusus yang dimasukkan pengguna. Preparation/seed telah dijalankan pada SQLite file disposable; prompt interaktif/akses manual pengguna ke port demo belum diperiksa. Port 8000 tidak digunakan untuk pengujian mutasi.
3. Percobaan screenshot guest port 8000 tidak menghasilkan DOM/screenshot yang dapat diverifikasi (launcher/sandbox); tidak diklaim sebagai bukti browser port 8000. Bukti browser fungsional berasal dari API loopback disposable di atas.
4. Taste Gate OPEN, kebijakan legal/kalender cohort production, HTTPS/session/cache deployment, perangkat fisik, load representatif dan backup/restore masih perlu diselesaikan sebelum rilis. Deadline tujuh hari tidak menjadi bukti kesiapan.

Tidak ada sentuhan database production, perubahan data nyata, OTP/recovery, Phase 2 baru, commit/push/merge atau deploy.
