# HAI+ — Phase 1 UI/UX handoff

**Artefak editable:** [HAI-plus-MVP.figcraft](design/HAI-plus-MVP.figcraft)  
**Dasar kebutuhan:** [PRD HAI+ v1.1](design/reference/PRD_HAIapp.md) dan [referensi visual](design/reference/HAI-reference.jpg).  
**Status:** konsep desain Phase 1 untuk review PIC. Semua nama, angka, tanggal, dan konten bukti di frame adalah contoh.

## Arah desain dan token

UI memakai kartu terang, ruang yang lapang, tipografi sederhana, dan CTA terracotta. Referensi gambar dipakai untuk pola mobile shell, urutan konten, dan navigasi lima menu; identitas HAI+ memakai palet PRD sendiri. Ilustrasi header, ikon navigasi/kartu, siluet pratinjau foto, dan grafik dibuat sebagai **layer vektor editable** di FigCraft. Siluet merupakan placeholder, bukan foto peserta.

| Token | Nilai | Fungsi |
|---|---|---|
| Soft cream | `#FCEACA` | latar dan kartu utama beraksen |
| Warm peach | `#FFD597` | status dan bidang pendukung |
| Golden honey | `#F6C46E` | highlight poin nonkritis |
| Deep terracotta | `#823B22` | CTA, navigasi aktif, judul brand |
| White | `#FFFFFF` | form, tabel, dialog |
| Body / border usulan | `#422B23` / `#E7D8C2` | teks dan batas ringan; perlu review brand |

Inter atau sans-serif setara. Judul 24–30px, body 14–16px, label 12–14px. Spacing: 4/8/12/16/24/32px. Radius kartu 12–16px; CTA 14px. Target sentuh interaktif minimal 44×44px. Fokus keyboard harus terlihat dengan outline 2px terracotta dan offset 2px; jangan mengandalkan warna status saja.

## Sitemap dan frame FigCraft

Frame ID dapat dicari langsung di FigCraft. Tautan lokal membuka artefak; link deep-link per frame belum tersedia dari aplikasi FigCraft.

| Halaman | Frame dan ID |
|---|---|
| Tokens & Components | Color tokens `2`; Component inventory `734` |
| Member — auth | Invite `27`, Login `43`, Reset `59` |
| Member — daily | Home `72`, Check-in `97`, Tracker `119`, Activity `144`, History `166`, Weight `188`, Photos `210` |
| Member — missions | Missions `232`, Mission Detail `254`, Submit `276`, Revision `298` |
| Member — rewards/profile | Rewards `320`, Leaderboard `345`, Profile `370` |
| Admin | Dashboard `395`, KOL & Program `424`, Mission Editor `453`, Review Queue `482`, Review Detail `511`, Points Ledger `540`, Leaderboard Admin `569` |
| Super Admin | Users & Roles `598`, Settings `618`, Audit Logs `638`, Security & Access `658` |
| States & Flows | Loading `678`, Empty `685`, Error `692`, Overdue `699`, Pending points `706`, Upload failed `713`, Access denied `720`, Inactive account `727`, Check-in success `1159` |

Member sitemap: `Undangan → Login / Reset → Home ↔ Tracker ↔ Missions ↔ Rewards ↔ Profile`. Tracker membuka Activity, History, Weight, dan Photos. Missions membuka Detail, Submit, dan Revision. Rewards Phase 1 hanya memuat poin, ledger, dan leaderboard; katalog, klaim, voucher, serta referral adalah roadmap Phase 2 tanpa kontrol aktif.

Admin sitemap: `Dashboard → KOL & Program / Missions / Review / Points / Leaderboard`. Super Admin: `Users & Roles / Settings / Audit Logs / Security & Access`.

## Spesifikasi layar

