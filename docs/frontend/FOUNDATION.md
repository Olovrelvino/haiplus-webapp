# FE Foundation HAI+

Implementasi 2 Desember 2026. Fondasi siap dilanjutkan ke slicing Phase 1. Halaman program masih berupa state **Halaman belum tersedia**; tidak ada angka contoh, data program buatan, atau request fitur Phase 1/2 dalam aplikasi.

## Audit dan keputusan

- Stack existing: Laravel 13, Blade, Vite 8, Tailwind 4, JavaScript ES modules. Tidak ada React/Vue/router/store/client HTTP existing. Stack dipertahankan, tanpa dependency baru.
- `routes/web.php` hanya melayani `/` melalui `welcome`. Routing FE memakai hash agar reload tetap ke route existing, tanpa menambah fallback backend. Entry: `/#/login`, `/#/member/home`, `/#/admin/dashboard`. URL hash merupakan keputusan fondasi, bukan perubahan kontrak API.
- Kontrak utama: [API_CONTRACT.md](../backend/API_CONTRACT.md). Implementasi diperiksa pada `routes/api.php`, `bootstrap/app.php`, `SessionController`, `ApiSessionSecurity`, gate/limiter `AppServiceProvider`, dan konfigurasi sesi. `php artisan route:list --path=api --json` mengonfirmasi 105 route API, termasuk empat route fondasi. Tidak ada konfigurasi CORS khusus; client menggunakan origin yang sama.
- [IMPLEMENTATION_REPORT.md](../backend/IMPLEMENTATION_REPORT.md) dipakai sebagai riwayat. Kontrak terbaru mengungguli autentikasi/reset/role pada desain dan PRD lama. Hanya `member` dan `operational_admin`; tanpa Super Admin, registrasi publik, OTP, atau reset password.
- PRD dibaca ulang dari PDF melalui extractor lokal existing `python storage/app/testing/extract-prd.py`, terutama Bab 4, 5, 13, dan 14. Phase 1 mencakup daily tracker, misi, review, poin, ranking dan profil; Phase 2 mencakup katalog, redemption, voucher, referral dan reminder. Keduanya belum diimplementasikan dalam FE ini.
- Skill yang dibaca: Antislop core/UI/human/mobile/copy/code (During, pilihan sesi), Ponytail full dan review, `design-taste-frontend` yang menyebut dirinya tasteskill 2.5, `web-design-guidelines` beserta snapshot lokal, Laravel API testing, serta Graphify Codex dan referensi incremental update. Tidak ditemukan skill `taste-skill` terpisah. Aturan layout/aksesibilitas dipakai sesuai desain app; resep hero, foto, effects, dan marketing landing page tidak diterapkan pada shell fondasi yang diminta.
- Template bawaan Laravel pada `welcome.blade.php` diganti host FE. Route/controller/backend, database/migration, kontrak, `.env`, dan seluruh dokumen/aset desain existing tidak diubah. Tidak ada install, commit, push, deployment, atau upload kode.

## Struktur dan file

```text
resources/js/
  app.js                 bootstrap, render, pemulihan sesi, logout
  api/client.js          fetch terpusat, CSRF, ApiError
  auth/store.js          identitas /me dan state autentikasi di memori
  routing/routes.js      route table dan pemeriksaan role
  components/ui.js       DOM aman, button, field, brand, icon, data state
  layouts/shells.js      Member, Operational Admin, auth dan recovery
  pages/login.js         form login dan error field
resources/css/
  tokens.css             warna, type, ruang, radius, ukuran
  app.css                base, komponen, layout dan media queries
resources/views/welcome.blade.php
public/images/hai-icons.svg
tests/Frontend/
  client.test.mjs
  auth-routing.test.mjs
  browser-check.mjs
tests/Feature/FrontendFoundationTest.php
docs/frontend/FOUNDATION.md
```

File existing yang diubah: `package.json`, `vite.config.js`, `resources/js/app.js`, `resources/css/app.css`, `resources/views/welcome.blade.php`. File lainnya pada daftar di atas baru. `package-lock.json` dan dependency tidak berubah. Output build di `public/build/` dan graph di `graphify-out/` merupakan artefak generated yang sudah di-ignore.

## Sumber desain

Sumber utama: [DESIGN.md](../../DESIGN.md), mockup WEBP di `design/reference/`, `HAI-plus-Design-System.figcraft` dan `HAI-plus-Webapp-Phase-1.figcraft`. Tiga JPG awal diinventarisasi sebagai referensi historis; keputusan visual mengikuti sistem terbaru. Screenshot login dan Admin diperiksa langsung, lalu dicocokkan dengan variabel dan node FigCraft serta hasil browser.

