# Progres P0 self-registration KOL dan BB/TB awal

> Digantikan keputusan 3 Desember 2026: registrasi terbuka tanpa tautan/approval akun baru. Lihat [laporan terkini](OPEN_REGISTRATION_REPORT.md) dan [PRD aktif](../PRD_PHASE1.md). Seluruh uraian alur approval di bawah adalah arsip, bukan petunjuk operasi terbaru.

Pembaruan setelah keputusan pengguna 2 Desember 2026: alur pengganti sudah diimplementasikan, termasuk BB/TB privat, approval, login, privacy dan E2E dengan API Laravel nyata. **Status dan bukti terkini ada di [laporan implementasi final](SELF_REGISTRATION_REPORT.md).** Catatan di bawah adalah arsip checkpoint parsial sebelum keputusan tersebut; status TIDAK LAYAK dan gap di arsip ini tidak menggambarkan hasil implementasi final.

## Arsip checkpoint parsial

Tanggal 2 Desember 2026. Baseline terverifikasi `b7b8afd2f92bf53280735e94cea757755e289cfa`, branch `feat/kol-self-registration`, working tree awal bersih. Status: **TIDAK LAYAK lanjut tahap berikutnya**. Ini pekerjaan parsial lokal, belum merupakan implementasi self-registration.

## Keputusan bisnis yang dibutuhkan

PRD `design/reference/PRD_HAIapp.pdf`, audit Phase 1/2, kontrak backend, provisional decisions dan checkpoint FE telah ditinjau. Kontrak existing hanya mendefinisikan akun yang dibuat Ops dan invitation aktivasi sesudah approval. Permintaan terbaru mengganti cara membuat akun, tetapi belum menetapkan tiga hal berikut. Pertanyaan sudah diajukan kepada pengguna; belum ada jawaban pada saat laporan ini dibuat.

1. Pembatasan pendaftaran: link/kode terbatas atau allowlist email/HP; siapa menetapkan program dan periode yang sah sebelum pendaftaran. Jangan menerima program/periode bebas dari calon Member.
2. BB/TB: wajib atau opsional, presisi, rentang yang disahkan atau validasi angka positif tanpa batas klinis, serta apakah wajib consent `progress_data`. Validasi tracker berat existing `0.01..9999.99` merupakan kapasitas teknis penyimpanan tracker; bukan keputusan rentang bisnis BB/TB awal.
3. Lifecycle: apakah akun pending boleh login hanya ke status pendaftaran; apakah setelah approval masih ada completion/agreement sebelum `joined_at` dan kredit onboarding, atau approval langsung mengaktifkan. Jalur existing memberikan poin saat completion aktivasi, bukan saat approval. Agreement pending tetap harus diperhitungkan.

Tidak ada batas klinis, presisi, status baru, tanggal program, atau legal consent yang ditetapkan sendiri. Keputusan ini diperlukan oleh instruksi pengguna untuk melaporkan aturan yang belum ditentukan sebelum mengunci implementasi.

## Alur aktual setelah perubahan parsial

- `POST /api/admin/member-accounts` sudah dihapus, mengembalikan 404 untuk semua pemanggil. Controller pembuat akun dan form intake Ops juga dihapus.
- Ops masih dapat mengoreksi akun existing, membuat/mengelola enrollment existing dengan durasi program, approve, menerbitkan/mencabut invitation, dan mengelola agreement.
- Akun inactive existing tetap menyelesaikan invitation, password, consent berversi dan agreement melalui completion atomik. Lifecycle, `joined_at`, key onboarding sekali per akun, pemeriksaan owner dan role tidak diubah.
- Login/logout dan dashboard existing tetap memakai API. Tidak ada form atau endpoint self-registration, status pendaftaran baru, atau penyimpanan BB/TB awal.
- Risiko transisi: akun KOL baru belum memiliki jalur pembuatan akun. Jangan merilis workspace ini sebelum self-registration pengganti selesai dan diverifikasi.

## Cakupan file dan perubahan API

| File | Perubahan |
|---|---|
| `routes/api.php` | Menghapus POST intake Ops; PATCH akun existing tetap tersedia |
| `app/Http/Controllers/Api/ProgramMemberController.php` | Menghapus `storeAccount` dan import yang tidak dipakai |
| `resources/js/pages/admin.js` | Menghapus intake; tetap menyediakan form enrollment akun existing |
| `tests/Feature/Api/HaiOperationalCoverageTest.php` | Penolakan guest/Member/Ops dan preservasi identitas legacy |
| `tests/Feature/Api/HaiMvpApiTest.php` | Endpoint lama menolak payload elevasi tanpa menulis akun/audit |
| `tests/Feature/Api/HaiBackendCompletionTest.php` | Semua payload intake lama ditolak; tes aktivasi existing tetap berjalan |
| `tests/Frontend/browser-check.mjs` | Memastikan intake hilang; melanjutkan enrollment existing dan invitation |
| `tests/Frontend/phase1-fixture.mjs` | Menghapus respons sukses intake lama |
| `docs/backend/API_CONTRACT.md` | Kontrak transisi dan breaking change 404 |
| `docs/backend/PROVISIONAL_DECISIONS.md` | Menandai keputusan registrasi yang masih terbuka |
| `docs/frontend/PHASE1.md` | Inventory Admin terkini dan tautan progres |
| `README.md` | Menjelaskan transisi dan penutupan intake Ops; mengoreksi keterangan OTP/phone-change lama |
| `docs/backend/SELF_REGISTRATION_PROGRESS.md` | Laporan ini |

Breaking change lokal: pemanggil POST intake Ops lama mendapat 404. UI dan fixture pemanggilnya telah disesuaikan. Tidak ada migration baru atau migration lama yang diubah/dijalankan. Rencana migration additive BB/TB, null untuk legacy, belum dikunci sebelum keputusan presisi/consent. Belum ada lock schema baru; analisis lock MySQL harus disertakan saat migration konkret tersedia.

