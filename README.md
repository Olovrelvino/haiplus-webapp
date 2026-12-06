<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Fondasi API HAI+

Implementasi backend diperbarui pada 1 Desember 2026. Acuan untuk slicing FE adalah [kontrak backend terbaru](docs/backend/API_CONTRACT.md), [keputusan sementara](docs/backend/PROVISIONAL_DECISIONS.md), dan [laporan implementasi dan tes](docs/backend/IMPLEMENTATION_REPORT.md). Hanya role `member` dan `operational_admin` yang didukung. Bagian fondasi di bawah memuat sebagian kontrak awal; jika berbeda, gunakan kontrak terbaru.

Backend Phase 2 D15–D19 tersedia sebagai implementasi provisional dengan seluruh flag default mati. Lihat [kontrak API](docs/phase2/API_CONTRACT.md), [ERD](docs/phase2/ERD.md), [keputusan PIC dan sumber resmi](docs/phase2/PROVISIONAL_POLICIES.md), serta [hasil pengujian](docs/phase2/TEST_REPORT.md). Belum diaktifkan untuk data riil.

Fondasi ini mengikuti tahap *Core Foundation* dalam PRD HAI+ v1.1 §13 dan alur autentikasi serta KOL Management dalam Sitemap & User Flow rev 1.3. Laravel melayani API JSON dan frontend melalui origin yang sama. API menggunakan session cookie dan proteksi CSRF bawaan Laravel.

| Method dan path | Akses | Kontrak |
| --- | --- | --- |
| `GET /api/csrf-cookie` | Publik | `204`, menyediakan cookie `XSRF-TOKEN`. |
| `POST /api/login` | Publik | Kirim `email` dan `password`. `200` mengembalikan `data` berisi `id`, `name`, `email`, `role`. Kredensial atau akses akun yang ditolak mengembalikan `422`. Batas saat ini lima percobaan per menit per IP. |
| `GET /api/me` | Sesi dengan akses HAI+ | `200` dengan struktur `data` yang sama seperti login. |
| `DELETE /api/session` | Sesi terautentikasi | `204`, mengakhiri sesi dan merotasi token CSRF. |
| `GET /api/admin/program-members` | Admin Operational aktif | `200`, daftar keikutsertaan KOL, nama akun dan nama program. Gunakan `page` untuk berpindah halaman. |
| `PATCH /api/admin/program-members/{id}/approval` | Admin Operational aktif | Kirim `reason`. `204` mengubah `invited` menjadi `approved` dan menulis audit. `404` untuk keikutsertaan KOL yang tidak ditemukan. `409` untuk status selain `invited`. |

Frontend memulai dengan `GET /api/csrf-cookie`. Untuk `POST`, `PATCH`, dan `DELETE`, baca cookie `XSRF-TOKEN`, dekode nilainya, lalu kirim sebagai header `X-XSRF-TOKEN` bersama session cookie. Ambil nilai cookie terbaru setelah login. Route terproteksi mengembalikan `401` jika sesi tidak tersedia dan `403` jika izin tidak terpenuhi. Tulis alasan approval administratif tanpa detail tracker privat.

REST API memakai UUID v4 huruf kecil di field `id`, `user_id`, `program_id`, `program_member_id`, `mission_id`, dan parameter path yang menunjuk resource. CSV dan URL unduhan juga memakai UUID. Klien yang sebelumnya menyimpan ID numerik perlu mengambil referensi baru dari API. PK/FK database tetap `BIGINT UNSIGNED`. UUID yang salah format menghasilkan `404` di path atau `422` di payload.

Batas per menit adalah 30 request CSRF per IP, 5 login per IP, 10 login per email yang dinormalisasi, 120 request terautentikasi per akun, dan 15 unggahan atau submission misi per akun. Respons `429` menyertakan `Retry-After`. Production membutuhkan HTTPS dan cache rate limiter yang dibagi antar instance.

Migration menyimpan peran dan status akun, program, keikutsertaan, riwayat versi consent, serta audit. Akun lama diberi peran `member` dan status `inactive`. Login KOL memerlukan akun aktif dan setidaknya satu keikutsertaan berstatus `approved`, `active`, atau `completed`. Approval keikutsertaan dan aktivasi akun merupakan tindakan terpisah. Skema saat ini menyimpan satu keikutsertaan per pasangan akun dan program, dengan periode per peserta yang diisi eksplisit.