| Keputusan | Nilai dan alasan |
|---|---|
| Warna | Ivory `#FFF7EC`, outer `#FCEACA`, terracotta `#823B22`, ops `#FAF6EF`; peran dan status mengikuti tabel DESIGN. Aksen menandai aksi/tujuan aktif. |
| Tipografi | Plus Jakarta Sans 500/600/700/800 sesuai delapan text style DESIGN. Provider Bunny pada plugin Vite existing dipakai untuk menghasilkan font lokal; browser tidak menghubungi CDN font. Fallback `system-ui`. Optional fontaine tidak ditambah; optimized fallback dimatikan. |
| Spacing/radius | Skala 4–48px; radius 8/12/16/20px sesuai DESIGN, untuk membedakan kontrol dan panel. |
| Member | Satu kolom maksimum 480px, padding 16px lalu 20px mulai 430px, nav lima tujuan dengan tinggi minimum 64px dan safe area. Shell terpusat di desktop. |
| Operational Admin | Sidebar 264px, konten 24–32px. Di bawah 1280px memakai disclosure native berlabel; Escape menutup menu dan mengembalikan fokus ke summary. |
| Wordmark/banner | Wordmark berupa teks HAI+ yang tersedia di FigCraft: 36/44px untuk auth, 24/32px pada shell. Banner auth berupa bidang outer dengan tinggi minimum 246px dari frame login FigCraft 425/426. Tidak ada logo baru yang digambar. |
| Ikon | Sebelas vektor existing diekspor dari Design System FigCraft menjadi sprite SVG 20px, stroke 1,75px; geometri dan kurva sumber dipertahankan. Ikon selalu mendampingi label atau tersembunyi dari pembaca layar. |
| Tema/gerak | Satu tema terang sesuai DESIGN. ENERGY 1 / RHYTHM 2 / MOTION 1: shell tenang, hierarki melalui ruang dan ukuran, respons hover/press singkat dengan reduced-motion. |
| Konten | Copy Indonesia menjelaskan tindakan/state. Tujuan menu berasal dari PRD, setiap tujuan mempunyai route; belum ada konten fitur program atau teaser Phase 2 aktif. |

Tidak ditemukan master logo mandiri atau banner bitmap. `public/favicon.ico` existing berukuran **0 byte**, sehingga tidak ditautkan sebagai favicon bermerek. Pemilihan aset tersebut menunggu materi resmi; fondasi tidak mengarang ukuran atau gambar pengganti.

## API dan state

- Semua path relatif kontrak diselesaikan di bawah `/api`. Fondasi hanya memanggil `GET /api/me`, `GET /api/csrf-cookie`, `POST /api/login`, dan `DELETE /api/session`.
- Setiap mutasi mengambil `/api/csrf-cookie` dahulu, memakai `credentials: include`, membaca ulang cookie `XSRF-TOKEN`, dan men-decode nilai untuk `X-XSRF-TOKEN`. Setelah login/logout/activation session/completion, cookie dimuat ulang. Dukungan client untuk activation tidak membuat UI aktivasi.
- Hanya penolakan CSRF 419 yang diulang otomatis, maksimal sekali dengan payload sama dan cookie baru. Tidak ada replay otomatis pada kegagalan jaringan/konflik/429. Refresh cookie gagal setelah mutasi ditandai `committed`; login memeriksa `/me`, logout tetap menyelesaikan penghapusan state lokal.
- `ApiError` mempertahankan status, error field 422, dan `Retry-After`; pesan umum tidak menampilkan message/SQL/trace server. Request memiliki timeout 30 detik, `no-store`, dan menolak redirect serta path keluar dari base API. JSON, multipart, respons 204 dan HEAD didukung tanpa memaksa format collection/detail/wallet menjadi satu bentuk.
- Identitas berasal dari API, hanya id/nama/role disimpan dalam memori. Tidak ada bearer token, credential, identitas di localStorage, atau mock API pada source produksi. Rehydrate saat reload, kembali dari BFCache dan tab aktif; respons /me lama tidak dapat memulihkan user setelah expire. 401 awal adalah guest biasa; 403/503 menjadi state pemulihan, bukan akses shell.
- Guard memeriksa semua route Member/Admin sebelum render. Pemeriksaan FE hanya mengatur tampilan; otorisasi server tetap wajib. Unknown route menampilkan 404 FE, role berbeda menampilkan akses ditolak. Tombol retry dan akhir sesi berfungsi pada state gagal.
- Slot slicing: tambahkan page module, hubungkan di renderer dan pakai `api.request`; pertahankan guard dan shell existing. Tidak ada endpoint domain yang dipanggil sampai halaman tersebut diimplementasikan.

