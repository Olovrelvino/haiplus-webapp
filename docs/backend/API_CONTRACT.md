# Kontrak backend dan API HAI+

Tanggal 1 Desember 2026. Kontrak ini berlaku untuk implementasi backend setelah penyelesaian temuan audit Phase 1 dan Phase 2. Jika berbeda, kontrak ini menggantikan uraian implementasi lama di README dan laporan audit. Keputusan pengguna terbaru menetapkan dua role: `member` dan `operational_admin`.

Frontend Phase 1 tersedia; lihat `docs/frontend/CHECKPOINT.md`. Seluruh contoh memakai data sintetis dan placeholder UUID; ganti placeholder dengan ID dari respons API.

Pembaruan 3 Desember 2026: registrasi terbuka membuat akun KOL langsung aktif, tanpa tautan, token atau approval Admin. Keputusan ini menggantikan alur registrasi sebelumnya. Lihat [PRD Phase 1](../PRD_PHASE1.md) dan [laporan implementasi](OPEN_REGISTRATION_REPORT.md).

## Autentikasi dan format umum

Base path `/api`, sesi Laravel `web`, origin yang sama, dan cookie credentials. Ambil `GET /csrf-cookie` sebelum mutasi. Kirim cookie sesi dan header `X-XSRF-TOKEN` dari cookie `XSRF-TOKEN` yang sudah di-decode. Ambil cookie terbaru setelah login, pembuatan sesi aktivasi, completion, dan logout. Semua mutasi aktivasi memakai CSRF.

ID resource adalah UUID v4 lowercase. PK/FK numerik, storage key, hash kontak, token hash, dan credential tidak menjadi field respons. Collection memakai pagination Laravel `data`, `current_page`, `next_page_url`, dan `prev_page_url`, umumnya 25 item. Detail memakai `{"data": {...}}`. Wallet mempertahankan `balance` dan `transactions`; inbox mempertahankan `notifications` dan `unread_count` agar klien existing tidak rusak.

Tanggal bisnis memakai `YYYY-MM-DD` dalam timezone program. Input timestamp misi dan assignment wajib ISO 8601 dengan offset. Timestamp database tanpa offset dibaca sebagai UTC. Timestamp misi/claim dibatasi rentang TIMESTAMP MySQL yang diterima aplikasi; input di luar rentang ditolak `422`.

| Status | Arti untuk klien |
|---|---|
| 200 | Read atau replay yang idempotent |
| 201 | Resource/versi baru; assignment juga mengembalikan 201 tanpa body |
| 202 | Permintaan pengiriman diterima; belum berarti pesan terkirim |
| 204 | Mutasi selesai tanpa body |
| 401 | Tidak ada sesi atau sesi telah dicabut |
| 403 | Role, consent, atau grant tidak memenuhi syarat |
| 404 | Resource tidak tersedia dalam scope pemanggil atau UUID path invalid |
| 409 | Konflik status, duplikasi, atau key idempotensi berbeda payload |
| 419 | CSRF perlu diperbarui |
| 422 | Input tidak valid; `message` dan `errors` tersedia |
| 429 | Tunggu `Retry-After` |
| 503 | Flag, policy, atau konfigurasi wajib belum tersedia |
| 500 | Error internal generik; jangan menampilkan asumsi keberhasilan |

Respons API dan unduhan memakai `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`. Error tidak mengembalikan SQL, trace, atau exception internal. Idempotency key mutasi poin, referral, klaim, dan privacy request memakai ASCII lowercase, angka, `_` atau `-`, maksimal 128 karakter. Reuse key untuk retry payload yang sama; gunakan key baru untuk tindakan baru.

## Dashboard operasional Phase 1

`GET /api/admin/programs/{program}/dashboard` hanya untuk Operational Admin aktif; UUID v4 program wajib. Respons 200 `data` berisi `today`, `timezone`, `active_kols`, `pending_submissions`, `checkins_today`, `missions_due`, `checkin_trend`, `due_missions`, dan `review_queue`. Guest 401, role lain 403, program tidak ada/ID malformed 404. Tidak ada mutasi; no-store dan limiter API existing berlaku.

