# Audit HAI+ Phase 1 dan Phase 2

Tanggal audit: 1 Desember 2026, Asia/Jakarta. Workspace: `C:/laragon/www/hai_plus`.

Arsip kondisi sebelum implementasi perbaikan. Status setelah pekerjaan backend ada di [laporan implementasi](../backend/IMPLEMENTATION_REPORT.md); kebutuhan frontend dan bukti production tetap dinilai terpisah.

Mode: audit only. Tidak ada perubahan source aplikasi, migration, database aplikasi, konfigurasi, feature flag, dependency, atau deployment. Laporan ini merupakan artefak baru. Eksekusi suite menghasilkan log testing, cache PHPUnit, dan file fixture pada storage testing. Data pengujian SQL hanya memakai SQLite `:memory:` yang sudah diverifikasi. Tidak ada pengujian terhadap staging atau production.

## 1. Ringkasan kondisi Phase 1 dan Phase 2

**Aplikasi belum layak menerima KOL sungguhan.** Backend alur inti sudah tersedia dan memiliki pengujian yang cukup luas. Namun, frontend webapp belum tersedia, akun KOL baru tidak memiliki jalur aktivasi, kebijakan produksi belum lengkap, dan kesiapan lingkungan target belum terbukti.

Phase 1 memiliki 46 endpoint: 22 Member, 20 Admin Operational, dan empat autentikasi/sesi. Phase 2 menambah 29 endpoint: 15 Member dan 14 Admin Operational. Inventory runtime dan logger mengonfirmasi total 75 pasangan method/path, tanpa menghitung HEAD otomatis sebagai endpoint tambahan.

| Area | Kondisi aktual | Status |
|---|---|---|
| Backend Phase 1 | Login, enrollment, approval, home, tracker privat, submission/revision/review, wallet, ranking, consent, dan rekap tersedia. Aktivasi akun, pengaturan poin menyeluruh, reversal misi, lifecycle peserta, dan layanan privasi masih memiliki gap. | PARTIALLY VERIFIED |
| Backend Phase 2 | D15 sampai D19 tersedia sebagai implementasi provisional. Validasi server, transaksi, idempotency, snapshot, serta pemeriksaan owner/parent tersedia. | VERIFIED untuk skenario lokal yang dijalankan; REQUIRES PIC DECISION untuk penggunaan nyata |
| Frontend Member/Admin | Route web hanya mengembalikan halaman bawaan Laravel. `resources/js/app.js` hanya berisi komentar `//`. FigCraft dan mockup merupakan artefak desain. | NOT IMPLEMENTED |
| Role staf lama | Pada waktu audit role ini dapat login dan memakai identitas sesi, tanpa modul administrasi sistem dan tanpa hak Ops otomatis. Keputusan implementasi terbaru menghapus dukungannya dan menonaktifkan akun terkait melalui migration. | NOT IMPLEMENTED pada audit awal; dihapus dalam implementasi terbaru |
| Integrasi WhatsApp/SMS/OTP | Tidak ada endpoint, challenge OTP, pengiriman undangan, atau provider. | NOT IMPLEMENTED |
| Database lokal aktual | Pembacaan hanya-baca ditolak sebelum query: MySQL error 1524, `Plugin 'mysql_native_password' is not loaded`. Nilai poin dan status migration aktual tidak berhasil dibaca. | REQUIRES ENVIRONMENT VALIDATION |
| Produksi | Tidak ditemukan bukti restore drill, rehearsal migration pada data representatif, load test, deployment, atau UAT yang disahkan. | NOT TESTED / REQUIRES ENVIRONMENT VALIDATION |

### Dokumen dan urutan acuan

Kedua dokumen yang diminta tersedia dan dibaca memakai `C:/laragon/bin/git/mingw64/bin/pdftotext.exe -layout`:

1. `C:/HAIplus_webapp/Support/terms/HAI+ — WEB APPLICATION DEVELOPMENT BRIEF.pdf`. Acuan kebutuhan bisnis. SHA-256: `EFDEA68516BD0C14470101F7C79AAA2B066CD6D14D3BFB4E0E61AD057C24B42A`.
2. `C:/HAIplus_webapp/Support/terms/REPORT PHASE 1 & 2.pdf`. Acuan kondisi implementasi dan testing terdahulu. SHA-256: `9C3393F7F26D2A168359B15D636309B2BFB017F00BAF7FF89D7DDB6EBDFFB00A`.

PRD lokal `design/reference/PRD_HAIapp.pdf`, `DESIGN.md`, `README.md`, kontrak `docs/phase2/API_CONTRACT.md`, dan `docs/phase2/PROVISIONAL_POLICIES.md` dipakai sebagai penjelas. Dokumen tersebut tidak menggantikan brief asli atau keputusan PIC. Nominal dari fixture dan mockup tidak dianggap aturan bisnis.

Brief asli menyebut semua nominal poin sebagai usulan. Dua baris nominal pada halaman fisik 3 terpecah menjadi `+10` dan `0`. Audit mempertahankan catatan format tersebut; nominal final tetap memerlukan PIC.

Laporan PDF terdahulu sesuai dengan jumlah endpoint dan hasil runner standar saat ini. Namun, klaim regresi perlu dibedakan berdasarkan command: runner standar lulus, sedangkan `php artisan test` pada audit ini gagal di dua self-test logger. Detail ada di bawah.

### Metode dan batas verifikasi

Graphify dipakai untuk orientasi, lalu source ditelusuri langsung. Grafik lokal bertanggal 30 November 2026 berisi 976 node, 2.027 edge, dan 78 komunitas. Query awal memiliki keterbatasan heuristik relasi; `explain` kemudian menunjukkan pemanggil dan lokasi source yang relevan. Grafik bukan bukti runtime, isi PDF, atau seluruh relasi dinamis Laravel.

Perintah Graphify aktual:

```text
graphify query "authentication member consent checkin mission point reward redemption voucher referral notification scheduler" --budget 1800
graphify explain "RewardRedemption"
graphify explain "User"
```

Eksekusi memakai CLI `C:/Users/genji/.local/bin/graphify.exe`. Tidak ada rebuild/update karena source tidak diubah. Tidak ada ekstraksi semantik eksternal atau upload kode. Laporan grafik existing mencatat biaya ekstraksi 0 input token dan 0 output token; audit ini tidak menjalankan ekstraksi baru.

Source yang diperiksa mencakup seluruh controller API, ketiga model domain, middleware, provider Gate/rate limiter, helper domain, scheduler, routes, konfigurasi terkait, migration domain, seeder, base test, suite API, dan harness MySQL. Vendor yang diperiksa terbatas pada jalur penyajian file dan printer pengujian. Tidak dilakukan audit setiap baris dependency atau audit visual seluruh frame FigCraft. Beban diasumsikan mencakup beberapa KOL dan staff yang melakukan retry/aksi bersamaan. Angka volume dan SLA belum diberikan.

### Arti status

| Status | Penggunaan dalam laporan |
|---|---|
| VERIFIED | Bukti source dan/atau eksekusi mendukung klaim dalam cakupan yang disebutkan. Bukan jaminan seluruh kombinasi keadaan. |
| PARTIALLY VERIFIED | Ada bagian yang terbukti, tetapi alur atau skenario lain masih kurang. |
| NOT IMPLEMENTED | Jalur yang diperlukan belum tersedia pada source/route yang diperiksa. |
| NOT TESTED | Audit tidak memiliki hasil eksekusi untuk skenario tersebut. |
| REQUIRES PIC DECISION | Ketentuan bisnis atau kebijakan belum disahkan. |
| REQUIRES ENVIRONMENT VALIDATION | Memerlukan akses atau bukti runtime lingkungan terkait. |

### Pengujian yang benar-benar dijalankan

Sebelum suite yang menulis fixture, audit membaca `phpunit.xml`, `tests/TestCase.php:17`, dan `tests/Feature/TestingDatabaseIsolationTest.php:10`. Guard menolak config cache dan konfigurasi berbahaya sebelum provider boot, memetakan seluruh koneksi SQL ke SQLite memory, serta menonaktifkan Redis. Tidak ada config cache pada workspace. Penggunaan koneksi eksplisit dan efek eksternal ditelusuri; upload suite memakai storage palsu.

| Command / pemeriksaan | Hasil audit ini | Tes / assertion | Batas |
|---|---|---:|---|
| `php artisan test --filter=TestingDatabaseIsolationTest --no-output` | VERIFIED, PASS; ada warning duplikasi opsi `--no-output` dari runner | 1 / 30 | Pemeriksaan read-only, semua koneksi SQL memory. |
| `php vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --filter TestingDatabaseIsolationTest --no-output` | VERIFIED, PASS | 1 / 30 | Pemeriksaan langsung tanpa warning duplikasi Artisan. |
| `./scripts/api-test.ps1 -Scope Api` | VERIFIED, PASS; exit 0 | 105 / 1.627 | 0 gagal, 0 skip; 75/75 endpoint terpanggil. Durasi logger 25.103,837 ms. |
| `php artisan test` dengan `PAO_DISABLE=true` hanya pada proses audit | Regresi selesai, exit 1 | 123 / 1.783 | 121 PASS, 2 FAIL, 0 SKIP. Dua kegagalan pada self-test logger, bukan endpoint bisnis. Durasi logger 17.103,290 ms. |
| `./scripts/api-test.ps1 -Scope Regression` | VERIFIED, PASS; exit 0 | 123 / 1.808 | 123 PASS, 0 FAIL, 0 SKIP. Durasi logger 16.845,347 ms. |
| Probe printer via PHP stdin dan `Symfony\Component\Process\Process` | VERIFIED | Dua perbandingan proses | Fixture negatif memang exit 1. Sentinel sintetis tidak muncul tanpa Collision, tetapi muncul dengan `COLLISION_PRINTER=DefaultPrinter`. |
| Dua probe HTTP melalui base test existing, PHP stdin | VERIFIED; run final exit 0 | Dua skenario tambahan, tidak masuk hitungan suite | SQLite memory dan storage palsu. Mengonfirmasi unduh storage generik tanpa sesi serta ranking sesudah koreksi. Tidak membuat file test permanen. |
| Pembacaan PDO database lokal, target diperiksa `APP_ENV=local`, loopback, schema `hai_plus` | REQUIRES ENVIRONMENT VALIDATION | Tidak ada query data berhasil | Koneksi gagal error 1524. Tidak mengganti plugin, user DB, atau konfigurasi. |

