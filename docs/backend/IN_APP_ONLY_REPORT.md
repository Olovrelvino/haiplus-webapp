# Notifikasi HAI+ hanya in-app

1 Desember 2026. Keputusan pengguna menetapkan `in_app` sebagai satu-satunya channel untuk seluruh notifikasi dan reminder. Implementasi inbox existing dipertahankan. PRD lokal dibaca pada §4.2, §9.11 dan §10.1–10.3; keputusan ini menggantikan opsi channel tambahan pada draft PRD dan keputusan D19 sebelumnya.

## Perilaku dan kompatibilitas

- Sender tetap menyimpan `in_app`/`delivered` secara sinkron dalam transaksi domain. Event status misi, reward dan referral tetap memakai caller yang sama. Tidak ada pengiriman jaringan atau keharusan nomor/HP verified.
- Inbox, unread count, filter, read/unread, UUID v4, pagination, ownership, role authorization, payload allowlist, CSRF, named rate limits, transaksi, lock dan event uniqueness tetap berlaku.
- Reminder check-in dan mission tetap melalui `hai:phase2-tick`, setiap 15 menit dengan `withoutOverlapping(10)`. Default check-in pukul 18 lokal program, window mission 24 jam, opt-in, terms program, status/periode enrollment, pengecekan check-in serta status/deadline misi dipertahankan. Hasilnya masuk inbox member.
- Preferensi menyimpan `checkin_reminders`, `mission_reminders` dan `reminder_hour`. PATCH boleh menghilangkan `channel` atau mengirim `in_app`; channel lain menghasilkan 422. Respons `channel: in_app` dan `channel_consented: false` dipertahankan untuk frontend. Input boolean `channel_consented` diabaikan dan tidak disimpan; tidak ada consent khusus channel lagi.
- GET `/api/member/message-deliveries` dan `/api/admin/message-deliveries` tetap menjadi arsip metadata baca dengan pagination/filter/field allowlist dan scope akses existing. Metadata channel historis tidak berarti channel itu masih didukung. Tidak ada enqueue, dispatch atau retry.
- `hai:maintenance` tetap setiap menit untuk privasi, file dan retensi, termasuk pembersihan HP invitation expired. Tidak lagi membaca antrean untuk mengirim atau melakukan retry/pembersihan payload delivery runtime.

## Komponen eksternal yang dihilangkan

`MessageOutbox` beserta enqueue/dispatch, retry lima kali/interval lima menit, kuota pesan eksternal per hari, pemeriksaan kelayakan provider, `MessageProvider`, `UnconfiguredMessageProvider`, binding provider dan contoh `HAI_ACTIVATION_CHANNEL` dihapus. Cabang SMS/WhatsApp dan consent channel di sender/controller dihapus. Test adapter/dispatch lama diganti dengan pengujian perilaku in-app dan arsip.

Tabel `outbound_messages` dipertahankan sebagai arsip, tanpa writer/delivery runtime. Migrasi historis dan fixture upgrade yang menyebut SMS/WhatsApp tetap ada untuk membuktikan penanganan data lama. Tidak ada dependency baru; composer.json/lock, konfigurasi service framework umum dan `.env` aktif tidak diubah.

## Migrasi dan penerapan

Forward migration `2026_12_01_000015_use_in_app_notifications_only.php` membatalkan status outbox pending/failed/blocked_provider dan menghapus seluruh encrypted payload, termasuk pada pesan terminal. ID, status terminal, attempts dan waktu historis dipertahankan. Kolom `notification_preferences.channel` dan `channel_consented_at` dihapus; opt-in, jam, inbox, ID dan event key tidak diubah. Tidak ada konversi riwayat eksternal menjadi notifikasi inbox baru.

UPDATE mengambil row lock; ALTER TABLE mengambil metadata lock MySQL dan DDL tidak sepenuhnya transaksional. Saat penerapan target, hentikan proses delivery/scheduler kode lama, buat backup dan lakukan rehearsal upgrade, lalu gunakan migrasi serta kode baru sebelum menjalankan scheduler kembali. Down menolak memulihkan payload/consent yang sudah dibersihkan; rollback ke kode delivery lama tidak didukung. Migrasi hanya dijalankan pada SQLite memory dan MySQL disposable dalam sesi ini, bukan database aktif.

## Pengujian aktual

### Validasi lokal 2 Desember 2026

Fixture upgrade pada `HaiInAppOnlyMigrationTest` memakai preferensi SMS, WhatsApp dan in-app serta payload terenkripsi Laravel untuk seluruh status delivery historis. Tes memverifikasi pembatalan delivery aktif, penghapusan payload dan kolom channel, serta preservasi inbox, UUID, preferensi reminder, saldo dan deduplikasi. `down()` harus menolak rollback. Snapshot fixture di tabel sementara dipakai untuk memulihkan nilai lama, dibandingkan persis, lalu upgrade diterapkan kembali. Ini pengujian pemulihan fixture lokal, bukan rehearsal backup/restore operasional.