Seluruh hitungan dibatasi program terpilih dan mencakup semua baris, tanpa pagination. KOL aktif menghitung enrollment active dengan akun Member active. Check-in menghitung catatan KOL berdasarkan tanggal lokal program; tren tujuh hari termasuk hari ini selalu mengisi tanggal tanpa catatan dengan nol. Misi jatuh tempo menghitung master published dari awal hari ini sampai sebelum awal hari ketujuh berikutnya, dikonversi ke UTC. Ini jendela tampilan dashboard, bukan perubahan tenggat atau aturan poin. Tidak menampilkan persentase, SLA atau angka mockup yang definisinya belum disepakati.

`due_missions` maksimal lima master, urut deadline/ID internal; field publik hanya UUID `id`, `title`, `deadline_at`, `point_value`. `review_queue` maksimal lima assignment submitted KOL, master/enrollment harus dalam program yang sama, urut due_at/ID; field publik hanya UUID assignment `id`, `title`, `due_at`, `status`. Tidak mengirim BB/TB, kontak, PK/FK numerik, key file atau credential. Antrean lengkap tetap menggunakan endpoint review existing.

## Self-registration terbuka

Login → Daftar Akun → akun active → kembali Login → dashboard. Tidak ada invitation/token/approval akun baru. Guest tidak memilih program atau tanggal. CSRF dan limiter registrasi 10/menit per IP serta 30/jam per sesi berlaku.

Shortcut web `GET /login` dan `GET /register` mengarahkan ke SPA. POST pada shortcut tersebut ditolak 405; pembuatan akun hanya melalui `POST /api/registration` dengan CSRF, validasi dan limiter.

| Method dan path `/api` | Pemanggil/payload | Hasil |
|---|---|---|
| GET `/registration/context` | Publik | `data.program/start_date/end_date` atau null bila cohort tidak tersedia; `policies.program_terms/progress_data` berisi versi/URL |
| POST `/registration` | Guest; payload di bawah | 201 `{"data":{"status":"active","enrollment_status":"enrolled"}}` atau `no_active_program`; sesi/CSRF dirotasi, belum login |
| GET `/admin/kol-accounts` | Ops aktif | Pagination seluruh akun KOL, termasuk tanpa enrollment; per baris hanya UUID `id`, `name`, `status` |
| GET `/member/programs/{membership}/initial-measurements` | Pemilik, consent terms/progress, enrollment eligible | Decimal string dua angka atau null; hanya baseline enrollment ini |
| GET `/member/registration` | Member pemilik aktif | Read/export JSON baseline yang belum terikat program; hanya `initial_weight_kg/initial_height_cm`, null setelah dipindah/dihapus |
| DELETE `/member/registration` | Member pemilik aktif | 204; null-kan baseline penampungan secara atomik, audit tanpa nilai BB/TB; idempotent |

`POST /registration/context`, `GET /registration/status` dan seluruh endpoint `/admin/registration-links` sudah dihentikan (404 atau 405 sesuai kecocokan method router). Data/tabel tautan lama tetap ada untuk keselamatan migration; tidak memberi grant ke alur baru.

Contoh sintetis payload:

```json
{
  "name": "Nama KOL",
  "email": "kol@example.test",
  "phone": "081234567890",
  "password": "SyntheticPassword123",
  "password_confirmation": "SyntheticPassword123",
  "initial_weight_kg": "63.25",
  "initial_height_cm": "167.50",
  "consents": {"program_terms": "versi-aktif", "progress_data": "versi-aktif"}
}
```

Semua field wajib. Allowlist menolak field tambahan termasuk role/status/program/tanggal/approval/poin/ID/joined_at. Password minimal 12 karakter, huruf besar/kecil dan angka, maksimal 72 karakter dan byte. Email ASCII trim/lowercase dan HP canonical +628 harus unik, termasuk terhadap akun legacy. Duplikasi/race mendapat 409 generik tanpa menambah akun/enrollment/consent/ledger parsial. Validasi field mendapat 422. Policy stale mendapat 409, policy belum dikonfigurasi 503. BB 20–350 kg, TB 80–250 cm, maksimal dua desimal adalah batas teknis, bukan standar kesehatan.