Probe tambahan pertama sudah menghasilkan kedua observasi, tetapi cleanup gagal karena registry PHPUnit belum diinisialisasi. Probe kemudian diulang dengan `PHPUnit\TextUI\Configuration\Builder`; hasil sama dan cleanup selesai, exit 0. Run awal bukan dilaporkan sebagai tes lulus.

Log aktual utama:

- API: `storage/logs/api-testing/20261201-035158-19100-f8d60901.jsonl`.
- Artisan gagal: `storage/logs/api-testing/20261201-035245-15620-cca66bed.jsonl`.
- Runner regresi lulus: `storage/logs/api-testing/20261201-035356-20752-9ea3e372.jsonl`.

Angka antar-run tidak dijumlahkan sebagai tes unik. Respons 4xx dan 5xx dalam suite mencakup skenario penolakan dan injected failure yang diharapkan. Coverage 75/75 berarti route dipanggil, bukan seluruh branch, business rule, atau kombinasi role/state terbukti.

Bukti MySQL terdahulu juga diperiksa langsung: log `storage/logs/api-testing/20261130-043131-7224-6bafbee5.jsonl` mencatat 40 PASS, 391 assertion, 0 FAIL, 0 SKIP, dan nol endpoint API. Suite mencakup 24 kasus service/concurrency, pengujian safety/schema, serta smoke non-API. Harness `tests/MySql/PhaseTwoTestCase.php:72` menunggu dua worker benar-benar tertahan pada lock InnoDB melalui `performance_schema.data_lock_waits` pada baris 117. Ini bukti historis concurrency, bukan bukti seluruh HTTP API pada MySQL.

Audit tidak menjalankan ulang harness MySQL karena membuat instance/schema disposable persisten, sementara sesi ini dibatasi audit tanpa perubahan database. Tidak dilakukan fallback ke database development. Full HTTP parity MySQL, konkurensi Phase 1, browser, staging, dan production tetap NOT TESTED pada audit ini.

## 2. Kesesuaian PDF dengan implementasi aktual

Semua endpoint di tabel memakai awalan `/api`, kecuali dinyatakan lain. Singkatan path `{m}` berarti UUID enrollment milik Member.

### Phase 1

| Kebutuhan brief | Implementasi aktual dan bukti | Status / batas |
|---|---|---|
| Akses hanya KOL approved | `SessionController::store()` (`app/Http/Controllers/Api/SessionController.php:20`), `User::canAccessHai()` (`app/Models/User.php:67`), dan `ProgramMember::scopeAccessible()` (`app/Models/ProgramMember.php:15`). Login memerlukan akun active dan enrollment approved/active/completed. Tidak ada route registrasi publik. | VERIFIED untuk pembatasan; status akun baru masih tertahan aktivasi. |
| Authentication dan role | `POST /login`, `GET /me`, `DELETE /session`, `GET /csrf-cookie`. Gate eksplisit di `app/Providers/AppServiceProvider.php:27`. Tes `HaiFoundationTest`, `HaiMemberCoverageTest`, dan `HaiSecurityTest`. | VERIFIED untuk suite lokal; cookie/proxy produksi REQUIRES ENVIRONMENT VALIDATION. |
| Intake KOL, enrollment, approval | `ProgramMemberController::storeAccount/store/approve`, baris 22, 58, 113. Akun baru inactive, password acak internal; enrollment invited lalu approved. | PARTIALLY VERIFIED. Intake hanya nama/email, belum HP. |
| Aktivasi akun | `/admin/program-members/{programMember}/activation` memanggil `activate()` baris 133, tetapi mensyaratkan `users.status=active` lebih dahulu. Yang diaktifkan adalah enrollment. | NOT IMPLEMENTED untuk aktivasi akun/kredensial, invitation, OTP, dan recovery. |
| Pengelolaan status dan periode | Tanggal enrollment harus sesuai `programs.duration_days`; default schema 90. Status suspended/completed/rejected ada dalam schema. | PARTIALLY VERIFIED. Tidak ada REST edit periode, suspend, reject, atau complete. |
| Home, Day 1 sampai Day 90 | `GET /member/programs/{m}/home`; `MemberProgramController::home()` baris 31 memasok day, timezone, checkin_dates, streak, reminder, dan wallet. Durasi bukan hardcode 90 pada controller. | VERIFIED untuk data API dan fixture; kalender/shortcut UI NOT IMPLEMENTED. |
| Check-in dan timezone | `checkin()` baris 84 memakai tanggal server dalam timezone program, hanya active dalam periode, lock enrollment, unique peserta/tanggal. Retry mengembalikan entri yang sama. | VERIFIED untuk skenario suite; aturan cut-off/backdate/toleransi REQUIRES PIC DECISION. Stress concurrency MySQL Phase 1 NOT TESTED. |
| Streak dan histori | `home()` baris 38 menghitung rangkaian tanggal; `ParticipationController::checkins()` baris 46 memberi histori Admin. Tes `HaiMissionCoverageTest::test_home_calculates_each_cohort_and_keeps_only_owned_pending_mission_reminders()` (`tests/Feature/Api/HaiMissionCoverageTest.php:289`) dan tes boundary pada `HaiMvpApiTest`. | PARTIALLY VERIFIED. Tidak mengklaim semua perpindahan zona dan boundary sudah diuji. |
| Berat dan aktivitas | `TrackerController::weights/storeWeight/activities/storeActivity`, baris 18, 32, 49, 59. Field owner ditentukan server; histori dipaginasi. | VERIFIED untuk create/read dan validasi lokal. Grafik UI, koreksi/hapus NOT IMPLEMENTED. |
| Foto tubuh privat opsional | `TrackerController::storePhoto/download`, baris 95 dan 132; `PrivateMedia::validationRules/download`, baris 10 dan 21. MIME/ukuran/image, file key internal, signed URL lima menit, consent dan owner/parent. | PARTIALLY VERIFIED karena jalur generik storage F03. API download khusus lulus tes lintas owner/role/signature. |
| Mission, brief, deadline, evidence | `OperationalMissionController::store/update/assign`, baris 31, 41, 51. `MissionSubmissionController::store()` baris 56 mendukung link, screenshot, both/either/none, serta kebijakan keterlambatan. | PARTIALLY VERIFIED. Publish/archive lifecycle tidak ditegakkan; authoring tanpa audit F07. |
| Submission, approval, revision | Versioned submission, hanya versi terbaru dapat direview, status to_do/submitted/approved/revision. `MissionSubmissionController::review()` baris 128, endpoint `/admin/mission-assignments/{assignment}/submissions/{submission}/review`. | VERIFIED untuk alur inti dan penolakan retry; pembatalan approval dan reversal misi NOT IMPLEMENTED. |
| Wallet dan ledger | `PointWalletController::wallet/adjust`, baris 72 dan 27. Saldo dari ledger, manual adjustment beralasan, idempotent, tidak boleh membuat saldo negatif. | PARTIALLY VERIFIED. Adjustment hanya wallet; tidak bertaut sumber kredit dan tidak memperbaiki ranking F04. |
| Weekly/monthly leaderboard | `LeaderboardController::show()` baris 26: timezone program, minggu Monday/Sunday, bulan kalender, consent tampilan nama, tie rule, dan batas hasil. Hanya event partisipasi yang disaring. | VERIFIED untuk skenario suite; konfigurasi produksi dan fairness reversal masih terbuka. |
| Profile dan histori program | `MemberProfileController::show/update` baris 11 dan 20; `MemberProgramController::index()` baris 16. Allowlist nama, tampilan, telepon, akun sosial. | PARTIALLY VERIFIED. Telepon belum canonical/unique/verified. |
| Consent dan privasi | `MemberConsentController::store/withdrawDisplay`, baris 29 dan 55; `MemberConsent::accepted()` baris 19. Consent berversi dan reacceptance tersedia, publikasi nama dapat dicabut. | PARTIALLY VERIFIED. Isi kebijakan, retensi, permintaan data dan penghapusan belum selesai. |
| Agreement | `MemberProgramController::agreements()` baris 75 mengembalikan metadata versi/status. Private file key tidak keluar. | NOT IMPLEMENTED untuk upload/download/signing agreement melalui aplikasi. |
| Admin Operational | Rekap partisipasi, CSV lintas batch, intake, assignment/review, wallet dan Phase 2 tersedia. `ParticipationController::report/export`, baris 55 dan 28. Tidak ada route Ops untuk raw berat/foto. | PARTIALLY VERIFIED. Dashboard UI dan scope staff per program belum tersedia. |
| Role staf lama | Pada saat audit, `User::canAccessHai()` menerima role staf tambahan untuk sesi; gate Ops hanya operational_admin. Role tambahan itu dicabut oleh keputusan pengguna setelah audit. | Dibatalkan dari scope implementasi terbaru. |

### Phase 2

