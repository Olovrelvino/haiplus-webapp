# Koreksi Day 1 dan kehadiran, 3 Desember 2026

Registrasi mandiri sebelumnya menyalin tanggal cohort sehingga peserta terlambat masuk langsung melihat Day 3. Periode cohort sekarang menjadi jendela penerimaan. Periode peserta mulai pada hari enrollment pertama selesai menurut timezone program dan berakhir setelah `duration_days - 1` hari. Persetujuan ulang dan login berikutnya tidak memulai periode ulang. Akun yang sebelumnya belum mendapat program mulai Day 1 ketika enrollment tersedia.

Home sebelumnya memakai hari kalender berjalan sebagai persentase selesai. Sekarang indikator memakai jumlah check-in dalam periode pribadi / durasi program, dua desimal. Untuk 90 hari: 0/90 = 0%, 3/90 = 3.33%, 90/90 = 100%, 89/90 = 98.89%. Hari tanpa check-in tetap menghabiskan hari program. Indikator tetap tampil setelah periode berakhir. Ukuran angka memakai token heading-3 agar dua desimal muat di lingkaran.

## Reset lokal yang sudah dijalankan

Environment efektif `local`, MySQL pada `127.0.0.1`, tanpa DB_URL override atau cached configuration. Tidak memakai database lokal untuk automated tests.

| Command | Hasil |
| --- | --- |
| `php artisan hai:reset-registration-days` | Preview: 2 enrollment terdampak |
| `php artisan hai:reset-registration-days --apply` | Reset: 2 enrollment |
| `php artisan hai:reset-registration-days` | Preview setelah reset: 0 enrollment |

Command hanya menyasar KOL/account/enrollment/program aktif, hasil registrasi mandiri, belum berakhir, dengan tanggal mulai sebelum tanggal joined lokal. Tanggal awal digeser ke hari eksekusi dan tanggal akhir mengikuti durasi program. Check-in, poin, joined_at, tracker dan identifier dipertahankan. Check-in sebelum periode baru tidak masuk persentase baru. Audit menyimpan tanggal sebelum/sesudah; seluruh perubahan dalam transaksi dan dibatalkan bila audit gagal. Row lock berlaku pada enrollment aktif hasil registrasi mandiri selama command berjalan. Tidak ada DDL, migration, rekey atau perubahan field JSON. Enrollment legacy, suspended, selesai dan periode yang sudah benar tidak direset.

## Verifikasi aktual

| Command | Hasil akhir |
| --- | --- |
| `php artisan test --filter=TestingDatabaseIsolationTest` | 1 PASS, 30 assertion; semua SQL connection SQLite memory |
| `./scripts/api-test.ps1 -Scope Module -Module HaiRegistrationDaysTest` | 4 PASS, 44 assertion, 0 FAIL/SKIP |
| `./scripts/api-test.ps1 -Scope Module -Module HaiSelfRegistrationTest` | 36 PASS, 390 assertion, 0 FAIL/SKIP |
| `php artisan test` | 238 PASS, 3.405 assertion, 0 FAIL/SKIP/INCOMPLETE, exit 0; 113/113 method/template teramati |
| `npm run test:fe` | 32 PASS, 0 FAIL/SKIP; dijalankan dengan eskalasi setelah sandbox memblokir spawn Node |
| `npm run build` | PASS, exit 0 |
| `npm run test:fe:browser -- --registration-days` | PASS, exit 0; 15 state pada 320/390/1440 px, check-in refresh, nilai/label progress, angka muat dalam ring, tanpa overflow atau console error |
| `git diff --check` untuk file perubahan | PASS |

Endpoint yang langsung diuji oleh modul terkait: GET `/api/registration/context`, POST `/api/registration`, POST `/api/login`, GET `/api/member/programs`, GET `/api/member/programs/{membership}/home`, serta POST `/api/admin/program-members`. Regresi existing juga menjalankan POST `/api/member/programs/{membership}/checkins`. Tidak menambah endpoint baru. Pengujian 90 hari mengisi fixture check-in terisolasi dan memeriksa API Home; tidak menjalankan waktu nyata 90 hari.