Konfigurasi server `hai.registration` berasal dari `HAI_REGISTRATION_PROGRAM_ID/START_DATE/END_DATE`. ID harus UUID program existing active. Tanggal valid, durasi inklusif sesuai program, dan hari ini menurut timezone program berada dalam periode. Tidak ada fallback memilih program acak atau memakai tanggal dari payload. Cohort diverifikasi lagi dalam transaksi dengan row lock.

Koreksi 3 Desember 2026: periode konfigurasi adalah jendela penerimaan peserta. `registration/context` mengembalikan calon periode pribadi mulai hari ini, berakhir setelah `duration_days - 1` hari. Enrollment registrasi mandiri mulai Day 1 saat persyaratan pertama kali selesai, termasuk enrollment tertunda pada login berikutnya. Login atau persetujuan ulang sesudah bergabung tidak mereset periode. Home menampilkan kehadiran berdasarkan jumlah `checkin_dates` dalam periode pribadi dibagi `duration_days`, dibulatkan dua desimal: 90/90 = 100%, 89/90 = 98.89%. Hari berjalan tetap berdasarkan tanggal, termasuk hari tanpa check-in. Persentase tetap tampil setelah periode berakhir. Tidak ada perubahan field JSON atau migration.

Transaksi membuat user member active, profil registrasi privat dan consent, lalu enrollment bila cohort tersedia. Enrollment memakai baseline decimal, self_registered_at, joined_at dan status active dengan aturan poin onboarding existing tepat sekali per akun. Jika belum ada cohort, akun tetap active dan login berhasil, tanpa enrollment/poin. Login berikutnya mencoba enrollment kembali. GET daftar program tidak menulis enrollment. Data penampungan dipindah lalu dikosongkan secara atomik; tidak disalin ke program berikutnya. Perubahan policy/agreement existing tetap harus diselesaikan sebelum akses yang memerlukannya. Suspensi enrollment tidak dibatalkan oleh login.

Baseline hanya pemilik. Tidak masuk daftar akun/enrollment Ops, CSV partisipasi, ranking, notifikasi atau audit/log. Export/delete_tracker/retention enrollment menyertakan/menghapus baseline existing. Pemilik tanpa enrollment memakai GET/DELETE `member/registration`; jalur hak data ini tetap tersedia setelah withdrawal consent. Penampungan tanpa enrollment dihapus setelah tracker retention sejak created_at. Penghapusan tidak menghapus akun, enrollment atau ledger.

Migration additive lama `2026_12_02_000016_add_kol_self_registration.php` dipertahankan. Migration baru `2026_12_03_000017_add_open_kol_registrations.php` menambah `kol_registrations`: PK/FK bigint unsigned, public UUID generated/unique/not-null, unique user, nullable unique enrollment FK, BB/TB DECIMAL(5,2) nullable dan created_at. Tidak ada backfill/rekey atau perubahan migration lama. Legacy tetap null. DDL membutuhkan metadata lock singkat pada tabel FK; rehearsal ukuran production dan backup/restore tetap perlu. Rollback tabel baru menghilangkan penampungan baseline; jangan jalankan sebagai rollback rutin setelah ada data.

## Invitation dan akun legacy selama transisi

Alur akun legacy: Ops mengelola enrollment invited, approval, lalu invitation untuk dikirim manual. Ops tidak dapat membuat credential KOL baru. Kepemilikan link invitation existing memberi hak melengkapi satu akun; link harus dikirim kepada penerima yang benar melalui proses operasional terpercaya.