| Domain | Business logic yang ditemukan | Bukti / status |
|---|---|---|
| D15 katalog | Reward per program, voucher/discount/gift, active/archive, periode penawaran, point_cost, stock/reserved, quota per enrollment, minimum hari, terms, voucher_valid_days, fulfillment manual. Katalog tidak menjamin saldo/stok cukup; claim memeriksa ulang. | `RewardController::validated/memberIndex/update/destroy`, `app/Http/Controllers/Api/RewardController.php:104`, `:23`, `:62`, `:81`. VERIFIED untuk tes; katalog nyata REQUIRES PIC DECISION. |
| D16 create claim | Akun dan enrollment active, periode valid, owner/program cocok, saldo cukup, stock tersedia dan quota. Debit, claim, reservasi, audit dalam satu transaksi dengan lock dan retry deadlock. | `RewardRedemption::claim()`, `app/Support/RewardRedemption.php:12`; `POST /member/programs/{m}/reward-claims`. VERIFIED untuk suite lokal; concurrency MySQL didukung log historis. |
| D16 transisi | Approve, reject, cancel, reverse, fulfill, expire. Pending cancel/reject refund; issued reversal perlu flag; gift fulfilled terminal. Replays terminal tidak menggandakan audit/refund. | `RewardRedemption::transition()` baris 79; `POST /admin/reward-claims/{claim}/transitions`. VERIFIED untuk skenario suite; aturan final REQUIRES PIC DECISION. |
| D16 stok/refund | Pending mereservasi; approve mengurangi stock dan reserved; cancel/reject pending melepas reserved; issued reversal restock; expiry issued tidak restock. Refund bertaut debit via `reversal_of_id`, dengan key unik. | `RewardRedemption::approve/refund`, baris 161 dan 180. VERIFIED. Refund expiry default false dan disnapshot. |
| D17 voucher | Public UUID v4 lowercase; kode terpisah 128-bit, 32 HEX uppercase; available/used/expired. Verifikasi oleh Ops aktif dengan UUID, code, key dan reason. Lock, cek expiry/claim/member, anti-double-use, audit. | `VoucherController::verify()`, `app/Http/Controllers/Api/VoucherController.php:40`; `VoucherLifecycle::useVoucher()` baris 12. VERIFIED. Integrasi vendor/barcode scanner NOT IMPLEMENTED. |
| D18 referral | Code unik; kandidat email ASCII; HMAC dengan secret khusus; cegah self-referral dan duplikasi per program; status submitted/under_review/approved/rejected/joined. Joined harus enrollment aktif program sama, email cocok, joined_at valid sesudah submit; bonus sekali dan non-ranking. | `ReferralWorkflow::submit/review/contactHash`, `app/Support/ReferralWorkflow.php:39`, `:80`, `:13`. VERIFIED untuk fixture. Deduplikasi berdasarkan orang/HP dan jalur kontak Ops belum lengkap. |
| D19 notifikasi | In-app untuk status misi, claim, referral. Inbox owner, read/unread dan unread_count; preferensi reminder default false. Payload publik allowlist, tidak membawa raw tracker/bukti. | `InAppNotificationController::index/update/updatePreferences`, `app/Http/Controllers/Api/InAppNotificationController.php:17`, `:36`, `:60`; `InAppNotification::send/publicPayload`, baris 14 dan 51. VERIFIED untuk suite. |
| D19 scheduler | `hai:phase2-tick` expire claim dan reminder opt-in. Jadwal 15 menit, withoutOverlapping(10). Reminder hari lokal, event key unik, recheck opt-out/check-in saat delivery. | `app/Console/Commands/PhaseTwoTick.php:19`, `routes/console.php:11`, `InAppNotification::reminderEligible()` baris 81. VERIFIED untuk pemanggilan command dalam tes; scheduler OS dan monitoring REQUIRES ENVIRONMENT VALIDATION. |
| Kanal eksternal | Tidak ada WA/SMS/email/push, pengiriman invitation referral, atau integrasi fulfillment otomatis. Penyerahan hadiah manual. | `docs/phase2/PROVISIONAL_POLICIES.md:65`, routes dan helper domain. NOT IMPLEMENTED. Tidak menganggap shipping/payment sebagai kewajiban brief. |

## 3. Rekonsiliasi reward points

### Nilai PDF dibanding source dan konfigurasi

Nominal di bawah adalah usulan brief halaman fisik 2 dan 3. Audit tidak mengesahkan nilai menjadi kebijakan produksi.

| Sumber poin | Tabel brief asli | Implementasi kode/konfigurasi | Pengaturan Admin | Kesimpulan |
|---|---:|---|---|---|
| Complete onboarding | +50 | Tidak ada event onboarding, evaluator kelengkapan, atau kredit otomatis. | Tidak ada API/UI point rule umum. | NOT IMPLEMENTED; definisi selesai dan eligibility ranking REQUIRES PIC DECISION. |
| Daily check-in | +10 | `MemberProgramController.php:112` membaca `point_rules` aktif berdasarkan effective_from/effective_until. Tidak hardcode 10. Bila tidak ada rule, check-in tetap tersimpan tanpa kredit; dua rule overlap membatalkan transaksi dengan 503. | Tabel sudah ada, CRUD Admin belum ada. | PARTIALLY VERIFIED; nilai DB aktual belum terbaca. |
| Weekly reflection | +30 | Dapat dimodelkan melalui mission generik; tidak ada mapping jenis reflection ke 30, formulir khusus, atau jaminan frekuensi mingguan. | Bobot per mission dapat diedit Ops jika delegasi aktif. | PARTIALLY VERIFIED sebagai kemampuan mission; bentuk dan batas frekuensi REQUIRES PIC DECISION. |
| Healthy habit challenge | +40 | Mission generik dapat dikonfigurasi; tidak ada mapping wajib ke 40 atau event khusus. | Sama dengan mission. | PARTIALLY VERIFIED; jenis kegiatan yang boleh diberi poin perlu PIC. |
| Approved Instagram Story | +50 | Review approved mengambil `missions.point_value`, bukan nilai otomatis per type. Kredit hanya setelah approval, satu key per assignment. | `OperationalMissionController::values()` baris 87, bergantung delegasi. Belum ada dashboard. | Approval VERIFIED; kesamaan nominal PARTIALLY VERIFIED. |
| Approved Instagram Reels/TikTok | Format PDF `+10` lalu `0` | Tidak hardcode nominal; memakai bobot mission. PRD turunan menuliskan usulan +100. | Per mission jika delegasi aktif. | REQUIRES PIC DECISION untuk konfirmasi +100 dan salinan tabel yang tidak terpotong. Jangan dibaca otomatis sebagai +10. |
| Submit approved content insights | +30 | Approval mission generik; tidak ada mapping insights ke 30 atau dependency wajib ke konten induk yang sudah approved. | Per mission jika delegasi aktif. | PARTIALLY VERIFIED; hubungan dengan konten induk perlu didefinisikan dan diuji. |
| Successful KOL referral | Format PDF `+10` lalu `0` | `hai_phase2.referral_bonus=0`, cap=0. Snapshot bonus saat submit; kredit setelah Approved + Joined dan sesuai cap. PRD turunan menyebut usulan +100. | Environment/config, bukan API/UI Admin. | Kondisi kredit VERIFIED; nominal final REQUIRES PIC DECISION. |

Angka fixture sengaja bervariasi untuk menguji aturan dinamis, misalnya referral 30 pada `tests/Feature/Api/HaiReferralTest.php:12`, reward cost 10 pada `HaiPhaseTwoTestCase.php:35`, dan rule check-in 5 pada `HaiMemberCoverageTest.php:131`. Angka tersebut bukan bukti nominal produksi menyimpang.

### Nilai database dan frontend

Pembacaan aktual direncanakan hanya melalui SELECT atas `point_rules`, agregat `missions.point_value`, agregat ledger, status migration, serta metadata schema. Guard membatasi target ke lingkungan local, loopback, dan schema `hai_plus`. PDO gagal pada autentikasi sebelum SELECT pertama. Karena itu, audit tidak dapat menyatakan tabel kosong, migration sudah diterapkan, atau nominal DB sesuai PDF. Tidak ada perubahan autentikasi DB untuk melanjutkan audit.

Frontend tidak memiliki kalkulasi atau tampilan nominal aplikasi yang dapat direkonsiliasi. Mockup memuat contoh angka sesuai `DESIGN.md:5`; angka desain dikecualikan dari pemeriksaan nominal bisnis.

### Integritas pemberian, koreksi, dan pengecualian

| Pemeriksaan | Hasil dan bukti | Status |
|---|---|---|
| Endorsement hanya setelah approval | `MissionSubmissionController::review()` baris 148 menerbitkan kredit saat decision approved dan points > 0. Revision/submitted tidak mencetak kredit. | VERIFIED |
| Tidak ada kredit ganda check-in/misi | Unique peserta/tanggal, unique ledger idempotency_key, lock dan final state. Tes retry serta rollback tersedia. | VERIFIED untuk suite lokal; MySQL concurrency khusus Phase 1 NOT TESTED. |
| Debit/refund reward sekali | Key reward-debit/reward-refund, `reversal_of_id` UNIQUE, state transition dan transaksi. `RewardRedemption.php:180`, migration `2026_11_30_000009...php:28`. | VERIFIED |
| Koreksi manual terlacak | Reason, actor, before/after balance dan transaksi baru tersedia. Key sama/payload berbeda ditolak. | VERIFIED untuk wallet; linkage kredit dan ranking masih gap F04. |
| Pembatalan approval misi | Review hanya approved/revision dan hanya assignment submitted. Tidak ada endpoint disqualify/reverse. Manual adjustment tidak mengisi `reversal_of_id`. | NOT IMPLEMENTED |
| Referral masuk wallet, tidak ke leaderboard | Ledger referral `ranking_eligible=false`, `ReferralWorkflow.php:139`. Ranking hanya daily_checkin/mission_approved, `LeaderboardController.php:52`. Tes referral menambahkan kredit ranking terpisah dan memastikan bonus tidak ikut. | VERIFIED |
| Penurunan berat, konsumsi produk, upload foto tubuh tanpa poin | Tracker tidak menulis ledger; tidak ada event konsumsi produk atau kalkulasi kilogram-ke-poin. Upload foto bukan syarat check-in. | VERIFIED untuk jalur tracker yang ada. |
| Penegakan jenis mission yang boleh diberi poin | `type` berupa string bebas, bukan daftar sumber poin yang disahkan. Tidak ada guard semantik terhadap mission berjudul/berjenis kegiatan tubuh. | PARTIALLY VERIFIED. Jangan menyimpulkan seluruh authoring mustahil dipakai untuk kegiatan terlarang; tetapkan taxonomy/SOP. |
| Nominal dapat diatur Admin | Bobot mission dapat didelegasikan. General point_rules, bonus/cap referral dan konfigurasi ranking belum dikelola melalui Admin Dashboard. | NOT IMPLEMENTED secara menyeluruh. |

