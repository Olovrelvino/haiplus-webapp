# Audit referensi dan refinement Member KOL HAI+

Tanggal: 2 Desember 2026. Lingkup: presentasi FE Member Phase 1. Backend, database, migration, API contract, `.env`, dan desain Operational Admin tidak diubah dalam pekerjaan ini.

## Sumber dan prioritas

1. Brief refinement: palet HAI+, mobile-first, shell desktop maksimal 480px, reuse komponen existing.
2. `reference/PRD_HAIapp.pdf` v1.1, Bab 5.3–5.4.1, halaman 8–10: warna, ukuran dasar, shell, navigasi, safe area, cakupan Phase 1. Dibaca melalui ekstraksi PDF lokal `storage/app/testing/prd-extracted.txt`.
3. `../DESIGN.md` dan `reference/00 · Design tokens.webp`: spesifikasi visual yang sudah diterapkan Foundation, termasuk Plus Jakarta Sans. PRD menyebut Inter sebagai usulan; tidak mengganti font existing yang telah dipilih pada design system.
4. `../docs/backend/API_CONTRACT.md`: tetap menjadi acuan akses, data dan alur. Konten mockup tidak dipakai untuk menetapkan poin, deadline, ukuran unggahan atau fitur baru.

`PRD_HAIapp.md` tidak ditemukan di workspace. PDF yang tersedia dipakai dan perbedaan ini dilaporkan, tanpa membuat dokumen PRD pengganti.

Skill `design-taste-frontend/SKILL.md` yang terpasang mengidentifikasi dirinya sebagai **tasteskill 2.5.1**; tidak ditemukan instalasi taste-skill terpisah. Prinsip satu sistem, tepi sejajar, hierarki, batas dua lapis kotak, target sentuh, state dan pemeriksaan browser diterapkan. Resep landing page berupa hero satu layar, foto pemasaran, shader, dan pengacakan palet tidak diterapkan pada aplikasi Member karena bertentangan dengan brief dan spesifikasi HAI+. Tidak mengklaim menjalankan gate otomatis landing page tersebut.

## Seluruh gambar referensi

Ke-21 gambar dibuka sebagai enam lembar inspeksi melalui Chrome, kemudian dilihat langsung. Bukti lokal: `../storage/app/testing/member-refinement/before/references-0.png` sampai `references-5.png`.

| Gambar di `reference/` | Temuan visual dan penerapan |
| --- | --- |
| `00 · Design tokens.webp` | Palet cream/peach/honey/terracotta, Plus Jakarta Sans, skala heading/body/label, outline icons. Reuse tokens existing. |
| `00b · Member di desktop 1440.webp` | Panel Member sempit di tengah bidang cream; desktop tetap shell 480px. |
| `01 · Login.webp` | Banner hangat, form putih, label persisten dan CTA lebar. Login existing dipertahankan dan diuji regresi. |
| `02 · Home.webp` | Panel progres sebagai fokus, check-in langsung terlihat, kalender dan saldo pendukung. Kurangi kotak pendukung dan lebarkan CTA. |
| `03 · Tracker · Aktivitas.webp` | Tab ringkas, pemisahan tambah/riwayat, baris data sederhana. Terapkan segmented navigation dan ruang antarbagian. |
| `04 · Tracker · Berat.webp` | Grafik privat terpisah dari daftar. Pertahankan grafik API dan kontrol tambah/koreksi, rapikan padding. |
| `05 · Tracker · Foto.webp` | Privacy note, upload dan galeri terpisah. State kosong tidak lagi memiliki bingkai tambahan di dalam kartu. |
| `06 · Missions.webp` | Judul, status, tenggat dan poin berhierarki. Pertahankan informasi aktual dan CTA detail penuh. Insights Phase 2 pada mockup tidak ditambahkan. |
| `07 · Mission detail · Submit.webp` | Brief, informasi misi dan pengiriman bukti dibedakan. Form mendapat jarak dan tombol penuh. Tidak mengadopsi angka batas unggahan dari mockup. |
| `08 · Mission · Revision.webp` | Catatan revisi dan versi bukti jelas terpisah. Alur versi/revisi existing tetap bekerja. |
| `09 · Rewards · Leaderboard.webp` | Wallet dan ranking merupakan kelompok berbeda, pemilih periode ringkas. Katalog hadiah Phase 2 tidak ditambahkan. |
| `09b · Riwayat poin.webp` | Transaksi dibaca per entri, bukan kolom yang terjepit. Ledger Member diubah secara presentasi menjadi entri berlabel; header tabel semantik dipertahankan. |
| `10 · Profile.webp` | Identitas, sosial, kerja sama dan pengaturan dipisahkan. Field berjarak, consent berupa baris dalam satu panel, agreement dan hak data tetap tersedia. |
| `11 · Admin · Dashboard.webp` | Rail dan workspace lebar adalah karakter Admin. Hanya diinspeksi, tidak direfinement. |
| `11b · Admin · KOL Management.webp` | Tabel dan filter operasional. Tidak mengubah tata letak role ini. |
| `12 · Admin · Submission Review.webp` | Antrean dan detail review desktop. Dipertahankan; alur review tetap masuk pengujian regresi browser. |
| `12b · Admin · Mission editor.webp` | Form dan assignment desktop. Tidak mengadopsi struktur ini untuk Member. |
| `13 · Admin · Points ledger.webp` | Tabel ledger desktop. Styling ulang ledger hanya aktif di `.member-page`. |
| `HAI-reference.jpg` | Ritme mobile awal, daftar berikon dan satu panel fokus. Warna/angka/fitur contoh tidak menggantikan mockup HAI+ terbaru atau kontrak. |
| `HAI-reference 2.jpg` | Whitespace dan pemisahan aksi pada aplikasi wellness. Tidak menyalin foto, font serif atau palet hijau. |
| `HAI-reference3.jpg` | Shell satu kolom, fokus per layar dan navigasi bawah ringkas. Shop dan fitur lain pada moodboard tidak dibuat. |

