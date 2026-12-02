# Operational Admin lokal

## Status terbaru setelah persetujuan migrasi

Pengguna mengizinkan backup dan migration lokal serta meminta UI kedua role dapat dibuka setelah login. Delapan migration existing 000008–000015 sudah dijalankan pada MySQL loopback `hai_plus`, APP_ENV local, melalui Artisan `migrate --no-interaction`. Pending migration **0**. Source migration, kontrak, `.env` dan middleware keamanan tidak diubah.

Backup sebelum migration: `storage/app/backups/hai_plus-before-migrations-20261202-060313-e09324.sql` (46.652 bytes), SHA-256 `4316d25a01c23494e6c9e0311351a9ea9a497fd7c354b7c5ef8637f4d44a2dce`. Dump selesai diverifikasi dengan completion marker dan checksum; metadata pendamping `.sql.json` mencatat target, migration dan jumlah baris. Backup private, ignored oleh Git/Graphify, tidak berada di public. Jumlah baris users, program_members, point_transactions, daily_checkins, mission_assignments dan mission_submissions sebelum/sesudah migration sama. Tidak menggunakan migrate:fresh, db:wipe atau rollback destruktif; restore backup belum direhearsal.

Masuk melalui `http://localhost:8000/#/login`:

| Role | Akun | Tujuan setelah login |
|---|---|---|
| Operational Admin | admin@haiplus.com | /#/admin/dashboard |
| Member KOL demo lokal | kol@haiplus.com | /#/member/home |

Password disampaikan di percakapan, tidak disimpan plaintext di source/dokumen. `OperationalAdminSeeder` mempertahankan akun Admin existing. `LocalKolPreviewSeeder` memakai guard lokal/testing dari seeder Admin dan menambahkan satu akun Member preview, satu program **DEMO LOKAL HAI+ - Preview KOL**, serta enrollment aktif 90 hari mengikuti default master program. Akun existing tidak ditimpa atau dipromosikan. Preview lokal ini bukan pengganti flow invitation untuk KOL operasional.

Tidak ada consent/agreement yang diterima atas nama pengguna, tidak ada poin/health data/submission/check-in dummy yang ditambahkan, dan tidak ada flag Phase 2 yang diaktifkan. Kebijakan terms/progress/leaderboard, batas upload, pengaturan ranking dan flag check-in di lingkungan lokal masih perlu konfigurasi yang sah. Member Home menampilkan informasi program dan state persetujuan yang diperlukan; profil dapat dibuka. Check-in, misi, poin dan tracker tetap memeriksa consent/configuration existing. Isi legal tidak dikarang untuk menyingkirkan gate ini.

### Validasi final

- Browser **aplikasi/API lokal aktual**, bukan fixture: Admin login → Dashboard dan data API termuat → reload tetap login → role guard menolak Member Home → logout PASS.
- Browser **Member lokal aktual**: login → Home/nav Member dan informasi program → reload tetap login → Profile terisi dari API → role guard menolak Admin → logout PASS. Consent gate tetap terlihat karena konfigurasi policy kosong.
- Screenshot UI lokal (private/ignored): `storage/app/testing/fe-foundation/local-admin-dashboard.png`, `local-kol-home.png`, `local-kol-profile.png`. Screenshot ditinjau langsung pada desktop Admin dan mobile Member.
- `php artisan test --filter=TestingDatabaseIsolationTest`: 1 PASS/30 assertions; automated tests tetap memakai SQLite memory, tidak memakai database development yang dimigrasikan.
- `php artisan test --filter=LocalKolPreviewSeederTest`: 3 PASS/29 assertions; login/me/profile/programs/role/consent/logout, idempotensi, dan perlindungan akun existing.
- `php artisan test`: **192 PASS, 0 FAIL, 0 SKIP, 2.880 assertions**.
- `npm run build`, `npm run check:fe`: PASS. `npm run test:fe`: 26 PASS; `npm run test:fe:browser`: 51 pemeriksaan responsive/state PASS pada fixture terisolasi, terpisah dari dua browser run aktual di atas.
- `php -l` pada seeder/test baru dan `git diff --check`: PASS, kecuali notifikasi normalisasi CRLF Blade Foundation existing.
- Graphify offline update/cluster: 1.413 nodes, 3.560 raw edges, 3.453 post-build edges, 91 communities, tanpa LLM. Keterbatasan indeks tetap dicatat: 5 self-loop dan 30 potensi kolaps edge; source diverifikasi langsung.
- Antislop During: PASS untuk perubahan UI terbatas ini; memakai section/facts/status/tokens existing, tanpa aset atau warna baru. Field/status program null tidak ditampilkan sebagai teks “null”. Informasi program dari API dapat terlihat sebelum consent tanpa mengambil data check-in/ledger/tracker yang dilindungi. Screenshot aktual dan regresi responsive menjadi bukti state tersebut.