Temuan ranking dapat direproduksi: kredit mission approved +50 menghasilkan ranking 50. Adjustment -50 menghasilkan wallet 0 tetapi ranking tetap 50. Ini bukan kesalahan pemisahan wallet dan ranking pada redemption normal. Masalahnya adalah tidak tersedianya jalur koreksi kredit partisipasi yang dibatalkan.

## 4. Temuan bug dan keamanan berdasarkan tingkat risiko

Prioritas P0 di sini berarti penghalang penggunaan nyata. P0 tidak otomatis berarti eksploitasi kritis. Tidak ditemukan bukti insiden atau pengambilan data peserta asli.

### F01. Frontend operasional belum tersedia

Prioritas P0, gap fungsi. Status NOT IMPLEMENTED. Penanggung jawab Developer/IT; PIC dan Ops menentukan scope UAT.

KOL dan Ops belum dapat menjalankan aplikasi melalui UI. `routes/web.php:5` hanya melayani `/` dengan `welcome`; `resources/js/app.js:1` hanya komentar. `DESIGN.md` dan FigCraft menunjukkan rancangan, bukan implementasi frontend. Dampaknya mencakup login, kalender, grafik, submission, reward, profile, dan seluruh dashboard Admin. Endpoint backend tersedia tetapi belum memiliki klien aplikasi.

Tindak lanjut: implementasikan frontend scope rilis dan sambungkan ke API existing, termasuk CSRF bootstrap, refresh token setelah login, error/empty/loading, state 409/429/503, serta penyimpanan key retry per operasi. Audit ini tidak membuat frontend.

### F02. Akun KOL baru tidak mempunyai jalan aktivasi

Prioritas P0, gap onboarding. Status NOT IMPLEMENTED. Penanggung jawab Developer/IT; PIC memilih kanal dan SOP, Ops mengelola data approved.

`POST /api/admin/member-accounts`, `ProgramMemberController::storeAccount()` (`app/Http/Controllers/Api/ProgramMemberController.php:22`), menerima name/email dan membuat akun inactive dengan password acak. `activate()` baris 133 hanya mengaktifkan enrollment setelah akun sudah active. `POST /api/login`, `SessionController::store()` baris 20, memakai email/password. Tidak ada route aktivasi akun, OTP, invitation consume, recovery, atau perubahan telepon terverifikasi.

`MemberProfileController::update()` (`app/Http/Controllers/Api/MemberProfileController.php:25`) menerima telepon string bebas. Migration `2026_11_27_000001_create_hai_tracker_and_agreements.php:13` tidak memberi unique phone atau phone_verified_at. Akibatnya variasi 08/628/+628 belum disatukan dan nomor duplikat tidak dicegah.

Tindak lanjut: alur KOL approved berbasis undangan pada bagian 5. Tidak perlu registrasi Member publik. Jangan mengatasi gap melalui update langsung status/password database.

### F03. Route storage generik melewati pemeriksaan sesi dan owner

Prioritas P1, keamanan privasi; wajib ditutup sebelum file peserta nyata. Status VERIFIED untuk perilaku lokal. Penanggung jawab Developer/IT dan Infrastructure.

`config/filesystems.php:35` menunjuk `storage/app/private`, tetapi baris 36 mengaktifkan `serve=true`. Laravel mendaftarkan `GET /storage/{path}` (`storage.local`) tanpa middleware auth. `FilesystemServiceProvider::serveFiles()` (`vendor/laravel/framework/src/Illuminate/Filesystem/FilesystemServiceProvider.php:83`) mengarah ke `ServeFile::__invoke()` (`vendor/laravel/framework/src/Illuminate/Filesystem/ServeFile.php:25`). Jalur tersebut memeriksa relative signature dan keberadaan file, tanpa sesi, role, consent, parent enrollment, atau owner.

Probe dengan storage palsu dan URL relative bertanda tangan valid menghasilkan HTTP 200 untuk guest, dengan isi fixture privat diterima. URL dibuat oleh signer server dalam probe; audit tidak membuktikan penyerang dapat memalsukan signature atau mendapatkan URL tersebut dari API HAI+. API download HAI+ menghasilkan signed route yang berbeda dan tetap memeriksa owner. Namun, bila generic storage link diterbitkan atau bocor, pemegangnya dapat mengunduh tanpa kontrol akun. Pencabutan akses akun/consent tidak diperiksa oleh route generik ini.

Tindak lanjut terkecil: hentikan generic serving pada disk privat dan gunakan route download terotorisasi existing. Verifikasi route cache, storage path, document root dan proxy pada target. Jangan hanya mengandalkan kerahasiaan URL. Tidak ada perubahan konfigurasi dalam audit.

### F04. Koreksi atau pembatalan poin partisipasi tidak memperbaiki ranking

Prioritas P1, integritas reward dan fairness. Status VERIFIED untuk observasi; reversal misi NOT IMPLEMENTED. Penanggung jawab Developer/IT; PIC menentukan aturan pemeringkatan setelah koreksi.

`POST /api/admin/program-members/{programMember}/point-adjustments` memanggil `PointWalletController::adjust()` (`app/Http/Controllers/Api/PointWalletController.php:27`). Semua adjustment diberi `ranking_eligible=false` pada baris 61 dan tidak ditautkan ke kredit asal. `LeaderboardController::show()` (`app/Http/Controllers/Api/LeaderboardController.php:52`) hanya menghitung event daily_checkin/mission_approved dengan delta positif. `MissionSubmissionController::review()` baris 128 tidak menyediakan reverse/disqualify sesudah approved.

Probe memory: kredit mission +50, ranking awal 50; adjustment -50 HTTP 201, wallet akhir 0, ranking akhir 50. Jika kredit salah tetap dipakai untuk menentukan pemenang, koreksi wallet saja tidak menyelesaikan ketidakadilan. Adjustment juga ditolak bila membuat wallet negatif, sehingga kredit salah yang sudah dibelanjakan memerlukan kebijakan sengketa tersendiri.

Tindak lanjut: sediakan reversal bertaut kredit asal dan definisikan pengaruhnya terhadap periode/ranking, sambil mempertahankan histori append-only. Jangan mengubah row ledger lama. Kebijakan atas poin yang sudah dibelanjakan perlu PIC.

### F05. Pengaturan reward points belum memenuhi kebutuhan Admin Dashboard

Prioritas P0 untuk pengesahan aturan dan P1 untuk implementasi pengaturan. Status PARTIALLY VERIFIED / REQUIRES PIC DECISION. Penanggung jawab PIC dan Developer/IT; Ops hanya mengubah pengaturan yang didelegasikan.

Brief bagian 4 meminta seluruh nominal dapat dikonfigurasi melalui Admin Dashboard. Pada saat audit hanya `missions.point_value` yang dapat diedit melalui API dengan flag delegasi, `OperationalMissionController::values()` (`app/Http/Controllers/Api/OperationalMissionController.php:87`). Daily check-in memakai point_rules tanpa CRUD; onboarding tidak mempunyai event; referral memakai config environment (`config/hai_phase2.php:14`). `routes/api.php:91` belum memuat API general point rule atau pengaturan administrasi sistem.

Konfigurasi efektif local: check-in/adjustment/delegasi mission false; mission_ranking_eligible dan seluruh setting ranking null. Versi/URL tiga policy tidak terisi; ukuran/MIME upload tidak terisi. Semua gate Phase 2 false, bonus/cap 0, dan referral hash key tidak tersedia. Ini perilaku menahan fitur sesuai desain provisional, bukan alasan untuk menyalakannya saat audit.

Tindak lanjut: PIC mengesahkan tabel nominal, event/frekuensi, ranking eligibility, dan tanggal efektif. Developer menyediakan pengaturan terotorisasi dan audit perubahan, termasuk snapshot historis. Isi data nyata setelah DB dapat direkonsiliasi, tanpa mengganti aturan secara diam-diam.

### F06. Lifecycle privasi dan agreement belum lengkap

Prioritas P0 sebelum data tubuh nyata. Status NOT IMPLEMENTED untuk layanan yang hilang / REQUIRES PIC DECISION untuk kebijakan. Penanggung jawab PIC bersama pihak legal, Developer/IT, dan Infrastructure.

`TrackerController` hanya menyediakan create/list/download. Tidak ada endpoint koreksi/hapus tracker, ekspor data subjek, proses permintaan penghapusan, atau retention job pada routes. `MemberProgramController::agreements()` (`app/Http/Controllers/Api/MemberProgramController.php:75`) hanya mengembalikan metadata. `MemberConsentController` menyimpan versi acceptance dan pencabutan publikasi nama, tetapi policy effective local kosong.

Tindak lanjut: putuskan tujuan, akses, retensi, correction/deletion dan pengecualian ledger/audit; lengkapi alur agreement yang disetujui. Uji pemulihan backup agar tidak menghidupkan kembali data yang seharusnya dihapus tanpa proses rekonsiliasi. Audit ini tidak menyimpulkan kepatuhan hukum.

### F07. Lifecycle dan audit authoring misi belum ditegakkan

Prioritas P1. Status VERIFIED dari source untuk gap tersebut; ketentuan lifecycle REQUIRES PIC DECISION. Penanggung jawab Developer/IT dan PIC/Ops.

`POST /api/admin/missions` dan `PUT /api/admin/missions/{mission}`, `OperationalMissionController::store/update()` (`app/Http/Controllers/Api/OperationalMissionController.php:31`, `:41`), langsung menulis tabel tanpa `AuditLog::record()`. `values()` baris 92 dan 95 menerima type/status sebagai string. `assign()` baris 58 memeriksa target/program, tetapi tidak memeriksa status published. Query Member pada `MissionSubmissionController::assignments()` baris 195 juga tidak menyaring lifecycle misi.