## Validasi aktual

| Perintah | Hasil |
|---|---|
| `npm run check:fe` | PASS, pemeriksaan syntax tujuh modul produksi |
| `npm run build` | PASS, tanpa warning; JS 12,20kB (gzip 4,74kB), CSS 22,33kB (gzip 5,35kB), font lokal |
| `npm run test:fe` | 20 PASS, 0 FAIL, 0 SKIP |
| `npm run test:fe:browser` | PASS, 29 pemeriksaan viewport/state di Chrome headless |
| `php artisan test --filter=TestingDatabaseIsolationTest` | 1 PASS, 30 assertions; seluruh SQL connection SQLite memory, Redis nonaktif |
| `php artisan test --filter=FrontendFoundationTest` | 1 PASS, 8 assertions; HTTP GET `/`, host Blade/Vite dan font lokal |
| `php artisan test` | 184 PASS, 0 FAIL, 0 SKIP; 2.824 assertions; 21,382 detik pada run ini |
| `git diff --check` | PASS; hanya pemberitahuan normalisasi CRLF pada view, tanpa error whitespace |

Angka targeted/preflight tidak dijumlahkan lagi ke full suite. Tidak ada test API existing yang diubah. Log full regression: `storage/logs/api-testing/20261202-040422-13676-d97bcd6e.jsonl`. Log lain berdekatan dapat berasal dari child fixture negatif test harness; summary parent full suite di atas adalah hasil run, bukan jumlah setiap log child.

Browser memeriksa login, password visibility, validation 422/fokus/input tetap tersimpan, 429, seluruh tujuan nav, kedua arah penolakan role, rehydrate/reload, guest guard, logout sukses/gagal, retry 503, akhir sesi dari recovery, halaman hilang, skip link via keyboard, menu Escape, ukuran target, overflow dan teks 200%. Viewport: 320, 360, 390, 430, 768, 1280, 1440px. Hasil/screenshot tersimpan di `storage/app/testing/fe-foundation/`. Server fixture hanya berjalan di proses test dan memori; bukan implementasi API final atau bukti integrasi browser dengan akun aktif. Tidak ada exception JS tak terduga pada run final.

Pada percobaan pertama Node test runner diblokir `spawn EPERM`, dan Chrome sandbox tidak membuka debug port. Keduanya kemudian dijalankan dengan izin di luar sandbox dan lulus. Kegagalan checker font dua format, elemen details tertutup, serta navigasi hash yang tidak me-reload dokumen diperbaiki pada test harness; assertion untuk kontrol terlihat, font termuat, dan reload dipertahankan.

## Review dan Antislop Delivery Gate

Review source/caller mengikuti Ponytail dan snapshot Web Interface Guidelines. Review menemukan lalu memperbaiki pemulihan error sesi, Escape desktop yang sempat menutup nav, pesan expire pada guest pertama, serta respons HEAD kosong. Beban yang dinilai: satu state sesi per tab, tanpa daftar domain atau proses background berulang. Tidak ada temuan correctness/accessibility yang diketahui tersisa dalam lingkup fondasi.

