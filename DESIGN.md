# HAI+ Design System

Design System v1 untuk HAI+ Phase 1. Pustaka lokal revisi 2 berisi 45 aset yang dapat dipakai ulang, termasuk 13 set varian dan 22 ikon, serta 47 variabel dan 8 text styles. [Buka pustaka FigCraft](design/HAI-plus-Design-System.figcraft)

[PRD HAI+ v1.1](design/reference/PRD_HAIapp.pdf) menjadi sumber fitur, konten, hak akses, dan keputusan PIC. Mockup WEBP terbaru menjadi acuan visual. Nama peserta, angka poin, tanggal, ukuran unggahan, serta SLA pada mockup adalah contoh tampilan. Untuk aturan produk, ikuti PRD Bab 5, 7, dan 14.

## Referensi dan arah

| Kelompok referensi | Keputusan design system |
|---|---|
| [00 Design tokens](design/reference/00%20%C2%B7%20Design%20tokens.webp) | Plus Jakarta Sans, ivory dan terracotta, ikon outline, serta warna status dengan label. Teks sekunder dan batas input memakai warna yang lebih kontras. |
| [Home](design/reference/02%20%C2%B7%20Home.webp) dan [Member di desktop](design/reference/00b%20%C2%B7%20Member%20di%20desktop%201440.webp) | Satu panel progres, CTA check-in yang langsung terlihat, kalender mingguan, dan lima tujuan nav. Shell tetap terpusat di desktop. |
| Login, Tracker, dan Profile, referensi 01/03/04/05/10 | Label input persisten. Narasi privat diletakkan di dekat berat dan foto. Kartu dan daftar berbagi skala ruang yang sama. |
| Misi, Rewards, dan riwayat poin, referensi 06/07/08/09/09b | Status, tenggat, dan poin memakai penanda terpisah. Bukti dan revisi memiliki state pemulihan. Saldo, poin ranking, dan pending tampil terpisah. |
| Admin, referensi 11/11b/12/12b/13 | Sidebar terang, status aktif bertanda, tabel dengan header eksplisit, keputusan review, dan konfirmasi yang menjelaskan dampak. Tabel operasional hanya menampilkan data yang berwenang. |

Tiga JPG awal tetap menjadi referensi ritme mobile, panel fokus, serta daftar berikon. Pilihan visual saat ini mengikuti mockup WEBP HAI+ dan PRD. Energi visual 2/5, ritme 3/5, dan gerak 1/5. Gunakan bidang warna rata, ruang antarbagian, dan ukuran teks untuk membangun hierarki. Cukup satu CTA utama pada satu langkah kerja.

## Menggunakan pustaka

1. Di dokumen kerja, tambahkan file **HAI-plus-Design-System.figcraft** melalui **Add library**. Pustaka dipublikasikan di file lokal agar aset dapat dimuat dari dokumen FigCraft lain.
2. Masukkan aset dari pustaka sebagai **instance**. Pilih varian melalui properti seperti **Tone**, **State**, atau **Kind**. Ubah konten melalui **Label**, **Judul**, **Pesan**, dan properti yang tersedia. Untuk baris navigasi Admin, pilih ikon melalui properti **Ikon**.
3. Pilih variabel sesuai peran dan gunakan text style dari folder **HAI+ / Type**. Ubah aset induk di pustaka untuk perubahan yang perlu mengikuti semua pemakai. Pertahankan tautan instance.

| Halaman FigCraft | Isi |
|---|---|
| **01 · Foundations** | Fondasi visual, swatch per peran, tipografi, grid, skala ruang, radius, dan ikon yang bisa dipakai ulang. Board warna **5**, board tipografi **129**. |
| **02 · Controls** | Tombol, field, checkbox, tombol ikon, tab, filter, dan badge status. Board **240** dan **324**. |
| **03 · Product patterns** | Kalender, progres, nav, kartu misi, daftar, ringkasan poin, tabel, unggahan, state data, konfirmasi, dan tracker privat. Board **394**, **524**, **578**, dan **814**. |
| **04 · Templates** | Contoh komposisi dari instance untuk Home Member 390px **390**, shell Member pada desktop 1440px **854**, dan review Admin 1360px **735**. |

[Prototipe Phase 1 terdahulu](design/HAI-plus-MVP.figcraft) tersedia sebagai arsip. Dokumen UI baru dan pustaka berada di file terpisah supaya perubahan pada komponen induk dapat diterapkan ke instance tanpa menimpa pekerjaan pada dokumen lain.

## UI webapp siap untuk review

Buka [HAI+ Webapp Phase 1](design/HAI-plus-Webapp-Phase-1.figcraft) di halaman **00 · Mulai di sini**. Frame **6823** berisi pintasan berdasarkan peran dan skenario. File memuat 108 frame tingkat atas termasuk layar utama, state, dan contoh viewport. Kontrol serta pola produk memakai instance dari Design System v1. Nama peserta, jumlah poin, dan tanggal pada skenario membantu meninjau alur. Ketentuan akhir tetap mengikuti keputusan PIC pada Bab 14 PRD.