Kasus konkret: misi berstatus draft yang diberi assignment tetap terlihat dan dapat diproses melalui alur assignment. Perubahan bobot/brief oleh Ops tidak mempunyai histori audit authoring. Kredit yang sudah terbit tetap menyimpan delta lama, tetapi alasan perubahan master tidak tercatat.

Tindak lanjut: PIC menentukan draft/published/archived dan timing perubahan brief/bobot. Developer menegakkan status yang disepakati dan mengaudit create/update, termasuk kegagalan audit yang harus rollback. Pertahankan pola assignment/review yang sudah diaudit.

### F08. Operasional status peserta dan administrasi sistem belum tersedia melalui aplikasi

Prioritas P1 untuk scope rilis. Status NOT IMPLEMENTED. Penanggung jawab Developer/IT; PIC menetapkan pembagian izin.

Pada saat audit, `ProgramMemberController` menyediakan create/list/approve/activate, tetapi belum edit periode atau transisi suspend/reject/complete. Schema menyimpan status tersebut pada `2026_11_27_000000_create_hai_foundation.php:25`. `User::canAccessHai()` (`app/Models/User.php:67`) dan tes suspension menghormati penolakan setelah status diubah. Gate `app/Providers/AppServiceProvider.php:29` hanya memberi Ops hak route Admin; role staf tambahan saat itu tidak memiliki modul sendiri. Implementasi terbaru menambah lifecycle KOL dan mencabut role tambahan tersebut.

Tindak lanjut: sediakan tindakan minimum untuk lifecycle peserta dan administrasi akses yang disepakati, lengkap alasan, audit, dan pengujian sesi yang sudah terbuka. Akses raw tubuh tetap dibatasi sesuai consent dan kepemilikan.

### F09. Identifikasi kandidat referral belum cukup untuk alur operasional mandiri

Prioritas P2, kebutuhan proses dan privasi. Status PARTIALLY VERIFIED / REQUIRES PIC DECISION. Penanggung jawab PIC/Ops dan Developer/IT.

`ReferralController::FIELDS` (`app/Http/Controllers/Api/ReferralController.php:15`) hanya mengembalikan ID referral/referrer, status, bonus dan timestamp. Email kandidat disimpan sebagai HMAC pada `ReferralWorkflow::submit()` baris 50; tidak ada kontak plaintext, pengiriman invitation, atau API pencarian kandidat untuk staff. `review()` memerlukan candidate_program_member_id saat joined. Ops harus memperoleh identitas/enrollment kandidat dari proses lain. Deduplikasi email mencegah alamat yang sama, tetapi tidak membuktikan dua email berbeda milik orang yang berbeda.

Tindak lanjut: tetapkan jalur pencocokan kandidat yang sah, informasi minimum yang boleh dilihat Ops, serta identitas canonical yang dipakai untuk deduplikasi. Jangan membuka hash atau kontak ke seluruh pengguna. Peralihan onboarding ke nomor HP juga memerlukan keputusan hubungan antara identitas telepon dan referral berbasis email existing.

### F10. Jalur Artisan dapat menampilkan nilai privat saat tes gagal

Prioritas P1 untuk keamanan log pengujian dan keandalan regresi. Status VERIFIED. Penanggung jawab Developer/IT.

`tests/Unit/ApiTestLoggerTest.php:40` menguji redaksi subprocess; baris 87 menguji seleksi kosong. `php artisan test` menambahkan `COLLISION_PRINTER=DefaultPrinter` melalui `vendor/nunomaduro/collision/src/Adapters/Laravel/Commands/TestCommand.php:305`. Subprocess pada kedua tes hanya mengatur PAO_DISABLE, sehingga mewarisi printer Collision. Subscriber pada `vendor/nunomaduro/collision/src/Adapters/Phpunit/Subscribers/EnsurePrinterIsRegisteredSubscriber.php:78` tetap memasang printer ketika variabel tersedia, walaupun PHPUnit memakai `--no-output`.

Reproduksi terkontrol: fixture negatif tanpa Collision tidak menampilkan sentinel sintetis. Fixture yang sama dengan DefaultPrinter menampilkan sentinel. Akibatnya assertion redaksi gagal; output tambahan juga membuat parsing JSON seleksi kosong gagal. Tidak ada credential peserta asli dipakai pada reproduksi. JSONL logger terpisah tetap tersanitasi; masalah berada pada native terminal printer.

Runner `scripts/api-test.ps1` tanpa environment Collision yang diwariskan lulus 123/1.808. Karena command mandatory Artisan gagal 121/123, audit tidak menyatakan seluruh jalur regresi hijau. Tindak lanjut: isolasikan environment printer subprocess atau samakan mekanisme runner aman; uji ulang kedua jalur tanpa melemahkan assertion. Jangan menyimpan transkrip native yang mengandung nilai fixture privat.

### F11. Database lokal tidak dapat dipakai untuk rekonsiliasi data

Prioritas P1 untuk lingkungan local; bukan bukti kerusakan production. Status REQUIRES ENVIRONMENT VALIDATION. Penanggung jawab Developer/IT atau pengelola database.

Target local dipilih dari `.env`, dibatasi ke loopback/schema `hai_plus`. PDO menolak koneksi dengan error 1524 dan pesan plugin mysql_native_password tidak dimuat. Query terhadap point_rules, missions, ledger, migration, FK/index, atau metadata kolom belum berjalan. Tes SQLite tetap dapat berjalan karena guard tidak memakai koneksi lokal tersebut.

Tindak lanjut: pemilik environment menyelesaikan autentikasi DB melalui proses terpisah yang diotorisasi, lalu ulangi SELECT dan cocokkan nilai efektif. Audit tidak mengubah plugin, credential, server, atau akun MySQL. Nilai DB aktual tetap belum diketahui.

### F12. Bukti production readiness dan batas akses staff belum lengkap

Prioritas P0 sebagai release gate, P2 untuk keputusan scope staff. Status REQUIRES ENVIRONMENT VALIDATION / REQUIRES PIC DECISION. Penanggung jawab Infrastructure dan Developer/IT; PIC menyetujui scope dan UAT, Ops menyiapkan SOP.

Tidak ada bukti eksekusi backup/restore, migrasi representatif, load test atau UAT dalam artefak yang diperiksa. `docs/phase2/PROVISIONAL_POLICIES.md` bagian migrasi memuat rencana, bukan hasil rehearsal. `routes/console.php:11` mendaftarkan scheduler aplikasi, tetapi tidak membuktikan task OS berjalan. Queue config database juga tidak membuktikan worker aktif; notifikasi in-app saat ini ditulis sinkron.

Gate Ops di `app/Providers/AppServiceProvider.php:29` bersifat global. Misalnya `GET /api/admin/rewards`, `RewardController::index()` (`app/Http/Controllers/Api/RewardController.php:40`), dan `GET /api/admin/program-members`, `ProgramMemberController::index()` baris 96, tidak membatasi staff ke program assignment tertentu. Ini bukan IDOR Member atau pelanggaran role yang terbukti; kebutuhannya bergantung keputusan program/brand PIC. Jika staff seharusnya hanya menangani program tertentu, kontrol tersebut belum ada.

Tindak lanjut: penuhi checklist bagian 8 dan tetapkan cakupan staff sebelum rilis lintas program/brand. Jangan menganggap APP_DEBUG=true dan HTTP pada environment local sebagai bukti konfigurasi production yang sama.

### Pemeriksaan teknis lintas fitur

| Aspek | Bukti dan hasil | Batas / status |
|---|---|---|
| RBAC | Gate exact role sebelum Phase 2 flag; role staf lama tidak mewarisi Ops. `HaiPhaseTwoSecurityTest::test_all_phase_two_routes_require_authentication_and_exact_role`. | VERIFIED untuk matriks historis yang diuji; kini hanya dua role didukung. |
| IDOR dan isolasi Member/program | Enrollment di-resolve melalui user, nested resource/parent dicek, reward terikat program. Signed API links tetap perlu auth/owner. | VERIFIED untuk API yang diuji; pengecualian storage generik F03. |
| CSRF | Routes API berada dalam middleware web. Tes mengaktifkan pemeriksaan request forgery dan menguji token hilang/salah. | VERIFIED pada Laravel test client; browser/proxy target belum diuji. |
| SQL injection | Query Builder/Eloquent dan binding; raw SQL yang diperiksa berupa ekspresi/kolom statis, bukan konkatenasi input pengguna. | PARTIALLY VERIFIED dari penelusuran source, tanpa penetration test eksternal. |
| XSS | Data aplikasi disajikan sebagai JSON; tidak ada UI HAI+ yang merender brief/notes/URL. | NOT TESTED untuk DOM/stored XSS frontend. Klien harus escape teks dan membatasi skema link. Tidak menyatakan aman total. |
| Upload | image + MIME + size terkonfigurasi, file key buatan storage, akses attachment privat, cleanup bila DB gagal. | VERIFIED untuk fixture. Malware scan, EXIF policy, quota total dan izin disk target belum terbukti. |
| Kebocoran respons/CSV | Field allowlist dan public ID; raw tracker tidak masuk rekap Ops. CSV hanya public UUID/status/tanggal/agregat. | VERIFIED untuk suite. |
| Error API/log | `ApiErrorResponse::sanitize()` baris 14 dan handler QueryException `bootstrap/app.php:30` menjaga error DB generik dan header rate limit. | VERIFIED untuk tes DB error. Seluruh exception non-DB, streaming failure, proxy/cache/log platform belum teruji. |
| PK/FK/index | Migration domain memakai id()/foreignId()->constrained(), unique check-in, assignment, version, key ledger/claim, kandidat dan notification. | VERIFIED pada source dan SQLite; unsigned BIGINT MySQL didukung tes historis subset schema. Database local aktual belum terbaca. |
| UUID | PublicId::PATTERN v4 lowercase, payload/path validation, default generator SQLite/MySQL, backfill lalu NOT NULL/UNIQUE. | VERIFIED pada suite migration memory. Tidak menjamin semua format UUID yang ditulis langsung oleh DBA otomatis divalidasi. |
| Transaksi dan locking | Claim/refund/voucher/referral/notification dan review memakai DB transactions/locks. Race test Phase 2 memeriksa contention InnoDB nyata. | VERIFIED lokal/historis sesuai cakupan; seluruh operasi Phase 1 concurrent di MySQL NOT TESTED. |
| Ledger append-only | API menambah transaksi dan tidak menyediakan edit/delete row ledger; reversal reward mempertahankan debit. | VERIFIED pada jalur aplikasi. Hak akun database untuk mencegah update/delete langsung REQUIRES ENVIRONMENT VALIDATION. |
| SQLite/MySQL | Generator UUID berbeda per driver; Phase 2 key lowercase menekan beda collation; DATE lokal dan UTC timestamp dipisah. | PARTIALLY VERIFIED. SQLite tidak membuktikan row locking InnoDB, unsigned bounds, collation, atau seluruh serialisasi MySQL. |
| Frontend/API | Kontrak same-origin session/CSRF ada, API lulus fixture. | NOT IMPLEMENTED untuk integrasi UI; E2E browser NOT TESTED. |