File baru sesi ini: `database/seeders/LocalKolPreviewSeeder.php`, `tests/Feature/Api/LocalKolPreviewSeederTest.php`. Perubahan FE kecil: `resources/js/pages/program.js` (status null) dan `resources/js/pages/member.js` (informasi program sebelum consent). Laporan ini diperbarui. Script backup/migration dan diagnosis browser hanya berada di storage ignored, tanpa credential hardcoded. Seeder tidak ditambahkan ke DatabaseSeeder; seed umum tidak berubah.

## Riwayat sebelum persetujuan migrasi

## Hasil pemeriksaan 2 Desember 2026

- URL `http://localhost:8000/#/admin/dashboard` adalah route frontend yang terproteksi. Guest diarahkan ke login; URL bukan pintu bypass autentikasi.
- Seeder default `DatabaseSeeder` hanya membuat Test User. `PhaseTwoDemoSeeder` hanya fixture testing, bukan akun Admin lokal.
- Pemeriksaan read-only pada database MySQL loopback `hai_plus`, APP_ENV local: tidak ada akun `admin@haiplus.com` dan tidak ada Operational Admin aktif sebelum pekerjaan ini.
- Atas permintaan pengguna, satu akun `admin@haiplus.com` sudah dibuat dengan role `operational_admin` dan status `active`. Password permintaan pengguna diverifikasi melalui Hash::check; plaintext tidak disimpan dalam repository atau laporan ini. Tidak ada akun existing yang diubah.
- Server Laravel dijalankan pada `http://localhost:8000` selama sesi ini.

## Blocker nyata dari browser

Chrome headless menggunakan aplikasi/API lokal aktual, bukan fixture: GET me 401 sebagai guest, GET csrf-cookie 204, POST login **200**, lalu GET csrf-cookie **401** dan GET me 401. Dashboard belum berhasil terbuka pada run ini.

Pemeriksaan schema membuktikan `users.auth_version`, `phone_e164`, dan `onboarded_at` belum ada. Migration terakhir database lokal adalah `2026_11_27_000007_add_public_ids_to_api_resources`; kode backend sudah membutuhkan migration sampai 000015. SessionController menyimpan versi akun yang belum tersedia dan ApiSessionSecurity menolak versi sesi null. Tidak ada bypass atau perubahan middleware autentikasi.

Delapan migration existing yang tertunda:

| Nomor | Dampak utama |
|---|---|
| 000008 | Metadata dan UUID katalog reward |
| 000009 | Metadata claim dan FK reversal ledger |
| 000010 | UUID/lifecycle voucher |
| 000011 | Metadata referral dan tabel kandidat |
| 000012 | Metadata notifikasi dan preferensi |
| 000013 | `users.auth_version`, canonical phone/onboarding, snapshot misi/poin, versi aturan poin baru, invitation/agreement/privacy/outbox |
| 000014 | Revocation undangan lama, hapus hash OTP dan payload pengiriman auth lama |
| 000015 | Batalkan pengiriman eksternal tertunda, hapus payload terenkripsi dan kolom channel consent lama |