Risiko untuk deployment mendatang: penghapusan payload dan consent channel bersifat permanen; `migrate:rollback` berhenti pada migration ini. UPDATE seluruh payload dapat menahan row lock dan menghasilkan beban undo/redo besar. ALTER TABLE membutuhkan metadata lock; transaksi UPDATE telah commit sebelum DDL, sehingga kegagalan ALTER dapat meninggalkan upgrade parsial. Uji durasi dan kapasitas pada ukuran data target sebelum deployment. Hentikan writer/delivery kode lama dan koordinasikan versi aplikasi dengan schema; kode lama yang membaca kolom channel tidak kompatibel. Recovery data historis memerlukan backup sebelum migrasi beserta kunci enkripsi yang sesuai, atau perbaikan maju yang ditinjau. Validasi staging/production dan backup/restore operasional berada di luar scope pengujian lokal ini.

Seluruh pengujian database memakai SQLite `:memory:` atau instance MySQL disposable dari `scripts/phase2-mysql.ps1`. Harness memverifikasi sentinel, datadir, UUID server, schema dan port loopback ephemeral sebelum write. Tidak ada migrasi atau test pada database development.

Hasil akhir 2 Desember: `./scripts/api-test.ps1 -Scope Regression` lulus 183 tes/2.816 assertions; `-Scope MySqlApi` lulus 162 tes/2.600 assertions; `-Scope MySql` lulus 51 tes/525 assertions. Ketiganya 0 gagal, skip dan incomplete. `php artisan test` juga lulus 183 tes/2.816 assertions. Pint pada controller sesi dan kedua file tes lulus. Instance MySQL disposable dihentikan oleh harness setelah pengujian. API suites masing-masing mengamati 105/105 pasangan method/template; concurrency bukan HTTP coverage.

Tes `test_login_destroys_persisted_session_and_rejects_old_cookie` lulus untuk Member KOL dan Admin Operational pada SQLite memory serta MySQL disposable. Request memakai cookie credentials dan database session handler. Tes membuktikan row sesi sebelum login terhapus, sesi baru tersimpan, replay cookie lama mendapat 401, token CSRF lama ditolak pada sesi baru, dan logout menghapus sesi login. Replay cookie sesi yang sudah logout juga mendapat 401. Guard dan session store dibuat ulang saat replay agar autentikasi tidak terbawa dari memory test client. Backend login memakai Laravel `regenerate(true)` dan mempertahankan kontrak respons.

Percobaan pertama runner regression gagal pada assertion jumlah file log dalam self-test logger: suite lain membuat log saat suite berjalan bersamaan. Runner regression diulang dan lulus; assertion maupun kode logger tidak diubah. Percobaan awal tes replay mengharapkan 419 pada logout anonim, tetapi middleware auth memang mengembalikan 401 terlebih dahulu; ekspektasi diperbaiki sesuai kontrak. Bukti final berupa log tersanitasi di `storage/app/testing/{regression-local-final,mysql-api-local-final,mysql-concurrency-local-final,artisan-local-final}.log` dan JSONL di `storage/logs/api-testing/`.

### Hasil historis 1 Desember 2026

| Command | Hasil akhir | Assertions | Durasi suite |
|---|---|---:|---:|
| `php artisan test --filter=TestingDatabaseIsolationTest` | 1 PASS, exit 0 | 30 | 0,62 detik |
| `./scripts/api-test.ps1 -Scope Module -Module HaiNotification` | 12 PASS, exit 0 | 136 | 12,01 detik |
| `./scripts/api-test.ps1 -Scope Module -Module HaiInAppOnlyMigrationTest` | 1 PASS, exit 0 | 21 | 1,60 detik |
| `php artisan test` | 181 PASS, exit 0 | 2.743 | 29,29 detik |
| `./scripts/api-test.ps1 -Scope MySqlApi` | 160 PASS, exit 0 | 2.527 | 69,04 detik |
| `./scripts/api-test.ps1 -Scope MySql` | 51 PASS, exit 0 | 525 | 49,95 detik |
| `php vendor/bin/pint --test` dengan sembilan path PHP yang berubah | PASS, exit 0 | — | — |

Tiga suite regresi utama berjumlah 392 eksekusi tes dan 5.795 assertions; setiap suite 0 FAIL, 0 SKIP, 0 INCOMPLETE. SQLite penuh mencakup Feature/Unit; MySQL API mencakup seluruh `tests/Feature/Api`, dan suite MySQL mencakup smoke, isolation serta service/concurrency. SQLite dan MySQL API masing-masing mengamati 105/105 pasangan method/template API existing; ini bukan klaim cakupan seluruh cabang/aturan bisnis. Outcome worker MySQL tidak dihitung sebagai HTTP.

Guard SQL/Redis/cache tetap dipertahankan. Harness MySQL menjalankan 12 safety tests/13 assertions, memverifikasi sentinel, realpath, datadir, port loopback ephemeral, server UUID dan schema disposable sebelum write, lalu menghentikan instance setelah run. Run API memakai datadir `storage/app/testing/mysql-phase2/57d059d554d34128ae324b0873018481`, port 58001. Run concurrency memakai `storage/app/testing/mysql-phase2/97e95a542b884edeb3b8e05cefb69cf2`, port 49762. Data pengujian dipertahankan untuk inspeksi.