| Layar | Isi dan tindakan utama |
|---|---|
| Invite, Login, Reset | Undangan email hanya untuk KOL approved; email dan sandi; reset melalui email terdaftar. Akun nonaktif menampilkan state khusus. |
| Home | Day 1–90, tanggal, streak, poin, check-in hari ini, shortcut Tracker, dan misi terdekat. Setelah check-in, CTA berubah menjadi status selesai agar tidak tampak dapat dihitung dua kali. |
| Check-in | Aktivitas harian dan catatan opsional; validasi tanggal/cut-off mengikuti keputusan PIC. |
| Tracker, Activity, History | Daftar aktivitas, durasi, catatan, riwayat check-in; tidak ada meal, mood, atau water log. |
| Weight | Entri berat, tanggal, grafik tren sederhana, label **Hanya pemilik**. Perubahan berat tidak menghasilkan poin. Grafik memakai nilai asli dan konteks tanggal, tanpa klaim kesehatan. |
| Photos | Foto depan/samping opsional, label **Hanya pemilik**, unggah aman, state gagal unggah. Foto tidak menghasilkan poin. |
| Missions, Detail | Status To Do / Submitted / Revision / Approved, brief, deliverables, tenggat, poin usulan, syarat bukti. Overdue perlu aturan PIC sebelum aksi final. |
| Submit, Revision | Link dan screenshot; kirim, baca alasan revisi dan riwayat versi, kirim ulang. Poin misi **pending** sampai Admin menyetujui. |
| Rewards, Leaderboard | Saldo dari ledger dipisah dari poin pending dan poin ranking. Weekly/monthly menampilkan nama tampilan serta poin eligible saja. |
| Profile | Identitas KOL, akun sosial, periode program, agreement terlindungi, pengaturan akun/privasi. |
| Admin Dashboard, KOL & Program | Partisipasi, check-in, status peserta approved, periode program, undangan pending; tanpa berat atau foto tubuh. |
| Mission Editor, Review Queue, Review Detail | Brief, poin, deadline dan assignment; antrean submitted/overdue; preview link/screenshot; approve atau revision dengan alasan, identitas reviewer dan jejak versi. |
| Points Ledger, Leaderboard Admin | Event poin, sumber, waktu, status pending/posted; ranking mingguan/bulanan berdasarkan eligibility. Koreksi manual memerlukan alasan dan audit. |
| Super Admin | Role dan akun; parameter program/poin/ranking; audit event; akses khusus yang beralasan, terotorisasi, dan tercatat. Akses data tubuh tidak diberikan otomatis. |

## Komponen dan perilaku

- **Button:** primary terracotta; disabled tetap terbaca; loading mencegah submit berulang. **Field:** label persisten, hint, error per field, status fokus. Bukti link memerlukan validasi URL dan file memerlukan batas jenis/ukuran yang ditetapkan PIC.
- **Card, tabs, status:** kartu putih/cream; tab status Missions dan Weekly/Monthly; status memakai teks selain warna. **Table:** header tetap jelas, baris dapat dibuka dengan keyboard, kolom sekunder boleh dilipat pada lebar sempit.
- **Dialog dan toast:** dialog approve/revision menampilkan dampak dan alasan; toast hasil tindakan tidak menjadi satu-satunya pemberitahuan. **Chart:** label sumbu/tanggal serta ringkasan teks, hanya di area owner.
- **Navigation:** Member memiliki `Home · Tracker · Missions · Rewards · Profile` di bawah, hanya setelah login. Ikon selalu disertai label, menu aktif ditandai garis dan warna, dan setiap item memiliki hotspot 76×76px. Admin memakai sidebar; pada layar sempit berubah menjadi menu yang dapat dibuka. CTA, toast, dialog dan nav tetap di dalam lebar shell Member.

## Prinsip UX yang diterapkan

| Prinsip | Penerapan dalam frame |
|---|---|
| Hierarki dan satu aksi utama | Home `72` menonjolkan Day 28/90 sebagai bar progres, kemudian check-in sebagai CTA. Rewards `320` membedakan `450 PTS` tersedia dari `+50 PTS` pending lewat ukuran dan label. |
| Kenali, jangan mengingat | Lima menu berikon dan berlabel ada di semua layar Member setelah login; Missions `232` memperlihatkan tab status; ikon kartu membantu pemindaian cepat. |
| Status dan umpan balik | Check-in `97` menuju konfirmasi `1159` sebelum Tracker; submission menunjukkan poin pending `706`; Review Detail `511` memisahkan aksi Approve dan Minta revisi. |
| Kendali dan pemulihan | Revision `298` menunjukkan alasan dan jalur kirim ulang; Upload failed `713` menawarkan pilih file lagi; Error `692` menawarkan retry. Input lain tidak boleh hilang saat upload gagal. |
| Privasi sesuai konteks | Weight `188` dan Photos `210` diberi label hanya pemilik; pratinjau foto memakai placeholder abstrak; Admin Dashboard `395` hanya menampilkan partisipasi dan tugas. |
| Aksesibilitas | Navigasi touch 76×76px, ikon selalu punya teks, warna status didampingi kata, fokus keyboard terlihat, dan grafik berat memiliki ringkasan teks. Pemeriksaan interaksi keyboard nyata menunggu frontend. |

Ilustrasi berfungsi sebagai petunjuk konteks dan pemisah area, bukan dekorasi yang mengganti informasi. Gambar pribadi tidak dipakai sebagai materi visual publik atau contoh leaderboard.

## Aturan responsif dan pemeriksaan