| Lingkup | Halaman FigCraft dan frame kunci |
|---|---|
| Member, PRD UI-01–UI-10 | **01 · Member**. Undangan **407**, Home **451**, check-in selesai **554**, Tracker **769**, grafik privat **1004**, foto privat **6873**, Missions **1324**, kirim bukti **5361**, revisi **5462**, Rewards **1779**, ledger **1887**, dan Profil **2057**. |
| Admin, PRD UI-11–UI-13 | **02 · Admin**. Dashboard **5592**, daftar KOL **2506**, editor **2805**, penugasan **2882**, antrean **3041**, review versi 2 **5073**, persetujuan **5159**, ledger **5925**, dan Reports **3966**. |
| Super Admin, PRD §5.2 dan §6.4 | **03 · Super Admin**. Users & Roles **4069**, Settings **4196**, Audit Logs **6080**, Security & Access **4370**. |
| State dan responsivitas | **04 · State & viewport**. Unggah foto gagal **7091**, bukti gagal **4543**, tenggat lewat **4601**, duplikat pengajuan **4644**, ranking kosong **4686**, misi memuat/gagal **4736 / 4777**, akun belum aktif **4820**, akses ditolak **4830**, sesi berakhir **4840**. |

Publikasi ulang pustaka memindahkan label tanggal terakhir pada grafik privat agar masuk dalam batas kartu. Dokumen UI telah menerima pembaruan tersebut sebagai instance yang masih tertaut. Layout Member diperiksa di frame 360, 390, 430, 768, 1280, dan 1440px. Pada 768px ke atas shell 480px terpusat. Admin juga memiliki contoh rail ringkas 768px dan rail penuh 1280/1440px. Pemeriksaan struktur mendapati 870 tautan prototipe dengan tujuan tersedia serta target klik minimum 44 × 44px. Prototipe memakai snapshot antarlayar. Verifikasi keyboard, validasi input, unggahan, dan transaksi poin memerlukan implementasi web.

## Variabel visual

Nama variabel di FigCraft mengikuti peran. Contoh: variabel **action/primary** memiliki nama web **--hai-color-action-primary**. Gunakan **HAI+ Color** untuk warna dan **HAI+ Scale** untuk ukuran. Versi ini memakai satu tema terang.

| Peran | Variabel dan nilai |
|---|---|
| Permukaan | **surface/canvas** #FFF7EC, **surface/outer** #FCEACA, **surface/card** #FFFFFF, **surface/subtle** #F8F1E6, **surface/ops** #FAF6EF, **surface/selected** #F4E4DA |
| Teks | **text/primary** #422B23, **text/secondary** #6B5248, **text/on-primary** #FFFFFF |
| Aksi | **action/primary** #823B22, **action/hover** #6E2E19, **action/pressed** #5E2915, **action/disabled-bg** #EEE6D9 |
| Batas dan fokus | **border/subtle** #E7D8C2 untuk pemisah, **border/control** #9B7B6B untuk batas input dan tombol sekunder, **focus/ring** #823B22 |
| Aksen | **accent/peach** #FFD597, **accent/honey** #F6C46E |
| Persetujuan | **status/approval-action** #226345 untuk keputusan setujui Admin |

| Status | Teks | Latar | Rasio |
|---|---|---|---:|
| To Do | #6B5248 | #F8F1E6 | 6,40:1 |
| Submitted dan Pending | #405080 | #E5E9F6 | 6,47:1 |
| Revision | #8C4708 | #FAE9D4 | 5,85:1 |
| Approved dan Hanya pemilik | #226345 | #DDEFE5 | 5,97:1 |
| Overdue dan Error | #A12828 | #F8E0DD | 5,86:1 |

Pasangan utama yang diperiksa mencapai 12,34:1 untuk teks utama di ivory, 6,76:1 untuk teks sekunder di ivory, 8,08:1 untuk teks putih di terracotta, dan 3,86:1 untuk batas field di putih. Target minimum 4,5:1 untuk teks biasa dan 3:1 untuk fokus serta batas yang diperlukan untuk mengenali kontrol. Gunakan label atau ikon untuk menyertai sinyal warna. Overdue menandai tenggat dan dapat muncul bersama status misi.

## Tipografi dan ukuran

Gunakan **Plus Jakarta Sans**, dengan fallback **system-ui, sans-serif**. Simpan satu judul halaman yang jelas. Terapkan angka tabular pada posisi peringkat dan kolom angka saat implementasi web.

| Text style | Ukuran / line-height | Weight |
|---|---:|---:|
| display | 36 / 44px | 800 |
| heading-1 | 28 / 36px | 800 |
| heading-2 | 24 / 32px | 700 |
| heading-3 | 20 / 28px | 700 |
| title | 16 / 24px | 700 |
| body | 14 / 20px | 500 |
| button | 14 / 20px | 700 |
| label | 12 / 16px | 600 |

