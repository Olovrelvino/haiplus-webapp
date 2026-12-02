# Matriks izin REST HAI+

Audit 27 November 2026. Kolom role mengikuti gate dan query yang terdaftar. Kolom bukti hanya mencantumkan skenario yang benar-benar diperiksa oleh suite. Satu assertion pada suatu route tidak membuktikan perilaku semua route dalam modul itu. Gunakan [inventaris endpoint](API_ENDPOINT_COVERAGE.md) untuk method, middleware, dan celah per route, serta [laporan tes](API_TEST_REPORT.md) untuk kode F/M/S/N.

## Batas peran

- **Guest** dapat mengambil cookie CSRF dan mencoba login. Login hanya berhasil jika kredensial dan status akses valid. Guest tidak memiliki akses data, pembuatan akun publik, undangan mandiri, atau reset password via REST.
- **Member KOL** dengan akun aktif dan minimal satu enrollment approved, active, atau completed dapat masuk. Daftar riwayat diambil dari seluruh enrollment milik akun. Resource dalam enrollment spesifik dibatasi lebih lanjut pada status approved, active, atau completed. Check-in dan submit misi hanya menerima enrollment active. Tracker tidak menambahkan syarat status active atau cek rentang tanggal setelah scope membership berlaku.
- **Admin Operasional** aktif mempunyai akses operasional lintas KOL/program. Gate tidak memeriksa penugasan admin ke program. Query memfilter target role Member di enrollment, check-in, wallet, koreksi dan assignment. Partisipasi dibatasi pada program di URL. Cakupan admin per program/brand perlu keputusan apabila D21 menuntut pemisahan.
- **Role lain tidak didukung.** Implementasi 1 Desember 2026 hanya menerima Member dan Admin Operational. Matriks endpoint terbaru diuji oleh `HaiEndpointRoleMatrixTest`; role yang sudah tidak didukung dicabut pada forward migration tanpa promosi menjadi Ops. [Kontrak terbaru](../backend/API_CONTRACT.md).

## Izin yang terimplementasi dan bukti HTTP

Pada route terlindungi, Guest mendapat 401 jika request mencapai auth middleware. CSRF atau parameter path invalid bisa menghentikan request lebih awal. 403 berlaku pada role yang salah atau consent yang belum diterima. 404 dipakai untuk resource yang tidak termasuk scope atau gagal pencocokan parent. **Absen** berarti tidak ada endpoint untuk tindakan itu. Tanda — berarti izin tidak dimiliki role tersebut.