Urutan ini mengikuti migration backend existing dan dependensinya, tanpa mengaktifkan fitur FE Phase 2. Migration 000013 menutup aturan poin aktif sebelumnya dan menerbitkan default sesuai kontrak terbaru; transaksi historis mempertahankan snapshot. ALTER MySQL memerlukan metadata lock, backfill mengambil row lock, dan DDL tidak sepenuhnya transaksional. Down migration sengaja menolak mengembalikan secret/history yang sudah dicabut. Dibutuhkan backup lokal sebelum penerapan; jangan memakai migrate:fresh/db:wipe atau menghapus data.

**Status pada tahap sebelum persetujuan:** migration development belum dijalankan. Persetujuan diminta karena batasan pengguna sebelumnya melarang perubahan database/migration; izin membuat akun tidak ditafsirkan sebagai izin mengubah seluruh schema. Persetujuan kemudian diberikan; pelaksanaan dan hasil final tercatat di bagian Status terbaru di atas.

## Seeder baru

`database/seeders/OperationalAdminSeeder.php` hanya untuk bootstrap lokal yang diminta pengguna dan testing terisolasi. Menolak production, cached configuration, database remote/berbeda, testing persisted, dan schema akun yang belum memiliki auth_version. Akun existing dipertahankan; seeder tidak mengganti password, menaikkan role Member atau mengaktifkan akun existing.

Setelah schema siap, seeder dapat dijalankan dengan password dari input terminal:

```powershell
$adminSecret = Read-Host 'Password Admin lokal' -AsSecureString
$previousAdminPassword = [Environment]::GetEnvironmentVariable('HAI_LOCAL_ADMIN_PASSWORD', 'Process')
try {
    $env:HAI_LOCAL_ADMIN_PASSWORD = [System.Net.NetworkCredential]::new('', $adminSecret).Password
    php artisan db:seed --class=OperationalAdminSeeder --no-interaction
} finally {
    [Environment]::SetEnvironmentVariable('HAI_LOCAL_ADMIN_PASSWORD', $previousAdminPassword, 'Process')
}
```

Seeder tidak ditambahkan ke DatabaseSeeder agar seed umum existing tidak berubah. Password lokal ini bukan credential production.

## Validasi

- `php artisan test --filter=TestingDatabaseIsolationTest`: PASS, 1 test/30 assertions; SQL connections SQLite memory, Redis disabled.
- `php artisan test --filter=OperationalAdminSeederTest`: PASS, 5 tests/27 assertions. Memeriksa hash/UUID/role/status, login/me/admin access dan penolakan Member endpoint/logout; rerun tanpa perubahan; akun existing tidak dipromosikan; production/password kosong ditolak; schema lama ditolak.
- `php artisan test`: PASS, 189 tests/2.851 assertions, tanpa gagal. Database testing memiliki schema lengkap; ini tidak memperbarui database development.
- `php -l` pada seeder dan test: PASS. `git diff --check`: PASS, hanya peringatan normalisasi Blade Foundation existing.
- Browser aktual belum PASS karena schema lokal tertinggal; hasil ini tidak disamakan dengan PASS Feature Tests pada SQLite memory yang memiliki migration lengkap.
- Graphify offline update/cluster PASS: 1.403 nodes, 3.528 raw edges, 3.421 post-build edges, 91 communities, tanpa LLM. Diagnostik sebelumnya mencatat 5 self-loop dan 30 potensi kolaps edge; source tetap diverifikasi langsung.

Source yang berubah: seeder baru, `tests/Feature/Api/OperationalAdminSeederTest.php`, dan laporan ini. Tidak ada perubahan endpoint, frontend, backend security, schema, source migration, atau `.env` pada tahap ini. File diagnosis browser di storage ignored tidak menyimpan password, cookie, body request atau data pribadi.