## 5. Evaluasi onboarding dan OTP KOL

### Perbandingan alur yang diminta dengan kondisi aktual

| Tahap | Dukungan sekarang | Status |
|---|---|---|
| Ops memasukkan KOL dan HP | Intake name/email tersedia; phone tidak diterima pada intake. | PARTIALLY VERIFIED |
| Ops menyetujui KOL | Approval enrollment invited menjadi approved dan diaudit. | VERIFIED |
| Approved, pending activation | Dapat direpresentasikan oleh enrollment approved + user inactive, tetapi tidak ada activation workflow atau label UI. | PARTIALLY VERIFIED |
| Undangan WA/SMS | Tidak ada provider, delivery job, atau invitation resource. | NOT IMPLEMENTED |
| OTP verify | Tidak ada challenge, verify/consume, TTL, attempt/resend control. | NOT IMPLEMENTED |
| Nomor Indonesia canonical +62 | Field phone bebas; tidak ada normalizer, unique canonical, atau phone_verified_at. | NOT IMPLEMENTED |
| Profil dan persetujuan sebelum Active | API profile/consent ada untuk akun yang sudah mendapat akses. Belum tersedia sesi aktivasi terbatas untuk akun inactive. | PARTIALLY VERIFIED |
| Active lalu akses Member | User active + membership accessible diperlukan; aktivasi user belum tersedia. | PARTIALLY VERIFIED |

### Rekomendasi alur utama

Pertahankan onboarding tertutup. Ops membuat identitas KOL dan enrollment, lalu menyetujui KOL. Sistem membuat undangan yang terikat akun approved dan nomor HP terdaftar. KOL memverifikasi OTP, melengkapi profil dan persetujuan dalam akses aktivasi terbatas. Sistem mengaktifkan akun/enrollment secara atomik setelah seluruh syarat terpenuhi. Setiap tahap mencatat audit. OTP tidak boleh membuka akun Member untuk nomor yang tidak pernah disetujui.

Rancangan ini mengikuti permintaan audit. Brief mewajibkan akses hanya untuk KOL approved, tetapi tidak menetapkan WA/SMS sebagai satu-satunya metode. Pemilihan provider, angka TTL/attempt/resend, dan recovery masih memerlukan keputusan terpisah. Tidak ada nilai keamanan sementara yang diaktifkan oleh audit.

| Kebutuhan database/API/frontend berikutnya | Usulan minimum, belum diimplementasikan |
|---|---|
| Identitas HP | Canonical +62, unique untuk nomor yang telah diikat ke akun sesuai kebijakan nullable; phone_verified_at; simpan pending number secara terpisah saat perubahan. Periksa duplikasi existing sebelum menambah unique, jangan menghapus/menggabungkan akun otomatis. |
| Normalisasi | `08...`, `628...`, dan `+628...` mengarah ke canonical `+628...`. Validasi setelah normalisasi, tolak negara lain dan input ambigu. Spasi/pemisah yang diterima perlu ditentukan. Panjang/prefix mengikuti cakupan nomor seluler Indonesia yang disetujui, bukan regex buatan dari contoh. |
| Undangan | Resource UUID, akun/enrollment target, tujuan yang terikat, hash token undangan acak, expiry, revoked/consumed timestamps, dan actor penerbit. Nomor/secret tidak boleh terekspos di URL atau audit. |
| Challenge OTP | Terikat invitation + tujuan + purpose + attempt; verifikasi provider atau secret terproteksi bila dikelola sendiri. Konsumsi satu kali atomik, cek expired/revoked/approved kembali, dan tolak replay. Jangan menyimpan atau mencetak OTP plaintext pada log. |
| Send/resend/verify | Endpoint aktivasi terbatas untuk akun approved; named limiter per invitation, nomor yang di-hash, IP dan anggaran global. Tetapkan TTL, cooldown, batas kirim dan salah verifikasi. Resend tidak boleh membuka percobaan tanpa batas. |
| Enumerasi dan brute force | Respons publik generik untuk nomor tidak dikenal/tidak approved, tanpa status akun yang membocorkan daftar KOL. Lindungi retry, delivery callback, dan biaya pengiriman; verifikasi signature callback provider. |
| Profil/consent | API dan UI aktivasi terbatas untuk melengkapi profil dan policy versi aktif sebelum akses Member penuh. Jangan melonggarkan Gate semua akun inactive agar onboarding bisa berjalan. |
| Aktivasi akhir | Transaksi memeriksa approved, phone verified, profil/consent lengkap; aktifkan user dan enrollment sesuai periode; audit before/after dan rotasi sesi. Ulang consume tidak boleh mencetak onboarding points ganda. |
| Recovery/perubahan HP | Verifikasi kepemilikan baru dan otorisasi akun lama atau recovery staff dengan bukti/alasan; cegah perubahan lewat PATCH profile biasa. Revoke invitation/challenge/sesi lama sesuai kebijakan. OTP nomor baru saja tidak cukup membuktikan pemilik akun lama. |
| Audit | Invitation created/sent/failed/revoked, challenge failure/consumed, activation, recovery dan number change. Simpan actor, waktu, outcome dan correlation ID aman; tetapkan akses/retensi tanpa OTP, token, atau nomor mentah. |
| Pengujian | Variasi format, collision nomor, akun nonapproved, expired/reused OTP, resend/attempt race, cross-invitation, callback palsu, account recovery, rollback, session fixation dan idempotent onboarding credit. Saat ini NOT TESTED karena endpoint belum tersedia. |

### WhatsApp OTP dibanding SMS OTP

Perbandingan berikut memakai dokumentasi resmi yang diperiksa pada 1 Desember 2026. Twilio digunakan sebagai contoh dokumentasi mekanisme, bukan provider yang sudah dipilih atau terpasang.