| Method dan path | Role dan payload | Hasil |
|---|---|---|
| POST `/admin/member-accounts` | Dihapus | 404 bagi guest, Member, dan Ops; tidak membuat akun atau audit intake |
| PATCH `/admin/member-accounts/{account}` | Ops: `name`, opsional `phone`, `reason` | Koreksi HP hanya sebelum onboarding/verifikasi; mencabut invitation dan grant lama |
| GET `/admin/programs` | Ops | Master program existing |
| POST `/admin/program-members` | Ops: UUID `user_id`, `program_id`, `start_date`, `end_date` | 201; legacy invited, akun registrasi terbuka langsung attach/complete tanpa approval akun; durasi sesuai program dan pasangan akun/program unique |
| PATCH `/admin/program-members/{programMember}` | Ops: kedua tanggal, `reason` | Edit periode sebelum joined |
| PATCH `/admin/program-members/{programMember}/approval` | Ops: `reason` | 204 invited menjadi approved |
| POST `/admin/program-members/{programMember}/invitations` | Ops: `reason` | **201**, `data.id`, `status: pending_manual_delivery`, `expires_at`, **`invitation_url` sekali** |
| DELETE `/admin/program-members/{programMember}/invitations` | Ops: `reason` | 204; mencabut seluruh invitation outstanding akun dan grant terkait |
| POST `/activation/session` | `invitation_token`: 64 karakter hex lowercase | 200 `data.purpose: activation`, `expires_in` maksimal 900 detik; belum sesi Member |
| GET `/activation/policies` | Grant aktivasi | Versi dan URL policy |
| GET `/activation/agreements` | Grant aktivasi | Agreement enrollment terkait; field hanya ID publik, versi, status, SHA-256 |
| GET `/activation/agreements/{agreement}/download` | Grant, UUID v4 agreement milik enrollment | Attachment privat; agreement pending/accepted saja |
| POST `/activation/completion` | Grant dan payload di bawah | 204; akun/enrollment aktif secara atomik; grant dan sesi lama dicabut; lanjut login |
| POST `/login` | `email`, `password` | 200 sesi untuk akun active/eligible; registrasi terbuka tetap eligible saat belum ada program, dan mencoba enrollment server saat login |
| GET `/me`, DELETE `/session` | Sesi | Identitas publik / logout |

Invitation baru mencabut semua invitation lama akun, termasuk grant yang sudah dibuka. Token berasal dari `random_bytes(32)` (256-bit), disimpan hanya sebagai SHA-256, single-use pada **completion yang berhasil**, expiry tepat 24 jam. Membuka sesi tidak mengonsumsi token; beberapa tab dapat membuka grant, tetapi hanya satu completion dapat berhasil. Grant maksimal 15 menit dan tidak melewati expiry invitation. Setiap read/download/completion memeriksa kembali revocation, expiry, akun, role, auth_version, nomor intake dan enrollment approved yang belum joined. Completion mengulang pemeriksaan setelah lock member, user, invitation, dan agreement. Replay mendapat 403 generik.

Respons invitation sengaja memberikan bearer secret hanya sekali kepada Ops berwenang untuk pengiriman manual. Tidak ada endpoint membaca ulang token. Jika respons hilang, buat invitation baru. URL memakai `APP_URL` yang dipercaya dan fragment `/activation#invitation_token=...`; token tidak masuk path/query API, outbox, audit, atau log test. Jangan mencatat/menaruh link dalam analytics. Halaman FE `/activation` dan pengiriman manual di luar scope perubahan backend ini; klien harus mengambil fragment dan mengirim token melalui body POST, dengan CSRF dan cookies.

Normalisasi HP menerima bentuk 08, 628, +628, spasi, hubung dan kurung; disimpan canonical +628. Email intake ASCII dinormalisasi lowercase. Unique constraint email dan `phone_e164` tetap berlaku. **Normalisasi tidak memverifikasi HP. Activation tidak mengubah `phone_verified_at`.** PATCH `/member/profile` mengizinkan Member memperbarui nomor miliknya dan `gender` (`male`, `female`, atau null). Response profil menyertakan `gender`. Nomor wajib valid dan unik bila dikirim; perubahan nomor menghapus status verifikasi, mencabut invitation lama, menaikkan `auth_version`, serta merotasi sesi dan CSRF sesi aktif. Login tetap memakai email/password. Whitelist profil lainnya dipertahankan.

Payload completion:

```json
{
  "name": "Nama KOL",
  "display_name": "Nama publik opsional",
  "password": "password-kuat-sesuai-validasi",
  "password_confirmation": "password-kuat-sesuai-validasi",
  "consents": {"program_terms": "versi-aktif"},
  "agreements": {"uuid-v4-agreement-pending": "versi-dokumen"}
}
```