Member: `width: 100%`, `max-width: 480px`, terpusat pada viewport ≥768px; tanpa bingkai perangkat. Pada 360/390/430px konten memakai padding 16–24px dan tidak boleh horizontal scroll. Bottom nav dan CTA menjaga safe area; konten vertikal tetap dapat di-scroll saat keyboard tampil. Auth memakai shell sama tanpa bottom nav. Admin/Super Admin memakai kanvas desktop; sidebar 240px pada 1280/1440px, beralih ke menu ringkas pada 768px, tabel dapat scroll atau melipat kolom sekunder.

| Viewport | Target pemeriksaan |
|---|---|
| 360, 390, 430px | shell penuh; judul, CTA, dan lima menu muat; teks panjang membungkus; target sentuh ≥44px |
| 768px | Member terpusat ≤480px; Admin mengubah sidebar/tabel; tidak ada data privat di overview |
| 1280, 1440px | Member tetap ≤480px di tengah; Admin/Super Admin menggunakan sidebar dan tabel penuh |

Frame FigCraft menggunakan acuan Member 390×844 dan Admin 1280×800. Screenshot Home, Missions, Rewards, Photos, Dashboard Admin, Review Detail, dan Users & Roles diperiksa secara visual; layer tree lima halaman, ukuran frame, dan hotspot diperiksa. Pemeriksaan runtime nyata pada keenam lebar, keyboard, scroll, dan upload memerlukan implementasi frontend karena artefak ini adalah desain statis/prototipe.

## State matrix

| State | Lokasi / perilaku |
|---|---|
| Loading | skeleton atau pesan memuat; jangan kirim aksi kedua |
| Empty | Tracker, misi, ledger, leaderboard; jelaskan langkah berikutnya |
| Error | gagal memuat data; retry dengan konteks tanpa membocorkan data |
| Revision | alasan Admin, versi bukti lama, input bukti baru, kirim ulang |
| Overdue | deadline jelas, aksi lanjutan mengikuti kebijakan PIC |
| Pending points | misi Submitted menampilkan poin pending, wallet/ranking belum bertambah |
| Access denied / inactive | pesan sesuai role/status; tanpa pratinjau data terbatas |
| Upload failed | file tidak terkirim; pilihan ulang tanpa menghilangkan input lain |
| Duplicate submission | tombol terkunci selama kirim; hasil ulang merujuk submission yang sama |
| Check-in success | konfirmasi tersimpan `1159`, lalu lanjut ke Tracker; tidak menambah poin dua kali |

## User flows prototipe

1. **Member onboarding** (start frame `27`): undangan email → login (`43`) → Home (`72`) → check-in (`97`) → konfirmasi (`1159`) → Tracker (`119`). Reset (`59`) diakses dari login.
2. **Mission submission & revision** (start `232`): daftar → detail (`254`) → submit (`276`) → poin pending (`706`); Admin dapat meminta revisi → Revision (`298`) → kirim ulang. Semua versi bukti tetap terlacak dalam rancangan perilaku.
3. **Admin review to points** (start `482`): antrean → detail (`511`) → approve → ledger (`540`) → leaderboard (`569`). Kredit poin hanya sekali per approval yang sah; prototipe menggambarkan navigasi, bukan transaksi backend.
4. **Super Admin navigation** (start `598`): Users & Roles ↔ Settings (`618`) ↔ Audit Logs (`638`) ↔ Security & Access (`658`).

Hotspot pada frame merupakan navigasi contoh. Pilihan approve/revision, validasi file, dan perhitungan poin adalah spesifikasi perilaku untuk implementasi, belum simulasi data nyata di FigCraft.

## Keputusan desain, asumsi, dan tindak lanjut PIC

- Data berat dan foto hanya pemilik; Admin hanya melihat identitas tampilan, partisipasi, misi, dan poin yang berhak dilihat. Agreement dan media privat memerlukan kontrol akses tersendiri.
- Contoh undangan memakai email. Contoh leaderboard mingguan memakai Senin–Minggu waktu Asia/Jakarta. Tanggal dan nilai poin contoh tidak menetapkan kebijakan bisnis.
- PIC perlu menyelesaikan PRD D01–D13: aktivasi, periode 90 hari, consent/retensi, batas file, aturan check-in, tenggat/revisi, eligibility poin, ranking, dan hak lihat. D14 menentukan teaser referral; desain Phase 1 menyembunyikan kontrol referral aktif. D15–D19 adalah roadmap Phase 2.
- Logo, font resmi, copy final, serta aturan akses khusus data tubuh menunggu brand/legal/PIC. Jika kebijakan berubah, revisi copy dan state sebelum implementasi.
