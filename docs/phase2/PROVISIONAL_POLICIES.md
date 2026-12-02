# Kebijakan provisional Phase 2

Arsip keputusan implementasi 30 November 2026. [Keputusan backend 1 Desember 2026](../backend/PROVISIONAL_DECISIONS.md) menggantikan nominal bonus/cap, aturan pending expiry, pengajuan ulang, onboarding, privasi dan notification yang berubah. Tabel lama di bawah dipertahankan sebagai riwayat pembahasan.

Belum disahkan PIC. Seluruh flag default false, bonus/cap default nol, dummy seed tidak mengaktifkan reward. PRD v1.1 tanggal 25 November 2026, halaman 15–16, 28–30 dan 34–35 menjadi sumber kebutuhan; angka pada mockup tidak menjadi aturan.

## Aturan terverifikasi dari PRD

- Debit dan reservasi stok harus satu transaksi, memeriksa akun, saldo, eligibility, stok, kuota dan duplikasi di server.
- Voucher memiliki code unik dan Available/Used/Expired; Used hanya melalui tindakan berwenang dan anti-double-use.
- Kegagalan setelah debit memerlukan rollback/reversal yang dapat ditelusuri; refund expiry belum diputuskan.
- Bonus referral baru setelah Approved + Joined nyata, bukan saat membuka link/submit; anti-self-referral, dedup dan bonus satu kali diperlukan.
- Referral menambah wallet dan dikecualikan dari leaderboard. +100 adalah usulan, bukan nilai final.
- Reminder/status ditujukan kepada KOL terkait dan tidak boleh memuat data tubuh sensitif. Kanal/frekuensi perlu PIC.

## Keputusan implementasi sementara

| Keputusan | Default / perilaku | Menunggu PIC |
|---|---|---|
| Release gate | Global `pic_approved=false` dan lima flag domain false; tidak ada API mengubahnya. | Bukti approval dan prosedur aktivasi per lingkungan. |
| Katalog D15 | Program-specific; active enrollment dalam periode; quota/minimum day eksplisit; fulfillment manual. | Daftar/nilai hadiah, syarat, penanggung jawab fulfillment, eligibility dan cakupan program. |
| Reward quota | Default schema 1 per enrollment/reward sepanjang histori; cancelled/rejected/reversed dilepas, expired tetap dihitung meski direfund. | Apakah quota menghitung claim, fulfillment, periode atau expired refund. |
| Stok | Reserve pending; consume saat approval; pending cancel/reject melepas reserve; issued reversal mengembalikan stok. Expiry issued tidak restock. | Stok fisik/vendor, aturan restock dan kuota lintas program. |
| Approval D16 | `approval_required=true`; automatic approval tersedia untuk fixture/policy yang disetujui. | Apakah approval wajib, approver cadangan dan SLA. |
| Claim expiry | `claim_ttl_hours=24`, dipotong sampai batas expiry penawaran bila lebih awal. | Durasi tunggu dan pengingat claim. |
| Voucher validity | Schema default 7 hari dari issuance; admin wajib mengirim nilai 1–365 saat authoring. | Masa penggunaan sesungguhnya dan hubungan dengan akhir program/penawaran. |
| Refund expiry | `refund_expired=false`, disnapshot per claim. Cancel/reject pending sebelum expiry mengembalikan poin. | Pending expiry dan voucher unused expired boleh refund atau tidak. |
| Issued reversal | `allow_issued_reversal=false`; jika aktif, Admin wajib reason, belum used/fulfilled. | SOP reversal, penanggung jawab, dan batas waktu. |
| Gift fulfillment | Admin action fulfill; terminal, tanpa shipping/payment/provider. | Bukti penyerahan dan SOP sengketa. |
| Voucher verification D17 | Admin Operational aktif, UUID+code, manual action, audit; kode 128-bit uppercase HEX. | Staff/vendor, metode verifikasi dan format barcode/kode. |
| Referral eligibility D18 | Referrer active dalam periode; candidate email ASCII; kandidat belum enrolled saat submit; Joined harus account/enrollment active program sama. | Calon eligible, identitas lain, verifikasi dan kebijakan referral lintas program. |
| Candidate privacy | HMAC dedicated key stabil, plaintext tidak disimpan; acknowledgment notice wajib. | Teks/versi notice, retensi, akses dan metode identifikasi kontak. Acknowledgment belum membuktikan legal consent kandidat. |
| Referral hashing key | `HAI_PHASE2_REFERRAL_HASH_KEY` harus disediakan terpisah (≥32 karakter). APP_KEY rotation aman. | Pengelolaan secret dan migrasi jika dedicated key perlu diganti. Tanpa plaintext, key lama harus dipertahankan untuk attribution existing. |
| Referral bonus/cap | `referral_bonus=0`, `referral_bonus_cap=0`; bonus snapshot saat submit; cap lifetime/enrollment. Tidak ada bonus parsial/deferred bila cap habis. | Nilai final, cap, cakupan per KOL/per program, apakah bonus parsial/backpay diperbolehkan. |
| Invite cap | `referral_invite_cap=1`, lifetime termasuk rejected. | Frekuensi, quota dan pembukaan kembali kandidat rejected. |
| Notification D19 | In-app saja; status transactional; reminder opt-in default false. | Konten, kanal tambahan, consent, frekuensi, biaya, retensi inbox. |
| Reminder | Global flag false, check-in pukul18 lokal, deadline24 jam, scheduler15 menit. | Waktu/frekuensi final; aktivasi scheduler sistem operasi dan monitoring failure. |
| Idempotency | Key lowercase ASCII 1–128; same-key/different-payload conflict; transisi terminal sama replay tanpa audit tambahan. | Klien harus menyimpan dan mengulang key yang sama untuk satu operasi. |