Password baru minimal 12 karakter, huruf besar/kecil dan angka. Maksimal 72 karakter **dan 72 byte** agar Bcrypt tidak memotong password multibyte. Hash memakai driver Laravel Bcrypt/Argon2id yang dikonfigurasi; default terpasang Bcrypt. Password tidak pernah menjadi response. Terms wajib; progress_data dan leaderboard_display opsional memakai versi aktif. Semua agreement pending yang diunggah Ops wajib diterima dengan versi persis. ID agreement asing/superseded atau numerik ditolak. Tanpa agreement terunggah, tidak dibuat dokumen/persyaratan legal fiktif. Policy terms dan aturan poin onboarding harus tersedia sebelum completion.

Completion menyimpan profil, consent, agreement, status akun/enrollment, password hash dan bonus onboarding dalam satu transaksi. Kredit memakai key unique per akun. Kegagalan policy, kredit, atau audit membatalkan seluruh perubahan termasuk konsumsi token, penghapusan sesi dan auth_version. Berhasil: auth_version naik, remember token dihapus, sesi database lama dihapus, grant ditutup. Login merotasi sesi dan CSRF serta menghapus grant aktivasi.

Endpoint lama **dihapus dan mengembalikan 404**, bagi guest maupun akun login: POST `/activation/otp`, `/activation/verification`, `/account-recovery`, `/member/phone-change`. Grant recovery/phone-change legacy ditolak. `/register`, `/forgot-password`, `/reset-password` dan varian `/api` tidak dibuka. Recovery tetap nonaktif sampai PIC menetapkan kebijakan pengganti; tidak tersedia bypass administratif untuk reset credential. Penggantian nomor kontak Member menggunakan PATCH profil terautentikasi, tanpa membuka kembali endpoint atau grant legacy.

Limiter: login 5/menit/IP dan 10/menit/email canonical; invitation create/revoke 5/menit/Ops; activation session/completion 10/menit/IP dan 30/jam/token atau invitation grant. Input malformed memakai pembatas IP, tanpa menggabungkan seluruh completion menjadi satu kuota global. API umum 120/menit dan upload 15/menit tetap berlaku. Unknown/inactive/ineligible login memiliki respons identik; invalid/expired/revoked/consumed invitation yang formatnya valid mendapat 403 identik. Validasi format tetap 422 dan rate limit tetap 429 dengan Retry-After.

Migration forward `000014` wajib sebelum kode baru digunakan. Semua invitation legacy outstanding dicabut, hash OTP dihapus, payload pengiriman auth lama dihapus dan pesan tertunda dibatalkan. Tabel/baris historis dipertahankan; tidak ada drop/rekey akun atau ledger.

## Lifecycle KOL

`POST /admin/program-members/{programMember}/transitions` menerima `status` dan `reason`.

| Status awal | Status tujuan |
|---|---|
| invited | approved, rejected |
| approved | suspended, rejected |
| active | suspended, completed |
| suspended | active, rejected |
| completed, rejected | Terminal |

Resume active mensyaratkan akun aktif dan joined_at existing. Completed hanya di hari akhir program atau sesudahnya. Replay status yang sama tidak menambah audit transisi. Endpoint `/activation` administratif lama tetap tersedia hanya untuk enrollment approved milik akun yang sudah active; endpoint itu tidak mengaktifkan akun inactive atau memberikan bonus onboarding.

## Aturan poin dan ledger

| event_type | Nilai awal | Ranking awal |
|---|---:|---|
| onboarding | 50 | Tidak; dapat diubah Ops untuk event berikutnya |
| daily_checkin | 10 | Ya |
| weekly_reflection | 30 | Ya |
| healthy_habit_challenge | 40 | Ya |
| instagram_story | 50 | Ya |
| instagram_reels_tiktok | 100 | Ya |
| content_insights | 30 | Ya |
| referral_bonus | 100 | Selalu tidak |