| Kemampuan | Endpoint | Guest | Member KOL | Admin Operasional | Bukti langsung dan gap |
|---|---|---|---|---|---|
| Bootstrap CSRF, login | E01–E02 | Ambil cookie dan coba login | Login jika akun aktif dan enrollment accessible | Login jika akun aktif | F01/F02/F03/F04 membuktikan bootstrap, CSRF login, kedua role sah dan lima status KOL yang ditolak. |
| Identitas sesi, logout | E03–E04 | — | R diri sendiri dan akhiri sesi | R diri sendiri dan akhiri sesi | F01/F02/F04/F06 dan N01 menguji Guest 401, akses kedua role, penangguhan keikutsertaan, logout dengan CSRF, rotasi token dan cookie lama. |
| Profil | E05–E06 | — | R/U nama, display name, kontak telepon dan handle sosial diri. Email read-only | — | M03/N02 menguji kontrak profil, role negatif, validasi batas, CSRF dan update profil sendiri. |
| Consent | E07–E09 | — | R/C persetujuan berversi. Cabut consent display milik sendiri | — | M03/M08/N03 menguji versi, policy tidak aktif, semua tiga tipe, withdrawal, re-accept dan cakupan per akun. |
| Riwayat program dan Home | E10–E11 | — | R riwayat sendiri. Home sendiri dengan terms | — | M01/M03/M04/N04/N17 menguji riwayat multi-status, scope, Day 1–90, kohort, streak, reminder dan pembatasan terms. |
| Check-in dan histori | E11–E12, E34 | — | C sekali/hari program aktif. R tanggal melalui Home sendiri | R tanggal/waktu/source KOL | M04/N05/N28 menguji tanggal server, retry, scope, prestart, rollback overlap, serta bidang histori Admin. |
| Agreement | E13 | — | R metadata enrollment sendiri | — | M03/N06 menguji role, owner, empty, pagination dan redaksi key. API unggah/unduh/edit/hapus dokumen absen. |
| Berat, aktivitas, foto | E16–E22 | — | R/C catatan sendiri dengan terms dan progress consent. Download foto bertanda tangan dengan parent yang tepat | — | M05/S03/N32–N36 menguji scope baca/tulis, pagination, metadata, validasi, file hilang dan cleanup foto. Penyajian DECIMAL secara lintas driver perlu staging. |
| Assignment untuk Member | E23–E24 | — | R list/detail sendiri. Assignment harus berada dalam enrollment dan program yang cocok | — pada route Member | M06/N09 menguji list/detail, urutan dan overdue. Membership milik caller digabung dengan assignment KOL lain menghasilkan 404. |
| Submission dan revisi Member | E25 | — | C versi bukti sendiri pada to_do/revision, enrollment active dan sesuai deadline/mode. Histori lama tetap ada | — | M06/N09–N12 menguji scope write, kelima mode, late initial/revision, versi, ukuran/MIME dan limiter. |
| Download bukti Member | E26 | — | R aset bertanda tangan. Enrollment → assignment → submission → asset harus cocok | — | N07 membuktikan isi attachment, role, owner/parent, signature, expiry dan file hilang dengan disk palsu. |
| Intake akun KOL | E27 | — | — | C akun inactive dengan role tetap Member. Kredensial acak internal. | M02/N22/N24 membuktikan role, allowlist, duplikat identik, audit dan rollback. Variasi kapitalisasi diterima terpisah di SQLite. Aktivasi akun, pengiriman undangan dan reset absen. |
| Program dan enrollment | E28–E32 | — | — pada route Admin | R program/enrollment KOL, C enrollment invited, approve invited, aktifkan enrollment approved jika akun sudah aktif | F06–F08/M01/S01/S02 dan N23/N25/N26 membuktikan role, pagination, create/approve/activate dan rollback. Edit periode, reject, suspend, complete dan DELETE absen. |
| Wallet / ledger | E14, E33 | — | R saldo dan ledger sendiri dengan terms | R saldo dan ledger KOL by enrollment | M07/S01/N27/N29 membuktikan scope, Guest/Member ditolak di route Admin, staff target 404, urutan dan bentuk data. Pagination halaman kedua belum diuji. |
| Koreksi poin | E35 | — | — | C adjustment atas KOL dengan reason, delegasi aktif, saldo akhir nonnegatif, ledger append-only | M07/N29 membuktikan role, validasi, retry, konflik, flag, saldo dan debit sah serta rollback audit di SQLite. |
| Laporan dan export | E36–E37 | — | — | R rekap per program dan export CSV delapan field non-kesehatan | M07/S02/N30 menguji role dengan rekap dan CSV, filter program, pagination, agregat dan 501 peserta lintas batch. |
| Leaderboard | E15, E38 | — | R ranking program lewat membership sendiri dan terms | R ranking program | M08/N31 menguji weekly/monthly, tie, awal Minggu, consent dan data/program lain. Field dibatasi ke rank/display_name/points. |
| Definisi misi dan assignment | E39–E42 | — | — | R/C/U misi, C assignment. Target approved/active dan satu program dengan misi. Poin bergantung delegasi. | M06/N18–N21 menguji role, scope program, update, target/due, delegasi, audit penugasan dan rollback. Lifecycle publish/deadline serta audit authoring masih terbuka. |
| Antrean/detail/review misi | E43–E45 | — | — pada route Admin | R list submitted, R detail bukti, approve atau request revision dengan komentar. Submission terkini harus milik assignment. | M06/N13–N16 membuktikan queue, preview, role, wrong parent, versi berjalan, poin nol/flag off dan rollback. Reject permanen dan reversal absen. |
| Download bukti Admin | E46 | — | — | R aset bertanda tangan dalam pohon assignment | M06/N08 membuktikan 200 Admin, Member 403, Guest 401, expiry, aset assignment lain dan file hilang. |
| Role, security settings, audit log viewer, rewards, referral | Absen | — | — | — | Tidak terdaftar di REST. Field role disisipkan saat intake/profil/approval dan diabaikan pada M02/M03/F07. Tidak ada test API untuk tindakan yang belum diimplementasi. |

## Authorization pada relasi dan batas data

| Relasi | Pemeriksaan source | Bukti langsung |
|---|---|---|
| Akun → enrollment | `programMemberships()->accessible()->where('public_id', ...)`. Detail di luar scope 404. Riwayat list memakai relasi akun tanpa filter accessible. [User](../../app/Models/User.php#L32) · [MemberProgramController](../../app/Http/Controllers/Api/MemberProgramController.php#L16) | M03 home/agreement lintas KOL. M05 weights lintas KOL. Belum diuji untuk setiap read/write. |
| Enrollment → foto | Lookup berdasarkan `program_member_id` dan UUID foto setelah consent dan `signed`. [TrackerController](../../app/Http/Controllers/Api/TrackerController.php#L127) | M05/S03 membuktikan Guest, role, owner, parent dan signature. |
| Misi → enrollment | `program_id` sama, role Member dan status approved/active saat assign. [OperationalMissionController](../../app/Http/Controllers/Api/OperationalMissionController.php#L51) | M06/N21 membuktikan program salah 404, status target, due UTC, hasil create, duplikat dan audit penugasan atomik. |
| Enrollment → assignment → submission → asset | Query assignment menyamakan program membership/misi dan menambah scope membership bagi Member. Review membatasi UUID submission di dalam assignment. Download memakai join melewati submission. [MissionSubmissionController](../../app/Http/Controllers/Api/MissionSubmissionController.php#L127) · [Query scope](../../app/Http/Controllers/Api/MissionSubmissionController.php#L192) · [Download](../../app/Http/Controllers/Api/MissionSubmissionController.php#L251) | M06/N07–N09/N14–N16 membuktikan detail dan write lintas KOL ditolak, ancestry campuran 404, penolakan versi usang dan rollback review. |
| Program → laporan/ranking | Laporan/CSV memfilter program dan role Member, memakai field whitelist. Ranking membatasi program, status, display consent, jenis event dan periode. [ParticipationController](../../app/Http/Controllers/Api/ParticipationController.php#L47) · [LeaderboardController](../../app/Http/Controllers/Api/LeaderboardController.php#L26) | M07/S02 membuktikan data laporan/CSV, M08 mengecualikan hasil program lain dari ranking. |

R = read, C = create, U = update, D = delete. Aksi cabut consent mengisi `withdrawn_at`. Tidak ada delete resource bisnis lain pada inventaris API.