Gunakan `php artisan migrate` setelah memastikan targetnya database pengembangan. Untuk verifikasi terisolasi, jalankan urutan berikut. Fixture sintetis dibuat oleh feature test.

```sh
php artisan route:list --path=api
php artisan test --filter=TestingDatabaseIsolationTest
php artisan test tests/Feature/Api
php artisan test
```

Logger testing standar dan runner PowerShell tersedia di [panduan API Test Logger](docs/testing/API_TEST_LOGGER.md). Gunakan `./scripts/api-test.ps1 -Scope Api`, `-Scope Module -Module HaiRewardCatalogTest`, `-Scope Regression`, atau `-Scope MySql`. Logger menulis JSONL tersanitasi secara langsung ke terminal dan `storage/logs/api-testing/`; harness MySQL tetap memakai instance disposable terpisah.

## API MVP Member dan Admin Operational

Semua path berikut diawali `/api`. Route Member menggunakan akun KOL aktif dan memeriksa kepemilikan keikutsertaan. Route Admin menggunakan izin Admin Operational.

P0 3 Desember 2026: Login menyediakan Daftar Akun. KOL mendaftar tanpa tautan/token/approval, mengisi BB/TB privat dan consent berversi, lalu masuk dengan password sendiri. Server menentukan cohort; bila belum ada program, login/profil tetap tersedia. Admin mengelola enrollment dan fitur operasional, tanpa membuat credential. Invitation legacy dipertahankan. Acuan: [PRD Phase 1](docs/PRD_PHASE1.md), [kontrak API](docs/backend/API_CONTRACT.md), [demo terisolasi](docs/backend/PHASE1_DEMO.md), dan [hasil verifikasi](docs/backend/OPEN_REGISTRATION_REPORT.md).

| Modul | Member KOL | Admin Operational |
| --- | --- | --- |
| Profil | `GET/PATCH /member/profile` untuk `name`, `display_name`, `instagram_handle`, `tiktok_handle`. Penggantian HP setelah onboarding dan recovery nonaktif sesuai [kontrak API](docs/backend/API_CONTRACT.md). | — |
| Consent | `GET /member/consents`, `POST /member/consents/{type}` dengan `version` dan `accepted`. `DELETE /member/consents/leaderboard_display` menghentikan publikasi nama. | — |
| Program | `GET /member/programs`. `GET /member/programs/{membership}/home` memuat hari, streak, tanggal check-in, pengingat misi dan saldo. `/agreements` memuat metadata. | `GET /admin/programs`, `POST /admin/program-members` dengan `user_id`, `program_id`, `start_date`, `end_date`. `PATCH /admin/program-members/{id}/approval` dan `/activation` menerima `reason`. Aktivasi keikutsertaan mensyaratkan akun yang sudah aktif. |
| Tracker | Di bawah `/member/programs/{membership}`, `POST /checkins` dan `GET/POST` pada `/weights`, `/activities`, `/photos`. Foto dikirim multipart dengan `photo`, `captured_on`, `angle`. | `GET /admin/program-members/{id}/checkins`, `GET /admin/programs/{program}/participation` dan `/participation/export`. |
| Misi | `GET /member/programs/{membership}/mission-assignments` dan `/{assignment}`. `POST /{assignment}/submissions` menerima `content_url` dan/atau `screenshot` sesuai kebijakan bukti. | `GET/POST /admin/missions`, `PUT /admin/missions/{mission}`, `POST /admin/missions/{mission}/assignments`, `GET /admin/mission-submissions`. Detail di `/admin/mission-assignments/{assignment}`. `POST /admin/mission-assignments/{assignment}/submissions/{submission}/review` menerima `decision` dan `comment`. |
| Poin | `GET /member/programs/{membership}/wallet` dan `/leaderboard?period=weekly` atau `monthly`. | `GET /admin/program-members/{id}/wallet`, `POST /admin/program-members/{id}/point-adjustments` dengan `points_delta`, `reason`, `idempotency_key`, dan `GET /admin/programs/{program}/leaderboard?period=weekly` atau `monthly`. |