| Method dan path | Payload dan perilaku |
|---|---|
| GET `/admin/point-rules` | Riwayat versi; pilih `is_active` dan jendela efektif. Query `rule` opsional, UUID v4 lowercase, mengambil versi tertentu untuk halaman edit |
| POST `/admin/point-rules` | `event_type`, `points` integer 0–1.000.000, `ranking_eligible` boolean, `reason`, `idempotency_key` |
| PUT `/admin/point-rules/{rule}` | Payload sama; membuat versi baru dengan ID baru, menutup versi lama, bukan mengedit transaksi historis |
| DELETE `/admin/point-rules/{rule}` | `reason`; retire versi, mempertahankan FK dan history. Aturan aktif onboarding/check-in/referral dan aturan yang dibutuhkan misi published atau assignment aktif tanpa snapshot ditolak 409 dengan alasan |
| POST `/admin/program-members/{programMember}/point-transactions/{transaction}/reversal` | `reason`; satu pembalik per kredit sumber; replay 200 |
| POST `/admin/program-members/{programMember}/point-adjustments` | Koreksi goodwill non-ranking; `points_delta`, `reason`, `idempotency_key`; memerlukan flag existing |

POST/PUT aturan yang sama dengan key/payload sama mengembalikan 200 dan ID versi sebelumnya. Key yang sama dengan payload berbeda mendapat 409. Perubahan nilai master misi tanpa `fixed_approved_points` mengikuti aturan baru; misi baru dengan reward tetap 100 poin tidak berubah. Assignment lama tetap menampilkan dan membayar snapshotnya. Penonaktifan aturan yang diizinkan mempertahankan seluruh versi dan transaksi historis; event baru membutuhkan konfigurasi aktif kembali.

Onboarding diberikan sekali per akun pada completion. Check-in sekali per tanggal lokal enrollment active. Misi membayar setelah approval versi submission terbaru. Referral membayar setelah approved dan kandidat aktif resmi bergabung, bukan saat submitted atau approved saja. Snapshot ledger menyimpan nilai dan eligibility saat kejadian. Tidak ada event poin untuk berat badan, konsumsi produk, atau foto tubuh.

Saldo adalah jumlah seluruh ledger. Reversal append-only memakai tanggal ranking sumber, sehingga peringkat periode asal ikut terkoreksi. Jika poin sudah dibelanjakan, reversal dapat menghasilkan saldo negatif; penukaran berikutnya diblokir sampai saldo mencukupi. Adjustment umum tidak menggantikan reversal sumber. Untuk membatalkan kelayakan konten sekaligus insights terkait, gunakan cancellation assignment, bukan hanya koreksi nominal.

## Misi dan approval

Endpoint existing `/admin/missions`, `/admin/missions/{mission}`, assignment, submission, detail, asset download dan review tetap berlaku. `type` menerima `weekly_reflection`, `healthy_habit_challenge`, `instagram_story`, `instagram_reels_tiktok`, `content_insights`, serta alias existing `story`, `reels`, `tiktok`. Jenis lain ditolak.

Status master adalah draft/published/archived. Assignment baru hanya untuk published. Arsip mempertahankan assignment dan bukti yang sudah diberikan. `point_value` boleh dihilangkan; jika dikirim harus sama dengan aturan aktif. Bukti tetap memakai mode link/screenshot/both/either/none dan dua boolean late-submission/revision. `deadline_at` dan `due_at` memakai offset; due_at tidak boleh melewati deadline master.

Insights wajib menyertakan `parent_mission_id` berupa UUID konten story/reels pada program yang sama. Assignment dan approval insights memeriksa bahwa konten induk milik KOL sudah approved. Weekly reflection dibatasi satu kredit yang belum dibalik per minggu lokal mulai Senin. Challenge dan konten lain satu kredit per assignment.

Review menerima `decision: approved|revision|rejected` dan `comment`. Hanya submission terbaru berstatus submitted boleh direview. Revision mempertahankan versi dan evidence lama; resubmission membuat versi baru. Rejected terminal untuk assignment itu; Ops dapat membuat tugas baru bila diperlukan.

`POST /admin/mission-assignments/{assignment}/cancellation` menerima `reason`, mencatat cancelled, dan membalik kredit positif sekali. Cancellation konten induk juga membatalkan assignment insights terkait beserta poinnya. Kredit nol tidak memerlukan pembalik. Create, update, assign, submit, review dan cancel diaudit.

