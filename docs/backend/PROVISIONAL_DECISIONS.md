# Keputusan sementara backend HAI+

Tanggal 1 Desember 2026. Nominal poin dan dua role mengikuti keputusan pengguna terbaru. Pengaturan di bawah tetap sementara sampai PIC menetapkan kebijakan operasional. Perubahan pada aturan baru tidak menulis ulang nilai ledger atau syarat claim existing.

Keputusan pengguna 3 Desember 2026 menggantikan alur tautan dan approval akun baru: registrasi terbuka membuat akun langsung active, kemudian kembali Login. Program/periode hanya dari konfigurasi server yang valid; tanpa cohort, login tetap tersedia. BB 20–350 kg dan TB 80–250 cm maksimal dua desimal adalah batas teknis. Consent berversi dan privacy tetap berlaku. Admin tidak membuat credential; invitation/approval enrollment legacy tetap kompatibel. Lihat [PRD aktif](../PRD_PHASE1.md) dan [hasil verifikasi](OPEN_REGISTRATION_REPORT.md).

| Bidang | Keputusan yang dipakai | Cara mengubah dan penanggung jawab |
|---|---|---|
| Role | Member dan Admin Operational; akses Ops global untuk data operasional, tanpa raw tracker | PIC menetapkan kebutuhan pemisahan organisasi/program sebelum penggunaan lintas organisasi; Developer menambahkan scope bila diperlukan |
| Akun lama | Role yang tidak didukung menjadi member inactive, audit menyimpan keadaan sebelumnya; tidak dipromosikan menjadi Ops | Developer/IT menjalankan proses penetapan staff yang sah secara terpisah |
| HP | Normalisasi +628, unique canonical; nomor legacy valid di-backfill tanpa dianggap verified | Ops merekonsiliasi collision sebelum migration; aktivasi tidak memverifikasi nomor; kebijakan verifikasi pengganti belum ditetapkan |
| Auth tanpa OTP | OTP dihapus; login email/password, registrasi tertutup; recovery dan phone-change setelah onboarding nonaktif | Keputusan pengguna 1 Desember 2026; PIC menetapkan kebijakan pengganti sebelum endpoint baru dibuat |
| Invitation/grant legacy | Token 256-bit, hash SHA-256, expiry 24 jam, single-use completion; grant 15 menit dibatasi expiry; reissue/revoke mencabut grant lama | Ops mengirim link sekali melalui kanal terpercaya; FE activation legacy tetap tersedia |
| Rate limit auth | Invitation 5/menit/Ops; activation 10/menit/IP, 30/jam/token/grant; login existing dipertahankan | Infrastructure memvalidasi shared cache/rate limit lintas instance |
| Notifikasi | Hanya `in_app`; provider, outbox delivery dan consent channel eksternal dihapus | Keputusan pengguna 1 Desember 2026; arsip metadata lama dipertahankan tanpa proses pengiriman |
| Poin | Nilai awal 50/10/30/40/50/100/30/100; Admin mengelola versi aturan melalui API | Ops melakukan perubahan setelah keputusan PIC dan mencatat alasan |
| Ranking onboarding | Default tidak ikut ranking; Ops dapat mengubah eligibility untuk kejadian berikutnya | PIC/Ops melalui point-rules API |
| Ranking referral | Selalu dikecualikan | Ketentuan eksplisit pengguna, tidak dapat diaktifkan melalui API |
| Weekly reflection | Satu kredit yang belum dibalik per minggu program lokal mulai Senin | PIC menetapkan periode/frekuensi bila berbeda; Developer menyesuaikan validator periode |
| Challenge/konten | Diberikan per assignment setelah approval; jumlah assignment ditetapkan Ops | PIC/Ops menetapkan kalender dan SOP, bukan otomatis dari upload/berat |
| Nilai historis | Assignment/ledger/claim mempertahankan snapshot; assignment legacy tidak otomatis diberi nominal baru | Ops meninjau assignment/referral lama sebelum rilis; Developer tidak membuat kredit retroaktif diam-diam |
| Koreksi | Pembalik sumber append-only memperbaiki ranking periode asal; saldo negatif diperbolehkan untuk reversal poin yang sudah dibelanjakan | Ops menyelesaikan rekonsiliasi; PIC menetapkan penanganan saldo terutang |
| Misi | Draft/published/archived; rejected dan cancelled terminal untuk assignment | Ops membuat assignment/tugas baru bila diperlukan; perubahan tipe/parent setelah assignment ditolak |
| Insights | Harus terkait konten approved program/KOL yang sama; pembatalan konten membalik insights | PIC/Ops menetapkan bukti insights dan tenggat |
| Consent/legal | Terms wajib; progress dan publikasi nama terpisah; agreement pending wajib diterima saat aktivasi | PIC/Legal menyediakan isi dan versi; Ops mengunggah dokumen; Developer tidak mengarang policy |
| Tracker | Baru hanya dalam program active; koreksi milik sendiri; raw tracker tidak tersedia untuk Ops | PIC menetapkan kebutuhan koreksi khusus; akses pengecualian tidak dibuat |
| Retensi tracker | Hapus tracker 180 hari setelah end_date enrollment | `HAI_TRACKER_RETENTION_DAYS`; PIC/Legal menetapkan masa final, Infrastructure menguji backup retention |
| Permintaan penghapusan | Hapus tracker dan file milik pemohon; ledger, audit, agreement tetap disimpan | PIC/Legal menetapkan retensi rekam keuangan dan kontrak secara terpisah |
| D15 reward | Tipe voucher/discount/gift, fulfillment manual, quota/minimum-day/stock/expiry tervalidasi | Ops mengelola katalog berdasarkan persetujuan PIC |
| D16 SLA | Approval wajib, claim pending 24 jam | `HAI_PHASE2_APPROVAL_REQUIRED`, `HAI_PHASE2_CLAIM_TTL_HOURS`; PIC menetapkan SOP approver |
| D16 pending expiry | Claim baru: refund, reserved stock dilepas, kuota dipulihkan jika ada refund | `HAI_PHASE2_REFUND_PENDING_EXPIRED`; snapshot per claim; klaim lama mengikuti syarat existing |
| D16 issued expiry | Tidak refund atau restock otomatis; issued reversal default dilarang; gift fulfilled terminal | `HAI_PHASE2_REFUND_EXPIRED`, `HAI_PHASE2_ALLOW_ISSUED_REVERSAL`; PIC menetapkan sengketa dan bukti fulfillment |
| D16 fulfillment | Reference/nomor bukti wajib untuk gift; tidak mengunggah data pengiriman ke response Member | Ops menyimpan bukti pada proses fulfillment dan mencatat referensi |
| D17 voucher | Ops memverifikasi UUID, code dan key; status Available/Used/Expired; satu penggunaan | PIC memilih integrasi vendor bila diperlukan; Developer mengintegrasikan provider nyata |
| D18 kandidat | Email ASCII/HMAC existing, belum enrolled di program saat submit; nomor HP unique saat intake | PIC/Ops menyelaraskan data email dan HP, tidak menganggap email berbeda pasti orang berbeda |
| D18 cap | Bonus 100; cap awal 1.000 poin, satu invitation lifetime termasuk rejected; satu resubmission untuk kandidat sama | Cap/invite melalui environment; PIC menetapkan jumlah final. Cap tidak mengurangi nilai per bonus menjadi kredit parsial |
| D18 privasi | Tidak menyimpan kontak plaintext referral; matching internal; hapus HMAC/registry 180 hari setelah program referrer berakhir | `HAI_REFERRAL_RETENTION_DAYS`; PIC/Legal menyetujui notice dan retensi audit/keuangan |
| D19 | In-app saja, reminder opt-in; jam lokal default 18, deadline window 24 jam | Member mengatur opt-in dan jam. Tidak ada channel eksternal atau consent khusus channel; terms program tetap wajib |
| Flag rilis | Flag existing tetap fail-closed dan `.env` development tidak disentuh | PIC menentukan domain rilis; Developer/Infrastructure mengonfigurasi lingkungan sesudah rehearsal dan UAT |

MySQL development sebelumnya gagal autentikasi karena plugin yang tidak dimuat. Pekerjaan backend memakai SQLite memory dan instance MySQL disposable yang diverifikasi melalui sentinel, datadir, port, server UUID, schema dan bind address. Tidak ada perubahan plugin, akun, atau credential server development.

Kesiapan production juga membutuhkan backup/restore, rehearsal upgrade atas salinan data nyata, HTTPS/proxy/cookie, secret management, scheduler, monitoring, rollback, load test, dan UAT. Kelulusan suite terisolasi tidak menggantikan bukti operasional tersebut.

Migration 000014 mencabut undangan lama dan menghapus secret OTP tanpa menghapus history. Tabel otp_challenges tetap arsip inert agar upgrade non-destructive. Tidak ada paket Composer OTP pada baseline, sehingga composer.json/lock tidak berubah. Recovery dan phone-change tidak diganti dengan reset manual tanpa kebijakan yang sah.
