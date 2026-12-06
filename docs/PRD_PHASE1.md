# HAI+ Phase 1: registrasi dan akses KOL

Keputusan pengguna 3 Desember 2026. Dokumen ini menggantikan ketentuan registrasi pada `design/reference/PRD_HAIapp.pdf`, alur tautan Admin, serta checkpoint sebelumnya. Ketentuan Phase 1 lain dan invitation akun legacy tetap berlaku. PDF sumber dipertahankan sebagai arsip.

## Alur utama

1. Login menyediakan **Daftar Akun** untuk semua calon KOL.
2. KOL mengisi nama lengkap, email, nomor HP Indonesia, password dan konfirmasinya, BB/TB awal, serta persetujuan kebijakan berversi. Tidak ada invitation, token Admin, OTP, approval akun, atau aktivasi manual pada alur baru.
3. Registrasi berhasil membuat akun `member` berstatus `active`, tanpa membuat sesi login. KOL kembali ke Login dan masuk dengan password sendiri.
4. Server menentukan satu cohort registrasi melalui UUID program, tanggal mulai dan tanggal selesai. Program harus active; hari ini berada dalam periode menurut timezone program; durasi inklusif harus sesuai `duration_days`. Tanggal cohort membatasi penerimaan peserta. Periode pribadi peserta dimulai pada hari enrollment pertama siap digunakan menurut timezone program (Day 1), lalu berlangsung `duration_days` hari inklusif. Untuk program 90 hari, tanggal selesai adalah tanggal mulai ditambah 89 hari.
5. Bila cohort valid, enrollment baru langsung memenuhi status active/joined dan memperoleh onboarding sekali dengan aturan poin existing. Persyaratan consent/agreement existing tetap berlaku bila diperbarui kemudian. Member tidak dapat mengatur role, status, tanggal, program, approval, joined_at atau poin.
6. Bila cohort belum tersedia/invalid/berakhir, akun tetap dibuat dan login tetap berjalan. Dashboard menjelaskan belum ada program aktif, profil dan hak data tetap tersedia. Login berikutnya mencoba enrollment server kembali. Tidak ada pemilihan program acak atau program bebas dari payload.

## Identitas dan data privat

- Email unik setelah trim/lowercase; nomor HP unik setelah normalisasi ke +628. Normalisasi tidak memverifikasi kepemilikan kontak.
- Password mengikuti standar existing: minimal 12 karakter, huruf besar/kecil dan angka, maksimum 72 karakter dan 72 byte. Konfirmasi wajib sama.
- BB awal 20–350 kg dan TB awal 80–250 cm, maksimum dua desimal. Ini validasi teknis input, **bukan standar kesehatan**.
- BB/TB disimpan presisi decimal. Saat enrollment tersedia, baseline terikat enrollment; saat belum ada enrollment, data ditampung privat per akun dan dipindahkan secara atomik saat enrollment pertama. Tidak disalin ke enrollment berikutnya.
- Data legacy tidak diisi otomatis. Baseline yang tidak tersedia atau sudah dihapus tetap null.
- Hanya pemilik dapat membaca baseline. Admin, CSV partisipasi, ranking, audit, log dan notifikasi tidak menerima nilainya.
- Export/delete/retention enrollment existing mencakup BB/TB. Baseline belum terikat program memiliki read/export/delete pemilik, dan retention mengikuti `tracker_retention_days` sejak registrasi. Ledger dan audit tidak dihapus oleh penghapusan tracker.

## Peran Admin dan fitur

Admin existing mengelola KOL, enrollment/periode, status peserta, misi, submission/review, partisipasi dan poin. Semua akun KOL muncul pada daftar akun, termasuk yang belum memiliki enrollment. Admin tidak membuat credential KOL. Approval/invitation yang masih tersedia hanya untuk alur enrollment/akun legacy, bukan syarat registrasi baru. Suspensi atau penolakan enrollment tetap membatasi akses program; login akun baru tidak mengubahnya kembali menjadi active.

Home, tracker aktivitas/berat/foto, Missions, Rewards/Ranking, Riwayat Poin dan Profile memakai API nyata. Baseline registrasi tampil pada Tracker Berat dan Profile pemilik. Loading, error, empty state, toast kanan bawah, konfirmasi hapus dan double-submit guard menggunakan komponen existing. Katalog/redeem hadiah dan fitur Phase 2 tetap tidak diaktifkan.

## Konfigurasi dan verifikasi

`HAI_REGISTRATION_PROGRAM_ID` adalah UUID v4 program existing, `HAI_REGISTRATION_START_DATE` dan `HAI_REGISTRATION_END_DATE` adalah tanggal cohort. Nilai tidak diturunkan dari mockup. PIC tetap menyediakan isi, URL dan versi kebijakan nyata. Konfigurasi kosong bukan izin membuat policy sintetis untuk production.

Kontrak rinci: [API](backend/API_CONTRACT.md). Demo terisolasi: [panduan demo](backend/PHASE1_DEMO.md). Hasil eksekusi dan batas verifikasi: [laporan alur terbuka](backend/OPEN_REGISTRATION_REPORT.md).