Assignment legacy mempertahankan snapshot nominal saat upgrade. Tipe legacy yang tidak dikenal tidak dapat menghasilkan kredit positif. Kebijakan flag legacy tetap berlaku untuk assignment lama yang belum bermigrasi ke event poin baru; tindak lanjuti melalui Ops sebelum rilis.

## Tracker consent agreement dan permintaan data

GET/POST weights, activities, photos existing tetap memakai scope enrollment pemilik, terms, dan progress consent. Write tracker memeriksa ulang consent dan status setelah lock. Pencatatan baru hanya untuk enrollment active dalam periode; koreksi dan penghapusan riwayat tersedia terpisah. Ops tidak mempunyai endpoint raw tracker.

| Method dan path | Fungsi |
|---|---|
| PATCH `/member/programs/{membership}/{kind}/{entry}` | Koreksi weights: measured_on/weight_kg; activities: activity_date/activity_type/duration_minutes/notes; photos: captured_on/angle |
| DELETE path yang sama | Hapus entry pemilik; foto masuk antrean penghapusan file |
| GET/POST `/member/programs/{membership}/privacy-requests` | History atau request `type: export|delete_tracker`, `idempotency_key` |
| GET `/member/programs/{membership}/privacy-requests/{privacy}/export` | JSON attachment milik pemohon; data profil, tracker, consent, ledger, check-in, agreement metadata, submission, referral, claim |
| GET `/member/programs/{membership}/privacy-requests/{privacy}/photos/{photo}` | File foto untuk export pemilik, termasuk setelah withdrawal progress consent |
| DELETE `/member/consents/{type}` | Cabut program_terms/progress_data; endpoint leaderboard_display existing tetap berlaku |
| POST `/admin/program-members/{programMember}/agreements` | Multipart PDF maksimal 5 MB, document_version, reason; versi pending lama menjadi superseded |
| GET `/member/programs/{membership}/agreements/{agreement}/download` | Attachment privat milik enrollment |
| POST `/member/programs/{membership}/agreements/{agreement}/acceptance` | accepted=true dan document_version; sekali per versi |

`kind` hanya weights/activities/photos. Privacy request export langsung completed dan diunduh saat dibutuhkan. Delete tracker berstatus pending, diproses maintenance, lalu completed. Penghapusan metadata menutup akses file segera; bytes dihapus worker maintenance melalui antrean yang dapat dicoba ulang. Permintaan penghapusan tidak menghapus ledger, audit, atau agreement.

Privacy endpoints tetap tersedia bagi akun Member active dengan enrollment miliknya, termasuk enrollment suspended/completed. Withdrawal program_terms memblokir pemakaian program, tetapi tidak menghilangkan endpoint privacy milik sendiri. Pemulihan akses untuk akun yang sudah tidak eligible login memerlukan penanganan Ops sesuai proses identifikasi yang disepakati.

Unduhan foto biasa masih memakai signed URL 5 menit serta auth/role/owner/consent. Tidak ada route storage generik untuk private disk. FE tidak boleh membangun URL dari storage key.

## Reward redemption voucher dan referral

Kontrak inti katalog, claim, voucher dan referral pada [API Phase 2](../phase2/API_CONTRACT.md) tetap berlaku dengan perubahan berikut.