## Observasi Kimaya yang benar-benar dilakukan

[Kimaya Reserve login](https://member.kimayareserve.com/login) berhasil dibuka melalui Chrome headless pada **390×844**. Judul halaman: `Masuk - Kimaya Reserve`; tidak ada navigation error. Akses melalui alat pembaca web gagal, sehingga observasi bersumber dari browser aktual.

Screenshot: [Kimaya mobile](../storage/app/testing/member-refinement/before/kimaya-mobile.png). Metadata: `../storage/app/testing/member-refinement/before/kimaya.json`.

Terlihat banner foto selebar layar, konten form dengan tepi kiri/kanan sejajar, satu bidang putih tanpa kartu form bertumpuk, label di atas input, input dan tombol Masuk lebar, serta jarak jelas antara kredensial dan bantuan. Pola yang diambil adalah tepi sejajar, form lebar dan whitespace. Foto, logo, copy, warna hitam, registrasi publik dan bantuan Kimaya tidak disalin. Area setelah login Kimaya tidak diakses.

## Spesifikasi yang dipertahankan

| Elemen | Nilai dan sumber |
| --- | --- |
| Palet resmi | #FCEACA, #FFD597, #F6C46E, #823B22, #FFFFFF, dari brief dan PRD §5.3. |
| Permukaan/teks/status tambahan | Token existing dari `DESIGN.md`, tanpa warna baru. |
| Shell | Width 100%, max-width 480px, terpusat; PRD §5.4.1. |
| Gutter | 16px pada 375/390; 20px mulai 430, mengikuti `DESIGN.md`. |
| Type | Plus Jakarta Sans existing; h1 28/36, judul bagian 16/24, body 14/20, label 12/16. Heading bagian memakai style title agar tidak bersaing dengan h1. |
| Spacing | Skala existing 4/8/12/16/20/24/32/40/48px. Padding kartu Member 16px, antarbagian 32px, antarfield 24px; semua reuse tokens. |
| Radius | 8 kecil, 12 kontrol, 16 kartu, 20 panel fokus; `DESIGN.md`. |
| Kontrol dan ikon | Input/tombol utama min 48px, target min 44px, ikon existing 20px; tidak diperkecil agar muat. |
| Bottom navigation | Lima tujuan existing, target 64px dan safe-area inset; tetap di dalam shell dan dalam alur sticky yang menyisakan ruang di akhir konten. |
| Logo/banner/favicon | Wordmark, ukuran brand, banner login 246px dan favicon existing dipertahankan. Tidak membuat aset baru. |

Design Read: aplikasi harian Member KOL dengan bahasa visual HAI+ yang hangat dan tenang; **ENERGY 1 / RHYTHM 2 / MOTION 1** pada skala Antislop 1–3. Terracotta memusatkan perhatian pada progres/aksi; peach membedakan saldo; whitespace membedakan bagian; kartu hanya mengelompokkan formulir atau entri yang berkaitan. Tidak menambah efek, motion atau dekorasi.

## Masalah sebelum dan hasil perubahan

- Header identitas terpisah dan label role berulang mendorong konten penting ke bawah. Sekarang brand, identitas dan keluar berada dalam satu header ringkas.
- Heading kartu 20px dan bingkai berulang menyamakan bobot semua bagian. Judul bagian menjadi 16px; Home membedakan panel fokus, check-in, kalender, saldo dan daftar.
- Tombol form selebar teks mempersempit area sentuh. Tombol utama Member sekarang memenuhi lebar kelompok form; input tetap 48px.
- Tab tracker berupa tombol berulang memakan dua baris. Pada lebar 360px ke atas empat tab berlabel singkat muat dalam satu baris; pada 320px reflow dua kolom.
- Ledger empat kolom memecah kata dan tanggal. Setiap entri sekarang memiliki tanggal di atas, lalu event/poin/ranking yang berlabel. Data dan pagination tidak berubah.
- Consent berupa panel di dalam panel, ditambah state kosong berkotak. Sekarang baris consent dipisahkan garis dan ruang, sedangkan empty/loading state di dalam panel tidak mempunyai bingkai kedua.
- Review screenshot menemukan checkbox consent/agreement terkena aturan input width 100%, menyisakan kolom teks sangat sempit. Perbaikan terpusat dibatasi ke shell Member; tes memeriksa lebar label di Member dan aktivasi.

## Bukti sebelum/sesudah

Screenshot memakai produksi FE yang dibangun Vite dengan HTTP fixture terisolasi berbentuk kontrak. Nama `Synthetic` memang data pengujian; aplikasi produksi tetap menggunakan API Laravel aktual.

| Tampilan 390px | Sebelum | Sesudah |
| --- | --- | --- |
| Home | [Screenshot](../storage/app/testing/member-refinement/before/390-0-top.png) | [Screenshot](../storage/app/testing/member-refinement/after/390-0-top.png) |
| Tracker | [Screenshot](../storage/app/testing/member-refinement/before/390-1-top.png) | [Screenshot](../storage/app/testing/member-refinement/after/390-1-top.png) |
| Missions | [Screenshot](../storage/app/testing/member-refinement/before/390-5-top.png) | [Screenshot](../storage/app/testing/member-refinement/after/390-5-top.png) |
| Rewards | [Screenshot](../storage/app/testing/member-refinement/before/390-7-top.png) | [Screenshot](../storage/app/testing/member-refinement/after/390-7-top.png) |
| Profile | [Screenshot](../storage/app/testing/member-refinement/before/390-8-top.png) | [Screenshot](../storage/app/testing/member-refinement/after/390-8-top.png) |

Baseline sebagian halaman mempertahankan posisi scroll browser sebelumnya; gunakan Home/Tracker/Rewards untuk perbandingan fold yang setara. Capture sesudah selalu mengembalikan scroll ke atas. Semua sembilan varian halaman juga mempunyai capture bawah dan viewport 375 serta desktop 1440 dalam direktori yang sama.

[Desktop 1440](../storage/app/testing/member-refinement/after/1440-0-top.png), [form tracker](../storage/app/testing/member-refinement/after/390-tracker-form.png), [simulasi tinggi keyboard](../storage/app/testing/member-refinement/after/390-keyboard-height.png), [agreement dan akhir Profile](../storage/app/testing/member-refinement/after/375-8-bottom.png).

Login aktual Laravel dan consent gate: [Home](../storage/app/testing/member-refinement/after/actual-kol-home.png), [Profile](../storage/app/testing/member-refinement/after/actual-kol-profile.png). Screenshot Profile aktual berupa full-page; posisi sticky nav di tengah gambar merupakan artefak capture full-page, bukan dua navigasi yang dirender.

## Validasi

- `npm run build`: PASS, 18 modules; CSS 34.56 kB / gzip 7.23 kB, JS 62.11 kB / gzip 20.37 kB.
- `npm run check:fe`: PASS. Ini pemeriksaan sintaks JS existing, bukan ESLint; repository tidak menyediakan perintah ESLint.
- `npm run test:fe`: **26 PASS, 0 gagal, 0 skip**. Auth, route, CSRF, status error dan transport tetap lolos.
- `$env:HAI_UI_AUDIT='after'; npm run test:fe:browser`: **78 responsive/state checks PASS**, termasuk **27 kombinasi** dari sembilan tampilan pada **375×812, 390×844, 1440×900**. Mencakup Home, empat tab Tracker, daftar/detail Missions, Rewards dan Profile. Klik lima nav, scroll atas/bawah, kontrol bernama, target sentuh, satu h1, font termuat, shell ≤480px, tidak ada horizontal overflow, posisi nav dan checkbox diperiksa.
- Suite browser yang sama juga menjalankan login, 422 dan input dipertahankan, 429, retry, reload sesi, role guard, logout gagal/berhasil, keyboard, 200% text, check-in, CRUD tracker, unggah/pratinjau privat, pagination, submission/revisi/approval, consent, agreement, privacy, invitation/activation dan regresi Admin. Console exception dan endpoint tak terduga: 0 pada run final. Laporan: `../storage/app/testing/fe-foundation/browser-report.json`.
- Pengujian browser Laravel aktual `node storage/app/testing/check-local-admin.mjs` dengan role Member dan kredensial proses: **PASS** guest guard, login, shell Home, profil, reload sesi, role guard, logout, consent gate. Tidak mengirim form program/profil atau menerima consent. Server awalnya tidak berjalan; sesudah `php artisan serve --host=localhost --port=8000` tes berhasil.
- Percobaan awal Node/Chrome dalam sandbox diblokir `spawn EPERM`/Chrome tidak mulai; run final menggunakan izin proses yang telah diberikan. Audit baseline juga menemukan kebutuhan reset user test sebelum suite login, lalu harness diperbaiki. Semua hasil final di atas benar-benar dijalankan ulang.
- Checker kontras Antislop: putih/terracotta **8.08:1**, terracotta/peach **5.86:1**, teks utama/peach **9.50:1**, teks sekunder/ivory **6.76:1**. Border kontrol/putih **3.86:1**, lulus ambang nonteks 3:1; warna border tidak dipakai sebagai teks normal.
- Tujuh belas pasangan teks tambahan, termasuk hover/pressed/disabled dan seluruh warna status, diperiksa dengan script `antislop-human/contrast-check.py`: semua PASS untuk teks normal; rasio 5.80:1–13.11:1.
- `git diff --check`: PASS, hanya pemberitahuan normalisasi CRLF pada Blade existing. Tidak ada dependency baru.
- Graphify: `query 'Member layout components tokens navigation' --budget 1000`, `update . --no-cluster`, `cluster-only . --no-label`, `diagnose multigraph --json --max-examples 0`: berhasil; 1.413 node, 3.453 edge pascabuild, 91 komunitas. Missing/dangling endpoint 0; self-loop 5, collapsed undirected edge 30. Empat belas file tanpa klasifikasi dilewati. Graph tidak membuktikan perilaku runtime atau semantik PRD; design/storage tetap dikecualikan dan tidak ada ekstraksi semantik eksternal.

## Gate Antislop dan review

- Hard Gate PASS: tidak ada aset/angka/klaim baru, tautan mati atau fitur Phase 2 yang ditambahkan; screenshot, 78 checks, klik alur, status error/empty/loading, target sentuh, keyboard dan build menjadi bukti R-02/03/17/18/23–28/32–40 pada lingkup perubahan.
- Purpose-Gate PASS: tidak ada gradient, glow, glass, ilustrasi atau animasi baru; warna, type, panel, outline icon dan whitespace masing-masing mempunyai alasan dan sumber di atas (R-01/04/06–10/12–14/19/22).
- Liveliness PASS: dials eksplisit, progres/aksi merupakan fokus, terracotta/peach memberi identitas HAI+, ritme panel dan bagian terbuka membedakan prioritas.
- Craftsmanship/Quality Locks PASS: satu sistem token, kontrol semantik dan state tetap bekerja, radius mengikuti skala existing, CTA spesifik, tema terang sesuai desain; tidak menambahkan layout pemasaran atau menyalin identitas Kimaya (C-1–C-5, R-05/11/15/16/20/21/29–31).
- Review source dan caller: `roleLayout`, `table`, `consentPanel`, `programPage`, `trackerPage`, konsumsi CSS dan browser tests ditelusuri. Perubahan payload/authorization/storage/side effect API: tidak ada. Tabel Admin hanya menerima atribut label tambahan; styling reflow aktif pada Member saja.

## File pekerjaan ini

Baru: `resources/css/member.css`, `design/REFERENCE_AUDIT.md`.

Diubah: `resources/css/app.css`, `resources/css/tokens.css`, `resources/js/layouts/shells.js`, `resources/js/components/data.js`, `resources/js/pages/member.js`, `resources/js/pages/program.js`, `resources/js/pages/tracker.js`, `tests/Frontend/browser-check.mjs`. Perubahan lain yang sudah ada di working tree tidak dihapus atau diklaim sebagai pekerjaan refinement ini. Build/screenshot/graph merupakan artefak lokal yang diabaikan Git.

## Batas pemeriksaan

Tidak ada blocker implementasi visual yang tersisa. `PRD_HAIapp.md` tidak tersedia; PDF dipakai. Kebijakan legal lokal belum dikonfigurasi, sehingga perjalanan ber-consent diuji dengan fixture terisolasi; tidak melewati gate atau mengarang persetujuan pada database lokal. Keyboard diuji lewat keyboard browser dan viewport 390×480; keyboard virtual iOS/Android, VoiceOver/TalkBack, safe-area perangkat fisik dan Safari belum diperiksa. Backend regression tidak diulang karena tidak ada perubahan backend pada pekerjaan ini.