## Hasil pengujian aktual

Sebelum tes mutasi, `phpunit.xml`, `tests/TestCase.php` dan `TestingDatabaseIsolationTest` diperiksa. Test mode dipaksa, DB_URL kosong, semua SQL connection dipetakan ke SQLite `:memory:`, tidak ada config cache dan Redis dinonaktifkan. Tidak ada koneksi production, migration atau seeding database development.

| Command aktual | Hasil | Exit |
|---|---|---:|
| `php artisan test --filter=TestingDatabaseIsolationTest` | 1 PASS, 30 assertion | 0 |
| `php artisan test --filter='HaiOperationalCoverageTest\|HaiMvpApiTest\|HaiBackendCompletionTest'` | 47 PASS, 672 assertion; 0 FAIL/SKIP | 0 |
| `php artisan test` | 192 PASS, 2.865 assertion; 0 FAIL/SKIP/INCOMPLETE; 104/104 method/template API existing teramati | 0 |
| `npm run test:fe` | 26 PASS, 0 FAIL/SKIP | 0 |
| `npm run check:fe` | Syntax seluruh modul FE PASS | 0 |
| `npm run build` | Vite build PASS, 18 modul | 0 |
| `npm run test:fe:browser` di sandbox | Gagal sebelum browser tersedia: `DevToolsActivePort` tidak dibuat | 1 |
| `npm run test:fe:browser` di luar sandbox setelah approval | PASS, 51 responsive/state checks, consoleErrors kosong; fixture HTTP lokal | 0 |
| `git diff --check` | PASS | 0 |
| `graphify update . --no-cluster` | Local AST update, 1.420 node, tanpa LLM | 0 |
| `graphify cluster-only . --no-label` | 102 komunitas; graph/report/HTML diperbarui | 0 |
| `node .agents/skills/design-taste-frontend/scripts/gate.mjs` | `GATE: OFF (no build active)` | 0 |

Hitungan suite tidak dijumlahkan sebagai tes unik. Dibanding baseline, 15 assertion intake sukses lama diganti dengan assertion penolakan; tidak ada test yang di-skip. Suite keamanan lain tetap dijalankan. 104/104 adalah route existing yang dipanggil, bukan bukti self-registration, seluruh branch, atau concurrency MySQL.

Output ringkas run tersimpan lokal pada `storage/logs/self-registration-targeted.txt`, `storage/logs/self-registration-regression.txt` dan `storage/logs/self-registration-browser.txt`. Laporan browser: `storage/app/testing/fe-foundation/browser-report.json`. Semua artefak runtime tersebut ignored.

## Review dan pemeriksaan visual

Anti-Slop DURING (session override), Ponytail full, Laravel API Testing, Taste Skill, Web Design Guidelines dan Ponytail Review diterapkan pada cakupan parsial. Design read: shell HAI+ existing, Plus Jakarta Sans dan palet cream/cokelat, ENERGY 1 / RHYTHM 1 / MOTION 1. Tidak ada redesign, aset baru, dependency atau copy pemasaran baru.

MCP FigCraft membuka `design/hai-plus.figcraft` sebagai referensi read-only; node Login 2742 dibaca dan screenshot ditinjau. File tetap `dirty: false`, tidak disimpan atau dimutasi. Rujukan utama visual tetap `DESIGN.md`.

Browser click-through aktual mencakup ketiadaan intake baru, enrollment akun existing, invitation sekali tampil, salin/sembunyikan link, login/logout, guard role, loading/error/retry, keyboard dan text zoom. Harness menguji 51 view/state checks, termasuk viewport 320/390/768/1440. Web Interface Guidelines direview pada perubahan form Admin: field berlabel dan form mutation existing dipakai ulang; tidak ada temuan baru pada penghapusan intake ini.

Anti-Slop gate hanya untuk perubahan parsial: hard-gate PASS (kontrol intake dihapus, alur existing diperiksa browser); purpose PASS (sistem visual existing dipertahankan); liveliness PASS untuk cakupan existing (dials di atas, tanpa komposisi baru); craftsmanship PASS untuk penghapusan intake (BE/FE/build/browser terverifikasi). Ini tidak menyatakan form registrasi baru lulus. Taste gate OFF karena belum ada build halaman registrasi yang diaktifkan; tidak diklaim Taste PASS.

Review source/callers tidak menemukan pemanggil production `storeAccount` yang tertinggal. Caller POST intake UI dan fixture sudah dihapus. Enrollment, invitation, policy, otorisasi dan implementasi privasi tetap existing. Blocker produk tetap ketiadaan alur pengganti.

## Belum diimplementasikan atau diuji

Registrasi sukses/gagal, validasi BB/TB, atomic rollback registrasi, allowlist payload registrasi, duplikasi/concurrency registrasi, approval akun self-registration, akses status pending, onboarding jalur baru, additive migration dan null legacy BB/TB, larangan kebocoran BB/TB, integrasi BB/TB ke export/delete/retention, serta browser E2E terhadap API Laravel lokal nyata semuanya **belum tersedia/belum diuji**. Browser PASS di atas hanya menggunakan fixture; tidak boleh dijadikan bukti E2E API nyata.

MySQL concurrency/DDL locks, production environment dan real-device keyboard belum diuji pada pekerjaan ini. Tidak ada commit, push, merge, deploy, OTP/recovery baru, Phase 2, perubahan .env, atau akses database production. Langkah berikutnya: terima tiga keputusan bisnis di atas, implementasikan alur lengkap dengan migration additive dan privacy, lalu ulangi targeted/regression/build/browser dengan API lokal terisolasi.