- Klaim baru menyimpan `refund_pending_expired` terpisah dari refund voucher issued. Default pending expiry: refund, lepas reserved stock, dan kuota klaim tersedia kembali. Default issued expiry: tidak refund/restock. Claim lama memakai snapshot existing.
- Fulfill gift wajib `fulfillment_reference` selain action dan reason. Ops dapat melihat referensi pada list/detail claim; Member melihat status dan fulfilled_at. Fulfill dengan referensi berbeda pada claim yang sudah fulfilled mendapat 409.
- Verifikasi voucher tetap membutuhkan UUID, code, key idempotensi, dan alasan. Used/Expired tidak dapat dipakai lagi.
- Nominal referral berasal dari point-rules, bukan variabel environment bonus lama. Cap awal 1.000 poin per referrer/program, invitation cap awal satu lifetime; PIC dapat mengganti konfigurasi. Jika bonus penuh melewati cap, joined tercatat dengan bonus 0 tanpa kredit parsial/backpay otomatis.
- POST `/member/programs/{membership}/referrals/{referral}/resubmission` menerima data_notice_acknowledged=true. Hanya satu pengajuan ulang untuk kandidat rejected oleh referrer asal. Kandidat/hash tidak dapat diganti melalui endpoint ini.
- GET `/admin/referrals/{referral}/candidate` mencocokkan HMAC email terhadap enrollment program yang sama. Respons hanya program_member_id dan status, atau null jika tidak ada kecocokan tunggal. Kontak/hash tidak dibuka.
- Identity referral existing tetap email ASCII yang dinormalisasi; identity akun memakai HP unique. Kedua identitas harus cocok dengan proses intake kandidat. Bonus tidak mengaktifkan atau mendaftarkan kandidat otomatis.

## Notifikasi in-app dan scheduler

Sesuai keputusan pengguna 1 Desember 2026, `in_app` adalah satu-satunya channel notifikasi dan reminder. Inbox, `unread_count`, read/unread, pagination, UUID, ownership, rate limit, CSRF dan payload allowlist tetap tersedia. PATCH preferensi mewajibkan `checkin_reminders` dan `mission_reminders` boolean, serta menerima opsional `channel: in_app` dan `reminder_hour: 0..23`. Channel lainnya menghasilkan 422 pada field `channel`. Reminder default opt-out.

Respons preferensi mempertahankan bentuk lama: `checkin_reminders`, `mission_reminders`, `channel`, `reminder_hour`, `channel_consented`. `channel` selalu `in_app`; `channel_consented` selalu false dan deprecated. Input boolean `channel_consented` masih diterima untuk kompatibilitas, tetapi diabaikan, tidak disimpan, dan tidak menentukan kelayakan reminder. Kolom channel/consent eksternal sudah dihapus. Consent terms program tetap berlaku.

In-app disimpan `delivered` secara sinkron dalam transaksi bisnis yang sama, tanpa nomor HP, verifikasi HP, provider, outbox atau kuota eksternal. Lock membership dan event key unik tetap mencegah duplikasi. Sender memeriksa ulang akun/enrollment aktif, terms, preferensi, hari lokal/check-in, status misi dan deadline sebelum menyimpan reminder. Riwayat notifikasi lama tidak dipindahkan menjadi inbox baru.

GET `/member/message-deliveries` dan GET `/admin/message-deliveries` dipertahankan sebagai arsip metadata baca dengan pagination/filter/status/allowlist dan scope akses existing. Tabel `outbound_messages` hanya riwayat inert. Migrasi 000015 membatalkan pending/failed/blocked_provider dan membersihkan seluruh encrypted payload; sent/expired/cancelled historis dan ID tidak dihapus. Tidak ada enqueue, dispatch, adapter atau retry eksternal lagi.

`hai:maintenance` tetap setiap menit untuk penghapusan tracker, purge file, retensi dan pembersihan HP invitation expired. `hai:phase2-tick` tetap setiap 15 menit untuk expiry claim serta reminder check-in dan mission ke inbox member. Reminder mengikuti flag existing, default check-in pukul 18 lokal dan window mission 24 jam, dengan opt-in per enrollment. Scheduler Laravel terdaftar; Infrastructure tetap menjalankan scheduler OS dan memantau kegagalan. Notifikasi in-app tidak memerlukan queue worker.

## Prasyarat lingkungan untuk FE

Migration baru harus berhasil pada database target. Siapkan akun Ops melalui proses administrasi terpercaya, program, versi/URL policy legal, batas unggahan, pengaturan leaderboard, secret HMAC referral yang stabil, serta flag fitur yang diperlukan. Notifikasi tidak memerlukan provider eksternal. `.env` development tidak diubah oleh pekerjaan ini.

Kontrak dapat digunakan untuk slicing FE dan automated integration test. Integrasi lokal dengan database development, scheduler target, integrasi halaman invitation, UAT browser, dan production memerlukan pemenuhan prasyarat lingkungan tersebut.