Tes baru mencakup reset dua akun, preview tanpa perubahan, pengulangan tanpa reset kedua, preservasi ledger/check-in, rollback ketika audit gagal, penundaan aktivasi, timezone lokal, akses guest/admin/pemilik lain, batas awal/akhir, future check-in, 90 kehadiran dan satu hari bolong. Tes registrasi existing ditambah assertion Day 1, tanggal pribadi dan enrollment tertunda.

Run awal tes akses lintas akun mendapat 403 karena akun pembanding belum menyetujui terms. Fixture diperbaiki agar melewati middleware terms; akses lintas pemilik kemudian teruji 404. Tidak mengubah authorization. Percobaan `php artisan test --no-output` mencatat semua tes PASS tetapi proses exit 1; hasil final di atas berasal dari `php artisan test` biasa dengan exit 0.

Browser penuh `npm run test:fe:browser` belum lulus: selector existing `.profile-logout button` tidak cocok dengan `.profile-session button`. Percobaan koreksi sementara mencapai kegagalan selector disclosure `Tambah berat badan` pada tracker; koreksi logout dikembalikan karena di luar scope. Pemeriksaan kehadiran diberi flag tersendiri dan lulus. Tidak mengklaim seluruh browser suite lulus. Chrome sempat gagal membuat DevToolsActivePort di sandbox; run eskalasi berhasil. Percobaan inspeksi melalui Tinker tertahan izin file history; inspeksi environment memakai Artisan about dan pembacaan konfigurasi nonrahasia.

Log API teredaksi: `storage/logs/api-testing/`. Bukti browser: `storage/app/testing/fe-foundation/attendance-report.json` dan `attendance-*-390.png`. PRD PDF dibaca melalui pdftotext lokal; keputusan pengguna terbaru dicatat pada PRD Phase 1 dan API contract.

## Review dan gate perubahan

Pemeriksaan source mencakup pemanggil SelfRegistration pada registrasi, login, consent, agreement dan pengelolaan enrollment Admin. Pemeriksaan Home mencakup pembatasan tanggal check-in dan constraint unik per peserta/tanggal. Reset mempertahankan ledger dan identitas. Tidak ada perubahan di luar area registrasi, periode peserta, indikator kehadiran, tes dan dokumentasi terkait.

- Hard Gate PASS untuk perubahan: angka bersumber dari API, tanpa aset/klaim buatan; browser memverifikasi tanpa overflow pada tiga lebar.
- Purpose Gate PASS: ring menyatakan kehadiran aktual; progress native memberi nilai serta label jumlah hadir dari total hari.
- Liveliness PASS untuk pemeliharaan: komposisi, palet dan identitas HAI+ existing dipertahankan; token font existing dipakai agar angka muat.
- Craftsmanship PASS untuk perubahan: API, transaksi reset, regresi dan browser kehadiran lulus. Gate ini tidak menyatakan seluruh UI existing lulus.

Graphify dipakai untuk orientasi, lalu source diverifikasi. Setelah perubahan dijalankan `graphify update . --no-cluster` dan `graphify cluster-only . --no-label`, tanpa LLM atau unggahan kode. Hasil: 1.585 node, 3.990 edge setelah clustering, 102 community; token LLM 0 input/0 output. `graph.json`, `GRAPH_REPORT.md` dan `graph.html` diperbarui. Source code saja; dokumen bukan bukti runtime dari graph.

File perubahan tugas ini:

- `app/Support/SelfRegistration.php`
- `app/Console/Commands/ResetRegistrationDays.php` (baru)
- `resources/js/pages/member.js`
- `resources/css/member.css`
- `tests/Feature/Api/HaiSelfRegistrationTest.php`
- `tests/Feature/Api/HaiRegistrationDaysTest.php` (baru)
- `tests/Frontend/phase1-fixture.mjs`
- `tests/Frontend/browser-check.mjs`
- `docs/PRD_PHASE1.md`
- `docs/backend/API_CONTRACT.md`
- `docs/backend/REGISTRATION_DAYS_FIX.md` (baru)

Working tree sudah memiliki perubahan sebelum tugas ini dan dipertahankan. Tidak memasang dependency, mengubah .env, melakukan commit, push atau deploy. Reset dijalankan pada database lokal saja; data server lain belum diubah.