Penjadwalan misi menerima `deadline_at` dan `due_at` sebagai ISO 8601 dengan offset waktu. Kebijakan misi menerima `evidence.mode` (`link`, `screenshot`, `both`, `either`, atau `none`), `evidence.late_submission_allowed`, dan `evidence.late_revision_allowed`. Keikutsertaan menerima tanggal eksplisit dalam format `YYYY-MM-DD` dan memvalidasi durasi terhadap pengaturan program.

### Konfigurasi yang memerlukan keputusan PIC

| Keputusan | Konfigurasi dan perilaku |
| --- | --- |
| D03–D05, consent dan unggahan privat | Masukkan versi dan URL kebijakan program serta tracker. Foto dan screenshot memerlukan ukuran maksimum KB dan daftar MIME yang dipisah koma. Unduhan memeriksa sesi dan izin serta tanda tangan URL berumur lima menit. |
| D10, check-in | `HAI_LOCAL_DAY_CHECKINS_ENABLED=true` mengaktifkan rancangan PRD untuk tanggal lokal program, sekali sehari, memakai waktu server. Aturan poin check-in berasal dari `point_rules` yang aktif pada saat check-in. |
| D06–D08, misi dan poin | Masukkan kebijakan bukti pada setiap misi. `HAI_OPERATIONAL_MISSION_POINTS_ENABLED` mengaktifkan delegasi pengaturan bobot misi. Isi `HAI_MISSION_RANKING_ELIGIBLE` dengan `true` atau `false`. Koreksi manual memakai `HAI_OPERATIONAL_POINT_ADJUSTMENTS_ENABLED`. |
| D11–D13, ranking | Implementasi mendukung minggu kalender mulai `monday` atau `sunday`, dan bulan kalender. Isi pilihan pemecah seri (`shared_rank` atau `earliest_credit`), batas jumlah, serta versi dan URL persetujuan publikasi nama. Ranking menggunakan nama tampilan dengan persetujuan aktif dan tanggal kredit lokal dalam periode keikutsertaan. |

Lihat `.env.example` untuk nama variabel. Route yang memerlukan kebijakan mengembalikan `503` saat konfigurasinya belum tersedia. Backend invitation manual, agreement, koreksi/hapus tracker, permintaan data, katalog, redemption, voucher, referral dan notification sudah memiliki API dan pengujian. OTP/recovery/phone-change setelah onboarding nonaktif. Isi kebijakan legal tetap harus disediakan. Nominal poin mengikuti keputusan pengguna terbaru dan dikelola melalui point-rules API; flag delegasi misi lama hanya berlaku untuk jalur legacy.

Notifikasi dan reminder hanya memakai `in_app`. Inbox/read/unread serta preferensi opt-in dan jam tetap tersedia. Jalankan scheduler Laravel untuk `hai:phase2-tick` setiap 15 menit; reminder check-in dan mission disimpan langsung ke inbox tanpa provider atau queue worker. Migrasi 000015 membersihkan payload dan membatalkan antrean eksternal, menghapus preferensi channel/consent eksternal, serta mempertahankan inbox dan arsip metadata delivery. Lihat [kontrak](docs/backend/API_CONTRACT.md) dan [laporan perubahan](docs/backend/IN_APP_ONLY_REPORT.md).

## Database lokal dan diagram relasi

Pada Laragon, pilih database `hai_plus` di phpMyAdmin dan buka tab **Designer**. Halaman `hai_plus` menggambar foreign key InnoDB dari skema yang dibuat oleh migration Laravel. Untuk memulihkan layout di instalasi baru, impor `sql/create_tables.sql` bawaan phpMyAdmin untuk menyiapkan configuration storage, lalu impor `database/diagrams/phpmyadmin-hai-plus.sql` setelah migration Laravel selesai.

Migration mengikuti ERD PRD §9 untuk akun, program, consent, audit, agreement, tracker, misi, ledger, reward, referral, dan notifikasi. Kolom `users.password` menyimpan hash bawaan Laravel. Kode referral unik disimpan pada `program_members` dan ditelusuri dari setiap `referral_invites` melalui foreign key. Keunikan kandidat saat ini berlaku per referrer. Aturan atribusi antar-referrer menunggu D18.

Migration penyelesaian backend menambah lifecycle akun, aturan poin berversi, snapshot, outbox, dan privacy request. Isi database development belum dapat direkonsiliasi karena kendala autentikasi MySQL lokal. Migration hanya dijalankan dalam SQLite memory dan MySQL disposable selama pekerjaan ini; database development tidak dimigrasikan.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