Endpoint terkait yang diuji:

- GET `/api/member/programs/{membership}/notifications`
- PATCH `/api/member/programs/{membership}/notifications/{notification}`
- GET dan PATCH `/api/member/programs/{membership}/notification-preferences`
- GET `/api/member/message-deliveries` dan `/api/admin/message-deliveries`

Pengujian baru mencakup channel terlarang tanpa write, field kompatibilitas inert, batas jam, field allowlist, kepemilikan preferensi, notifikasi tanpa HP/provider, tidak ada outbox baru, arsip tanpa dispatch, serta upgrade dari preferensi SMS/WhatsApp/in-app. Upgrade mempertahankan inbox, public IDs, event deduplication, pilihan reminder, jam dan saldo. Pengujian existing tetap mencakup scheduler reminder, read/unread, auth/role, UUID, rate limiting, CSRF, payload redaction, rollback domain dan check-in/opt-out yang commit saat sender menunggu lock.

Log tersanitasi di `storage/logs/api-testing/`:

- SQLite final: `20261201-163703-19808-b61989f7.jsonl`
- MySQL API: `20261201-163459-25500-1ffb4834.jsonl`
- MySQL concurrency: `20261201-163701-22724-6b774a75.jsonl`
- Target notifikasi: `20261201-163244-13232-7f15fdad.jsonl`
- Target migrasi: `20261201-163355-14616-9ff00049.jsonl`

Fixture subprocess logger sengaja memicu failed assertion/skip untuk menguji sanitasi; hasil fixture itu tidak dihitung sebagai kegagalan suite induk. Percobaan preflight Artisan dengan `--no-output` menghasilkan exit 1 walau record tes PASS; command preflight tanpa flag diulang dengan exit 0. Pemeriksaan awal Pint menemukan import sisa dan format pada dua file tes; keduanya diperbaiki, lalu Pint dan SQLite penuh diulang dan lulus. Tidak ada kegagalan tes produk atau blocker pengujian tersisa.

## File yang berubah

Kode/config/migrasi:

- `app/Support/InAppNotification.php`
- `app/Http/Controllers/Api/InAppNotificationController.php`
- `app/Console/Commands/HaiMaintenance.php`
- `app/Providers/AppServiceProvider.php`
- `.env.example`
- `database/migrations/2026_12_01_000015_use_in_app_notifications_only.php` (baru)

Dihapus:

- `app/Support/MessageOutbox.php`
- `app/Support/UnconfiguredMessageProvider.php`
- `app/Contracts/MessageProvider.php`

Tes:

- `tests/Feature/Api/HaiNotificationTest.php`
- `tests/Feature/Api/HaiInAppOnlyMigrationTest.php` (baru, dijalankan pada SQLite dan MySQL API)
- `tests/Feature/Api/HaiBackendCompletionTest.php`
- `tests/Feature/Api/HaiClosedRegistrationTest.php`

Dokumentasi:

- `README.md`
- `docs/backend/API_CONTRACT.md`
- `docs/backend/PROVISIONAL_DECISIONS.md`
- `docs/backend/IMPLEMENTATION_REPORT.md` (penanda historis)
- `docs/backend/GRAPHIFY_REPORT.md` (penanda historis)
- `docs/backend/IN_APP_ONLY_REPORT.md` (baru)
- `docs/phase2/API_CONTRACT.md`
- `docs/phase2/ERD.md`

## Review dan Graphify

Ponytail review menelusuri sender, reminder eligibility, controller, setiap caller status domain, scheduler, maintenance, binding, migrasi, respons arsip dan tes terkait. Perubahan dibatasi pengiriman/preferensi notifikasi; tidak ditemukan masalah correctness/security yang belum diselesaikan. Tidak ada perubahan aturan poin, check-in, misi, referral atau reward.

`graphify query "notifications reminders outbox channels preferences scheduler" --budget 1800` dipakai untuk orientasi, lalu lokasi source diperiksa langsung. `graphify update . --no-cluster` dan `graphify cluster-only . --no-label` berhasil secara lokal tanpa LLM/upload. Refresh terakhir setelah Pint menghasilkan 1.238 nodes, 2.805 raw edges, 2.723 post-build edges dan 101 communities; verifikasi JSON menemukan nol node dengan source ketiga file delivery yang dihapus. Output lokal/ignored: `graphify-out/graph.json`, `graphify-out/GRAPH_REPORT.md`, `graphify-out/graph.html`.

Belum diperiksa: browser/UAT frontend, scheduler OS target, migration/backup-restore pada salinan data nyata, beban besar dan race khusus reminder mission. Reminder mission berurutan dan deduplikasi event bersama sudah diuji; race check-in/opt-out diuji pada MySQL. Tidak ada deploy, perubahan database aktif, instalasi dependency, commit atau push.