| Aspek | WhatsApp OTP | SMS OTP |
|---|---|---|
| Integrasi | Memerlukan sender bisnis dan authentication template sesuai platform/provider; ada proses setup dan validasi template. [Dokumentasi template](https://www.twilio.com/docs/verify/verification-templates). | Memerlukan layanan SMS verification, routing dan persyaratan sender/destinasi provider yang dipilih. Kesiapan rute Indonesia tetap harus diuji. [Verify channel](https://www.twilio.com/docs/verify/fallback-scenarios). |
| UX | Memerlukan WhatsApp pada nomor tujuan dan koneksi data. Berguna bila seluruh KOL memang dapat menerima kanal tersebut. | Dapat diterima tanpa aplikasi WhatsApp atau paket data, selama layanan seluler dan rute pengiriman tersedia. |
| Risiko | Pengambilalihan akun/perangkat dan penipuan OTP tetap perlu ditangani; verifikasi pengiriman bukan bukti approval KOL. | Risiko SIM swap/porting dan pengambilalihan nomor perlu dinilai. NIST memperlakukan PSTN out-of-band sebagai restricted dan menganjurkan pemeriksaan indikator pergantian SIM/perangkat. [NIST SP 800-63B-4](https://pages.nist.gov/800-63-4/sp800-63b.html). |
| Kompleksitas operasional | Template/sender dan kegagalan karena nomor tidak memakai WhatsApp harus ditangani. Fallback SMS bukan asumsi universal; bergantung skenario/provider. | Lebih sedikit kebutuhan aplikasi penerima, tetapi delivery, sender registration, fraud pengiriman dan retry tetap perlu dikelola. |
| Keamanan aplikasi | Perlu single-use, expiry, attempt budget, anti-enumerasi dan pembatasan biaya yang sama. WA tidak menggantikan server-side authorization. | Kontrol yang sama; limiter provider tidak menggantikan limiter dan eligibility di HAI+. [Verify limits](https://www.twilio.com/docs/verify/api/rate-limits-and-timeouts). |
| Biaya | Minta penawaran rute Indonesia: setup/sender/template, biaya pesan atau verifikasi, retry, fallback, pajak dan minimum komitmen sesuai provider. | Minta penawaran biaya SMS/verifikasi, sender/operator, retry, pesan gagal, pajak dan minimum komitmen. Tidak ada angka harga yang diasumsikan. |

Rekomendasi: bila tim sudah mempunyai sender WhatsApp resmi dan template yang siap, gunakan WA sebagai kanal utama dengan fallback SMS yang dikendalikan dan diuji. Bila belum, managed SMS verification dapat menjadi jalur awal untuk dievaluasi sambil menyiapkan WA. Keputusan akhir mengikuti delivery pilot kepada nomor Indonesia, waktu setup, dukungan provider dan penawaran biaya. Ini rekomendasi bersyarat, bukan klaim WA selalu lebih murah atau SMS selalu lebih aman.

Untuk MVP, hindari membangun dua mesin OTP sendiri. Satu layanan verification terkelola dapat mengurangi kode pengelolaan challenge, tetapi HAI+ tetap wajib membatasi aktivasi kepada undangan KOL approved. TTL/token resend provider perlu dicocokkan; dokumentasi Twilio menyebut token dapat tetap sama selama validity sampai verifikasi berhasil, sehingga jangan mengasumsikan setiap resend membatalkan kode lama. [Token validity](https://www.twilio.com/docs/verify/api/rate-limits-and-timeouts).

## 6. Aturan provisional D15 sampai D19 untuk keputusan PIC

Seluruh keputusan berikut tetap dipertahankan sebagaimana source. PIC bertanggung jawab mengesahkan kebijakan; Ops menyiapkan master/SOP; Developer menerapkan hasil keputusan; Infrastructure menyiapkan environment dan operasionalnya. Fleksibilitas config tidak berarti seluruh perubahan cukup dilakukan lewat environment: perubahan lifecycle atau identitas memerlukan revisi kode, kontrak dan tes.

| Area | Aturan sekarang | Keputusan yang dibutuhkan | Pelaksana setelah persetujuan |
|---|---|---|---|
| Release Phase 2 | Global pic_approved=false dan lima domain false; tidak ada API pengubah flag. | Bukti approval, domain yang boleh aktif, urutan aktivasi dan rollback. | Developer/IT + Infrastructure |
| D15 katalog | Per program, manual fulfillment, quota default 1, minimum day eksplisit. | Daftar hadiah, nominal cost, eligibility, cakupan program dan penerima. | Ops mengisi; Developer memvalidasi |
| D15 stok dan quota | Pending reserve; expired tetap menghitung quota; cancel/reject/reverse melepaskan hitungan. | Definisi quota per claim/per fulfillment/per periode; stok physical/vendor dan lintas program. | Ops + Developer |
| D15/D17 masa berlaku | Voucher schema default 7 hari, authoring 1 sampai 365; penawaran mempunyai periode sendiri. | Durasi nyata, batas akhir program/penawaran, timezone dan pemberitahuan. | Ops + Developer |
| D16 approval | Wajib secara default; automatic approval tersedia pada konfigurasi yang mengizinkan. | Wajib/tidak, approver utama/cadangan, SLA dan eskalasi. | Ops + Developer |
| D16 pending expiry | Default 24 jam, tidak melewati expiry penawaran. | TTL, reminder dan tindakan bila Ops terlambat. | Developer + Infrastructure |
| D16 refund | Pending cancel/reject sebelum expiry refund; refund expired false dan disnapshot saat claim. | Refund pending expired/voucher unused expired; aturan sengketa. | Ops + Developer |
| D16 issued reversal | Default false; bila diizinkan, harus belum used/fulfilled dan disertai reason. | Batas waktu, approver dan kondisi restock. | Ops + Developer |
| D16 fulfillment | Gift fulfill manual dan terminal; expiry issued tidak restock. | Bukti serah terima, penanggung jawab, kehilangan/gagal serah dan sengketa. | Ops |
| D17 verification | Ops aktif, UUID + 32 HEX code, key dan reason; kode 128-bit. | Staff/vendor yang berhak, manual/scanner/provider, akses per program. | Ops + Developer |
| D18 kandidat | Email ASCII, belum enrolled pada program yang sama saat submit; joined aktif program sama. | Siapa eligible, identitas orang yang dianggap sama, hubungan phone/email, lintas program. | Ops + Developer |
| D18 atribusi | Satu kandidat hash per program, atribusi pertama; rejected tetap menempati registry/quota invite. | Apakah ditolak boleh diajukan ulang, sengketa antar-referrer, dan anti-fraud. | Ops + Developer |
| D18 bonus | Bonus 0, cap 0; bonus snapshot saat submit; cap lifetime/enrollment; sisa cap tidak cukup menghasilkan 0 tanpa pembayaran parsial/backpay. | Nominal final, cap, cakupan, partial/backpay dan reversal jika join dibatalkan. | Developer; Ops sesuai delegasi |
| D18 privasi | Acknowledgment notice true dan kontak di-HMAC. Hash key khusus minimal 32 karakter diperlukan. | Notice/versi, dasar penggunaan data kandidat, akses minimum dan retensi; acknowledgment referrer belum membuktikan persetujuan kandidat. | PIC + Ops + Developer/Infrastructure |
| D18 rotasi secret | Hash bergantung secret stabil; APP_KEY terpisah. Tidak ada plaintext untuk rehash otomatis. | Pengelolaan key lama dan migrasi saat rotasi dedicated key. | Infrastructure + Developer |
| D19 notifikasi | In-app saja, event status transactional, reminder opt-in false. | Kanal, konten, consent, retensi inbox dan kebutuhan inbox staff. | Ops + Developer |
| D19 waktu | Reminder check-in pukul 18 lokal, mission 24 jam, scheduler tiap 15 menit; reminders_enabled=false. | Waktu/frekuensi final, quiet hours, missed-run/catch-up dan SLA. | Developer + Infrastructure |
| Dependensi Phase 1 | Aktivasi, privacy, evidence, point rules dan ranking belum final. | D01 sampai D14 yang relevan harus disahkan bersama D15 sampai D19. | PIC + Ops + Developer |

Snapshot claim menyimpan nama/terms/type/validity/refund/approval; snapshot referral menyimpan bonus saat submit. Perubahan config tidak otomatis mengganti histori tersebut. Flag allow_issued_reversal dan cap referral dibaca pada waktu tindakan; PIC harus menyadari perbedaan perubahan retroaktif dan prospektif ini.

Data legacy mendapat public UUID tanpa rekey numeric ID. Legacy reward tanpa program tidak bisa di-claim, claim/referral tanpa snapshot memerlukan rekonsiliasi. Jangan mengisi approved/joined atau snapshot historis tanpa bukti. Sumber: migration Phase 2 dan `docs/phase2/PROVISIONAL_POLICIES.md` bagian migrasi.

## 7. Ketergantungan antarfitur

| Fitur tujuan | Dependensi yang harus dipenuhi | Dampak bila belum terpenuhi |
|---|---|---|
| Akses Member nyata | Intake KOL, approval, canonical phone, invitation/OTP, profil/consent, aktivasi user dan enrollment | Akun hasil intake tidak bisa mulai memakai aplikasi. |
| Onboarding points | Definisi onboarding selesai, aktivasi atomik, point rule efektif, event key unik | Kredit +50 belum mempunyai trigger yang sah; jangan memberi lewat seed/manual tanpa aturan. |
| Check-in/streak | Timezone/durasi program, enrollment active, policy terms, check-in flag, rule efektif | 503 bila policy/flag kosong; tanpa rule, check-in tidak menghasilkan kredit. |
| Tracker privat | Consent progress + terms, private storage terotorisasi, retensi dan koreksi/hapus | Data tubuh belum aman secara lifecycle untuk peserta asli. |
| Mission-to-points | Brief/evidence/lifecycle, assignment, versi submission, approval, bobot dan ranking eligibility | Approval bernilai poin dapat tertahan 503; perubahan master tidak mempunyai audit lengkap. |
| Wallet/ranking | Ledger valid, eligibility dan tanggal lokal, consent display, aturan tie serta reversal | Saldo dan ranking dapat berbeda secara sah; koreksi kredit salah saat ini belum mengoreksi ranking. |
| Catalog-to-claim | Katalog sah, program aktif, wallet, consent, stok/quota, feature flags | Claim ditolak bila saldo/stok/syarat tidak terpenuhi; tidak dapat dibuka hanya dengan UI. |
| Claim-to-voucher | Transaksi approval, stock reserved, policy snapshot, vouchers_enabled | Kegagalan issue rollback; redemptions aktif tanpa gate voucher dapat membuat approval voucher gagal 503. |
| Claim/referral notification | Notification flag, payload allowlist, akun eligible | Flag off melewati notifikasi. Bila flag on dan insert notification gagal, transaksi utama dapat rollback sesuai tes. |
| Referral bonus | Attribution, approval, akun/enrollment kandidat active, joined_at sah, hash key, bonus/cap | Aktivasi akun yang belum tersedia juga menahan alur Joined operasional. |
| Expiry/reminder | Jadwal aplikasi + task OS + lock/cache + kebijakan + opt-in | Menjalankan route atau memiliki file command tidak membuktikan expiry/reminder berjalan berkala. |
| UI yang aman | Same-origin session/CSRF, UUID public, contract datetime, key idempotency stabil, handling error | Retry dengan key baru bisa menjadi operasi baru; klien harus menyimpan key untuk satu niat aksi. |

## 8. Checklist production readiness

Checklist ini memisahkan bukti source, bukti lokal, dan bukti target yang belum tersedia. Tidak ada tindakan aktivasi atau deployment dilakukan.

| Pemeriksaan | Bukti sekarang | Status | Tanggung jawab dan bukti penutup |
|---|---|---|---|
| Keputusan bisnis | Brief, PRD, provisional policies; belum ada approval final yang ditemukan. | REQUIRES PIC DECISION | PIC: dokumen keputusan bernomor/bertanggal; Ops: master dan SOP. |
| Frontend dan onboarding | API ada, UI/activation/OTP belum ada. | NOT IMPLEMENTED | Developer/IT: UAT invitation sampai akses Member dan transaksi utama. |
| Backup terjadwal | Tidak ada hasil job/artefak backup yang diverifikasi. | REQUIRES ENVIRONMENT VALIDATION | Infrastructure: kebijakan RPO/RTO yang disepakati, encryption, akses dan riwayat sukses. |
| Restore | Tidak ada restore drill teramati. | NOT TESTED | Infrastructure + Developer: restore DB dan file privat ke lingkungan terpisah, verifikasi relasi/ledger, catat durasi. |
| Migration rehearsal | Migration dan backfill diuji memory; MySQL schema smoke historis. Tidak ada ukuran/lock/durasi data representatif. | NOT TESTED untuk rehearsal target | Developer + Infrastructure: salinan sintetis representatif, metadata locks, index/UUID backfill, rollback aplikasi. MySQL DDL tidak dianggap seluruhnya transactional. |
| HTTPS/proxy | Local memakai HTTP; bukan bukti target. | REQUIRES ENVIRONMENT VALIDATION | Infrastructure: TLS, redirect, trusted proxy/host dan skema signed URL. |
| Secure session | Default production Secure; HttpOnly=true, SameSite=lax. Local secure=false sesuai environment local. | VERIFIED pada config; REQUIRES ENVIRONMENT VALIDATION pada target | Developer + Infrastructure: cookie browser HTTPS, rotasi/logout, expiry dan multi-instance. |
| Private storage | Root private dan API owner check ada; generic serving aktif F03. | PARTIALLY VERIFIED | Developer menutup jalur generik; Infrastructure memeriksa document root public/, symlink, ACL, objek/private bucket dan backup. |
| Queue worker | Queue default local database. Notifikasi in-app saat ini sinkron, OTP belum ada. | REQUIRES ENVIRONMENT VALIDATION | Infrastructure: worker/restart policy/failure monitoring bila workload queue digunakan; Developer: retry idempotent dan fake integrasi pada tes. |
| Scheduler | everyFifteenMinutes/withoutOverlapping tersedia; command diuji dalam suite. | REQUIRES ENVIRONMENT VALIDATION | Infrastructure: task OS, user/working directory, timezone, heartbeat dan exit-code alert. Developer: ketentuan catch-up dan rekonsiliasi. |
| Secret/environment | Tidak ada secret dicetak. Dedicated referral hash key local belum tersedia; APP_DEBUG local true. | REQUIRES ENVIRONMENT VALIDATION | Infrastructure: secret terpisah per environment, key stabil/rotation, production debug off, credential least privilege. |
| Rate limiter/cache | Named limiters tersedia; local cache database. | VERIFIED pada suite; REQUIRES ENVIRONMENT VALIDATION pada deployment | Infrastructure + Developer: shared cache/limiter, trusted IP proxy, lock multi-instance dan kapasitas DB/cache. |
| Monitoring | Logger API test tersedia; tidak ada bukti monitoring produksi atau alert. | REQUIRES ENVIRONMENT VALIDATION | Infrastructure: error/latency/disk/DB/scheduler/queue/backup alert dan akses log. |
| Audit log | Approval, assignment, points, claim, voucher, referral tercatat. Authoring mission dan activation belum lengkap. | PARTIALLY VERIFIED | Developer melengkapi coverage; PIC/Ops menetapkan akses/retensi, Infrastructure melindungi penyimpanan log. |
| Redaksi log | JSONL tes lulus sanitizer melalui runner standar; Artisan F10 masih bermasalah. | PARTIALLY VERIFIED | Developer: jalur test printer, exception non-DB dan log integrasi; Infrastructure: akses/retensi/log export. |
| Rollback | down() public ID/Phase 2 sengaja menolak penghapusan histori. Runbook mengusulkan flag off dan rollback kode. | PARTIALLY VERIFIED | Developer + Infrastructure: rehearsal tanpa menghapus ledger/audit, termasuk layanan yang sedang berjalan dan consent/revocation. |
| Load test | Tidak ada workload/hasil p95, throughput atau error rate. | NOT TESTED | PIC/Ops menentukan volume/SLA; Developer/Infrastructure menguji upload, ranking, rekap, claim dan contention. |
| UAT Member | Tidak ada UI operasional atau sign-off UAT. | NOT TESTED | PIC dan perwakilan KOL menjalankan skenario; Developer memperbaiki melalui pekerjaan terpisah. |
| UAT Admin | API teruji fixture; belum ada dashboard dan uji serah-terima/recovery manual. | NOT TESTED | Ops: approval/revision/refund/fulfillment/referral/SOP; PIC: sign-off. |
| MySQL HTTP parity | Log historical Phase 2 terutama service concurrency; DB local gagal koneksi. | PARTIALLY VERIFIED | Developer + Infrastructure: suite HTTP terisolasi dan Phase 1 concurrent, tanpa memakai DB aplikasi. |
| Legacy data | Migration mempertahankan relasi/ledger; keberadaan dan kualitas data aktual belum terbaca. | REQUIRES ENVIRONMENT VALIDATION | Ops + Developer: reconciliation report row/duplicate/orphan/snapshot, tanpa backfill business approval fiktif. |

## 9. Prioritas tindak lanjut P0, P1, P2, P3

Daftar berikut adalah backlog yang direkomendasikan. Tidak ada perbaikan atau perubahan aturan yang diterapkan dalam audit.

| Prioritas | Tindakan | PIC | Admin Operational | Developer/IT | Infrastructure |
|---|---|---|---|---|---|
| P0 | Finalkan aturan poin, privacy/consent, onboarding, ranking dan D15 sampai D19. | Mengesahkan dan menyediakan keputusan final; selesaikan format dua nominal ambigu. | Menyediakan data KOL, program, katalog dan SOP. | Memetakan keputusan ke kontrak, validasi dan tes. | Menyiapkan prosedur penerapan per environment setelah persetujuan. |
| P0 | Lengkapi frontend serta invitation/OTP sampai Active; F01/F02. | Setujui kanal dan kriteria aktivasi. | Intake/approval dengan identitas yang tervalidasi. | Implementasi dan tes alur tertutup; tanpa registrasi publik Member. | Secret/provider/worker sesuai pilihan. |
| P0 | Penuhi lifecycle privasi dan tutup generic private serving sebelum data asli; F03/F06. | Putuskan akses, retention dan hak permintaan data. | SOP permintaan dan agreement. | Kontrol route, agreement dan data lifecycle. | Storage ACL, backup dan kebijakan retensi. |
| P0 | Buktikan kesiapan target dan UAT; F12. | Sign-off rilis berdasarkan bukti. | UAT skenario operasional dan daftar approver. | Rehearsal, regresi, kontrak dan rollback. | Staging, restore, HTTPS, monitoring dan scheduler. |
| P1 | Reversal partisipasi dan ranking; F04. | Putuskan fairness periode, credit sudah dibelanjakan, serta sengketa. | Alasan koreksi dan bukti sumber. | Linked reversal, audit dan regression tests. | Observasi/anomali ledger sesuai kebutuhan. |
| P1 | Pengaturan poin Admin, audit lifecycle mission, dan status peserta; F05/F07/F08. | Tetapkan delegasi dan transisi yang sah. | Kelola hanya setting yang didelegasikan. | API/UI minimum, validation, transaction dan audit. | Hak akses/log sesuai kebijakan. |
| P1 | Selesaikan F10 serta akses DB local F11. | Tidak memerlukan perubahan aturan poin. | Tidak mengedit saldo/akun DB untuk melewati gap. | Perbaiki runner secara terpisah, ulangi Artisan dan runner; lakukan rekonsiliasi SELECT setelah DB pulih. | Pemilik DB memulihkan autentikasi melalui tindakan terotorisasi. |
| P1 | Uji MySQL seluruh HTTP penting, konkurensi Phase 1, restore dan load. | Tetapkan volume/SLA. | Menyiapkan skenario nyata sintetis. | Isolation guard, race/idempotency dan assertion efek bisnis. | Instance disposable/staging terpisah. |
| P2 | Selesaikan kandidat referral, atribusi/rejected, staff scope dan recovery nomor. | Putuskan identitas, akses dan SOP sengketa. | Proses pencocokan kandidat dan recovery. | API minimum dan tes sesuai keputusan. | Secret management, log access dan alert. |
| P2 | Rapikan dokumentasi snapshot historis dan log retention. | Setujui retensi. | Panduan review/fulfillment yang konsisten. | README dan laporan historical diberi konteks versi; panduan client idempotency. | Retensi/akses log dan kapasitas disk. |
| P3 | Evaluasi PWA, analitik lanjutan dan integrasi tambahan sesuai kebutuhan. | Memilih berdasarkan manfaat dan anggaran. | Menjelaskan kebutuhan penggunaan. | Kerjakan setelah core siap dan scope disahkan. | Kapasitas/integrasi bila dipilih. |

## 10. Kesimpulan kelayakan menerima KOL sungguhan

Keputusan audit: **belum layak untuk onboarding peserta asli atau transaksi reward bernilai nyata**. Backend dapat dipakai untuk pengembangan dan pengujian dengan fixture terisolasi. Runner standar membuktikan 123 tes lulus; hasil tersebut tidak menutup gap UI, aktivasi, privacy, ranking reversal, command Artisan, atau bukti lingkungan.

Syarat minimum sebelum menerima KOL:

1. PIC mengesahkan keputusan bisnis dan nominal usulan; dua format `+10` lalu `0` dikonfirmasi, tanpa tebakan otomatis.
2. KOL approved dapat menyelesaikan undangan, verifikasi HP, profil/consent, dan aktivasi melalui UI yang berfungsi.
3. File privat hanya melalui kontrol owner/role/consent; privacy lifecycle dan agreement sesuai scope rilis selesai.
4. Kredit salah dapat ditangani melalui reversal dan ranking yang benar; pengaturan poin mempunyai otorisasi dan audit.
5. Nilai DB aktual direkonsiliasi, command regresi yang diwajibkan selesai dengan hasil jelas, dan validasi MySQL sesuai scope dipenuhi.
6. Infrastructure membuktikan backup/restore, HTTPS/private storage, scheduler/worker yang diperlukan, monitoring dan rollback.
7. Member dan Ops menyelesaikan UAT; PIC memberikan sign-off untuk domain yang boleh aktif.

Semua flag dan aturan provisional tetap seperti semula. Tidak ada source, konfigurasi, migration, atau database aplikasi yang diperbaiki; tidak ada fitur diaktifkan atau deployment dilakukan.

Belum diperiksa melalui eksekusi: data DB aktual, MySQL rerun, staging/production, load, restore, provider OTP, dan E2E browser. Risiko utamanya adalah memakai fondasi backend yang teruji sebagai dasar klaim aplikasi sudah siap untuk KOL nyata.