- Ruang mengikuti **4, 8, 12, 16, 20, 24, 32, 40, 48px**. Gunakan 4–8px untuk label dan bantuan, 12–16px di komponen, dan 24–32px antarbagian.
- Radius **8px** untuk elemen kecil, **12px** untuk kontrol, **16px** untuk kartu, **20px** untuk panel fokus. Gunakan garis tipis dan pemisahan ruang untuk pengelompokan.
- Ikon outline berada pada kotak **20px** dengan garis **1,75px**. Kontrol berikon memiliki nama aksesibel. Area interaksi minimum **44 × 44px**, tombol utama dan input standar **48px**.
- Member memakai satu kolom, lebar mengikuti viewport sampai maksimum **480px**. Padding konten **16px** pada 360–390px dan **20px** mulai 430px. Nav tetap berada di shell. Sisakan ruang gulir untuk nav dan safe area. Layar login memakai shell yang sama dengan area konten penuh.
- Admin memakai rail **264px** dan padding konten **24–32px** saat muat. Ubah split view menjadi daftar lalu detail pada lebar sempit. Tampilkan kolom inti dan letakkan detail tambahan di tampilan baris. Jaga overflow horizontal tetap di area tabel bila dibutuhkan.

## Pemakaian komponen

| Komponen | Aturan |
|---|---|
| **Action / Button** | Primary untuk aksi utama, Secondary untuk kembali atau batal, Approve untuk persetujuan Admin, Danger untuk aksi destruktif. Gunakan Focus, Loading, dan Disabled sesuai keadaan. Saat loading, kunci pengiriman ganda dan beri label yang menjelaskan proses. |
| **Form / Text field**, **Checkbox**, **Upload** | Tampilkan label, nilai, dan bantuan di tempat yang sama. Saat validasi gagal, pertahankan masukan yang sudah valid. Gunakan batas ukuran dan tipe file yang disetujui untuk konteks foto atau bukti misi. |
| **Navigation / Member bar**, **Admin item**, **Tab and filter** | Member memakai Home, Tracker, Missions, Rewards, Profile. Beri tanda aktif yang terbaca tanpa mengandalkan warna. Tab memindah panel. Filter menyaring daftar yang sedang terbuka. Gunakan tombol menu berlabel dan fokus yang kembali ke pemicu pada rail ringkas. |
| **Status / Mission** dan **Indicator** | To Do, Submitted, Revision, Approved menjelaskan siklus misi. Overdue, Hanya pemilik, dan Poin pending menjelaskan kondisi tambahan. Poin misi masuk saldo setelah approval. Saldo dan poin ranking memakai sumber dan cakupan yang berbeda. |
| **Data / Mission card**, **List row**, **Review table row** | Prioritaskan judul, status, tenggat, dan aksi. Gunakan judul atau label tindakan yang spesifik. Selaraskan header dan isi tabel. Untuk review, tampilkan bukti yang berwenang dan versi pengajuan. |
| **Data / Program progress** dan **Week calendar** | Hitung hari, persentase, dan sisa hari dari periode peserta yang sama. Kalender menampilkan konteks satu minggu. Nyatakan status hari ini, tersimpan, atau terlewat dalam teks aksesibel. |
| **Data / Private trend** dan **Private photo pair** | Batasi akses ke pemilik. Foto depan/samping opsional. Sertakan tanggal, satuan kg, dan riwayat tekstual pada grafik. Berat dan foto tidak menghasilkan poin atau muncul di leaderboard maupun Admin. |
| **Feedback / Inline**, **Data state**, **Confirmation** | Tampilkan loading, empty, atau error sesuai data. Pesan error menyebut tindakan pemulihan. Konfirmasi menjelaskan dampak persetujuan dan perubahan poin. Minta alasan saat Admin meminta revisi. |

Gunakan kontrol HTML semantik dan fokus visual 2px dengan offset 2px saat implementasi. Urutan Tab mengikuti urutan baca, dialog mendukung Escape dan mengembalikan fokus, dan status asinkron diumumkan dengan cara yang dapat dipahami pembaca layar. Gunakan pengurangan gerak sesuai preferensi perangkat.

## Verifikasi

Pustaka diperiksa pada board kontrol, pola produk, Home 390px, desktop 1440px, dan review Admin 1360px. Nav Home 390px memakai lima target setinggi 64px. Uji di dokumen FigCraft terpisah berhasil memuat pustaka lokal, memasukkan tombol sebagai instance, mengganti varian ke Approve/Focus, dan mengubah labelnya. Screenshot mengonfirmasi tampilan fokus, hierarki kartu, serta pemisahan status.

Komposisi template menunjukkan desain dan state. Uji browser, perilaku keyboard nyata, validasi form, unggah, dan aturan poin dilakukan saat frontend dan backend tersedia. Validasi viewport Member mengikuti PRD pada 360, 390, 430, 768, 1280, dan 1440px.