| Hard Gate | Status dan bukti |
|---|---|
| R-02 copy | PASS: copy UI tanpa em dash atau emoji dekoratif. |
| R-03 mobile | PASS: 29 cek browser, tujuh lebar dan 200% teks, tanpa overflow; target kontrol minimal 44px. |
| R-17 statistik | PASS: tidak ada metrik program/angka partisipasi fiktif. |
| R-18 testimonial | PASS: tidak ada testimonial. |
| R-23 aset/nav | PASS: wordmark/ikon dari sumber, nav dari PRD; aset resmi yang hilang dicatat. |
| R-24 tujuan | PASS: semua 12 tujuan nav memiliki route; semua diklik dalam browser. |
| R-25 kontras | PASS: checker skill dan matrix warna di `contrast-report.json`; pasangan teks memenuhi 4,5:1, batas kontrol/fokus 3:1. |
| R-26 kontrol | PASS: login, password, logout, nav, menu, retry dan recovery diuji dengan perilaku aktual. |
| R-27 state | PASS: loading sesi, halaman kosong, error sesi/form/logout dan pemulihan tersedia. |
| R-28 FAQ | PASS: tidak ada FAQ. |
| R-32 keyboard | PASS: kontrol native, fokus 2px, skip link Enter dan menu Escape diuji. |
| R-33 source | PASS: fitur ditulis pada source; script ekspor hanya mengonversi vektor existing. |
| R-34 tema | PASS: satu tema terang sesuai DESIGN; tidak ada toggle atau tema alternatif setengah jadi. |
| R-35 runtime | PASS: build, PHPUnit, Node tests dan click-through browser dijalankan. |
| R-36 klaim | PASS: tidak ada klaim pelanggan, keamanan, atau performa lapangan yang dibuat-buat. |
| R-37 arah | PASS: Design Read diumumkan sebelum coding, arah dari DESIGN/PRD/WEBP/FigCraft. |
| R-38 konten | PASS: halaman program jelas belum tersedia; fixture sintetis hanya berada dalam test. |
| R-39 semantics | PASS: label persisten, state disabled/loading, nama kontrol, pointer, lang/title/main dan reduced-motion pada source serta cek browser. |
| R-40 media | PASS: tidak ada foto/video/hero eksternal; ikon berdimensi, font swap dan lokal, script module. |

Purpose Gate PASS: tidak ada gradient/glow, glass, background grid, panah dekoratif, badge marketing, ilustrasi baru, shadow besar atau animasi template. Typeface, ikon, layout, warna, spacing, radius dan satu tema memiliki alasan/sumber pada tabel desain. Ini mencakup R-01/04/06/07/08/09/10/12/13/14/19/22.

Liveliness PASS: dials eksplisit; wordmark/terracotta/ivory menjadi motif yang konsisten; judul/form menjadi fokus; whitespace memisahkan identitas, konten dan nav; shell Member dan operasional mempertahankan karakter masing-masing. Tidak ada konten dekoratif untuk mengisi halaman fitur kosong.

Craftsmanship & Quality Locks PASS: C-1 keputusan bersumber; C-2 kontrol berfungsi; C-3 isi sesuai fondasi; C-4 state dan responsivitas diuji; C-5 tidak ada data/claim fiktif. R-05/11/15/16/20/21/29/30/31: satu sistem token, radius berperan, copy tindakan spesifik, tanpa jargon marketing/kloning, satu tema dari DESIGN, alasan visual tercatat. Tidak ada waiver terhadap requirement pengguna.

## Graphify

Orientasi awal: `graphify query "AuthController User ApiSessionSecurity routes"`, kemudian verifikasi source. Setelah perubahan code:

```text
graphify update . --no-cluster
graphify cluster-only . --no-label
graphify diagnose multigraph --json --max-examples 0
```

PASS eksekusi lokal/offline: 1.314 nodes, 2.998 raw edges, 2.902 post-build edges, 101 communities; biaya LLM 0 input/0 output. Graph JSON, HTML dan report diperbarui. Exclusions secret, environment, dependency, storage, database dan build dipertahankan.

Keterbatasan indeks: 22 file tidak menghasilkan simbol, 13 file tidak terklasifikasi. Diagnostic: 0 missing/dangling endpoints, 4 self-loop dan 19 potensi collapsed undirected edges. Graph hanya untuk orientasi struktur; tidak dipakai membuktikan behavior, desain, atau coverage runtime.

## Batas dan tindak lanjut

- Integrasi browser dengan sesi Laravel/akun aktif, cookie HTTPS/proxy target, Safari/Firefox/perangkat fisik, dan UAT belum diuji. Browser memakai fixture; kontrak backend diverifikasi terpisah lewat regression suite terisolasi.
- Master logo, favicon resmi, dan keputusan aset banner masih diperlukan untuk finalisasi identitas. Wordmark/bidang banner yang tersedia sudah dipakai tanpa mengubah sumber desain.
- `/activation#invitation_token=…` dari kontrak backend belum menjadi halaman FE. Route web `/activation` juga belum tersedia; menyediakannya akan memerlukan pekerjaan routing backend di luar batas tugas ini. Jangan mengarahkan undangan produksi ke hash router fondasi.
- Slicing halaman program, aktivasi, consent/agreement, fitur Phase 1/2 dan business rules tidak dikerjakan pada fondasi ini. Placeholder bukan fitur yang selesai. Tidak ada perubahan backend/DB yang diperlukan untuk melihat host fondasi di `/`.