## Referensi resmi yang diakses

Diakses 30 November 2026. Ini contoh mekanisme platform lain, bukan aturan bisnis HAI+ atau integrasi yang dipasang.

| Sumber resmi | Fakta yang terverifikasi pada dokumentasi | Pemakaian dalam rancangan HAI+ |
|---|---|---|
| [Square, Manage Loyalty Rewards](https://developer.squareup.com/docs/loyalty-api/loyalty-rewards) | Pembuatan reward menahan poin; redemption menyelesaikan pemakaian; penghapusan reward yang belum dipakai mengembalikan poin; event lifecycle dapat ditelusuri. | Pemisahan claim, issuance, pemakaian dan reversal. HAI+ memakai ledger debit/refund sendiri, tanpa Square SDK. |
| [Voucherify, Rollback Redemption](https://docs.voucherify.io/api-reference/redemptions/rollback-redemption) | Rollback menambah histori dan dapat mengembalikan poin menurut redemption sumber. | Reversal bertaut ke debit asli dan histori tidak dihapus. Batas tiga bulan milik Voucherify tidak diadopsi sebagai aturan HAI+. |
| [Talon.One, Manage campaign budgets](https://docs.talon.one/docs/product/campaigns/settings/manage-campaign-budgets) | Budget dapat membatasi benefit pada campaign, customer profile atau referral code. | Cap bonus dan quota terkonfigurasi. Angka/cakupan cap HAI+ tetap provisional. |
| [ReferralCandy 101](https://help.referralcandy.com/en/articles/6490013-referralcandy-101) | Reward mengikuti kondisi dan proses review; referral yang dianggap fraud dapat didiskualifikasi; memperoleh reward dan fulfillment merupakan tahap berbeda. | Review sebelum bonus dan fulfillment terpisah. Syarat pembelian e-commerce tidak diadopsi; HAI+ memakai Approved + Joined dari PRD. |

Tidak ada klaim bahwa default HAI+ disarankan vendor tersebut. Tidak ada dependensi/integrasi provider ditambahkan.

## Migrasi dan rollback operasional

Migration 000008–000012 hanya menambah kolom/tabel/index/FK dan UUID backfill, tidak mengganti numeric PK/FK, menghapus row, atau mengubah saldo lama. Resource lama tetap memiliki ID internal dan hubungan yang sama. UUID baru diisi bertahap 500 row dengan compare-and-set lalu dikunci NOT NULL/UNIQUE dan default generator database.

MySQL ALTER/index/FK dan perubahan UUID nullable menjadi NOT NULL dapat mengambil metadata lock atau membangun ulang tabel; MySQL DDL tidak seluruhnya transactional. Sebelum menerapkan ke data nyata: backup teruji, maintenance window, pause writer Phase 2, hitung row/ukuran/duplikasi, uji restore dan durasi DDL pada salinan dummy yang representatif. Implementasi sesi ini menerapkan migrasi hanya pada SQLite memory dan MySQL disposable. Tidak menjalankan migration di database development/staging/production.

Rollback aplikasi: matikan flag dan kembalikan kode aplikasi, pertahankan tabel/ledger/audit/UUID. `down()` Phase 2 sengaja menolak penghapusan histori. Rollback transaksi diuji lewat injected failures, terpisah dari rollback DDL. API Phase 1 dipertahankan; client Phase 2 perlu kontrak baru termasuk lowercase key dan timestamp katalog berzona.

Legacy rewards tanpa program tidak dapat di-claim. Legacy claims/referrals tanpa snapshot tidak boleh otomatis ditransisikan/diberi bonus. Registry referral mempertahankan satu attribution pertama per program/hash tanpa menghapus competing row; Joined memeriksa attribution registry. Rekonsiliasi PIC/Ops diperlukan untuk data legacy, format hash lama, multi-voucher partial use dan gift issued yang belum diselesaikan. Jangan mengisi snapshot/approval historis secara massal tanpa bukti.

## Dummy data dan aktivasi

`Database\Seeders\PhaseTwoDemoSeeder` hanya boleh berjalan di APP_ENV=testing, konfigurasi uncached, seluruh koneksi SQL SQLite memory, dan PRAGMA tanpa persisted/attached DB. Seed membuat program/member sintetik, kredit dummy non-ranking dan tiga reward inactive. Default seeder tidak memanggilnya. Seeder tidak mengubah flag, membuat kredensial riil, atau memberi nilai finansial nyata.

PIC harus menyetujui D15–D19, privacy/retensi/notice Phase 1 yang masih terbuka, dan hasil UAT sebelum konfigurasi diaktifkan untuk data riil. Tidak ada frontend, administrasi sistem tambahan, deployment, scheduler OS, email/WA/push atau shipping/payment integration pada perubahan historis ini.
