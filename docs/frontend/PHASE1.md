# Slicing Phase 1 HAI+

## Cakupan sebelum implementasi

Sumber: PRD §4.1, §5.1–5.2, §7.1–7.6, §7.9–7.10; `docs/backend/API_CONTRACT.md` menggantikan ketentuan auth/role lama. Struktur controller diverifikasi setelah `graphify query` (hasil terpotong pada budget 1200; source dibaca langsung). Foundation Blade/Vite/Tailwind/JavaScript native dipakai ulang.

| Halaman | Endpoint `/api` yang dibutuhkan | Cakupan |
|---|---|---|
| Login | POST login, GET me, DELETE session, GET csrf-cookie | Email/password; tanpa registrasi/reset/OTP |
| Activation | POST activation/session, GET activation/policies, GET activation/agreements, GET activation/agreements/{id}/download, POST activation/completion | Token fragment, grant, password, consent berversi, agreement pending, kembali login |
| Member Home | GET member/programs, GET member/consents, GET member/programs/{id}/home, POST …/checkins | Periode, hari, streak, kalender, saldo, misi terdekat dari API |
| Member Tracker | GET/POST …/weights, …/activities, …/photos; PATCH/DELETE …/{kind}/{id} | Privat; grafik dan riwayat, foto opsional, koreksi/hapus; signed download URL |
| Member Missions | GET …/mission-assignments, GET …/mission-assignments/{id}, POST …/{id}/submissions | Brief, bukti sesuai mode, revisi, histori versi/review |
| Member Rewards | GET …/wallet, GET …/leaderboard?period=weekly\|monthly | Saldo/ledger dan ranking saja; katalog/claim/referral/voucher ditunda |
| Member Profile | GET/PATCH member/profile, GET/POST/DELETE member/consents/{type}, GET …/agreements, GET …/agreements/{id}/download, POST …/{id}/acceptance | Identitas/sosial, riwayat program, consent/agreement; HP tidak diedit |
| Member Privacy | GET/POST …/privacy-requests, GET …/privacy-requests/{id}/export | Export/penghapusan tracker sesuai kontrak, termasuk setelah withdrawal |
| Admin Dashboard/Profile | GET admin/programs, admin/program-members, admin/mission-submissions, admin/programs/{id}/participation; GET me | Ringkasan berlabel cakupan; identitas Admin read-only |
| Admin KOL Management | POST/PATCH admin/member-accounts, GET/POST/PATCH admin/program-members, PATCH …/approval, PATCH …/activation, POST …/transitions, POST/DELETE …/invitations, POST …/agreements | Intake, enrollment, approval/lifecycle, invitation sekali, PDF |
| Admin Missions | GET/POST admin/missions, PUT admin/missions/{id}, POST …/{id}/assignments | Brief, tipe, deadline offset, evidence, assignment |
| Admin Review | GET admin/mission-submissions, GET admin/mission-assignments/{id}, POST …/{id}/submissions/{id}/review, POST …/{id}/cancellation | Versi/bukti, keputusan beralasan, cancellation/reversal terkait |
| Admin Participation/Reports | GET admin/programs/{id}/participation, GET …/participation/export, GET admin/program-members/{id}/checkins | Rekap non-kesehatan, CSV; hanya filter program tersedia |
| Admin Points | GET/POST admin/point-rules, PUT/DELETE …/{id}, GET admin/program-members/{id}/wallet, POST …/{id}/point-adjustments, POST …/{id}/point-transactions/{id}/reversal; GET admin/programs/{id}/leaderboard | Versi aturan, ledger/koreksi beralasan dan idempotensi |

Tidak ada endpoint profil Admin editable, statistik dashboard global, filter rentang laporan, daftar akun inactive tanpa enrollment, raw tracker Admin, maupun agreement Admin GET. UI tidak mengarang akses tersebut. Reminder/inbox, reward redemption, referral dan voucher adalah Phase 2. Reset credential/HP sesudah onboarding nonaktif menurut kontrak terbaru.

## Keputusan implementasi

- Komponen, API client, auth store, shell dan seluruh design tokens Foundation dipakai ulang. Visual mengacu `DESIGN.md`, Home dan Admin Submission Review WEBP: panel progres terpusat, daftar misi, status berteks, tabel dan keputusan review. Tidak ada aset baru.
- `/activation` disediakan sebagai entry HTML statis di `public/activation/index.html`; tidak menambah route/controller Laravel. Hosting perlu melayani direktori statis dengan index.html. Entry membaca manifest build existing, bukan hash aset hardcoded. Token segera dihapus dari address bar oleh aplikasi, tidak disimpan/ditulis log.
- Pilihan program, halaman pagination, tab dan detail memakai parameter hash; ID selalu dari response dalam scope role. Tidak memakai localStorage untuk data program atau credential.
- Semua request produksi memakai API origin yang sama. Fixture hanya digunakan oleh tes. Tidak ada perubahan backend, database, migration, kontrak atau `.env`.

## Validasi dan batasan

### Hasil aktual 2 Desember 2026

| Pemeriksaan | Hasil |
|---|---|
| `npm run build` | PASS; 18 modules; JS 61,51 kB (gzip 20,18), CSS 29,80 kB (gzip 6,52). Tanpa dependency baru |
| `npm run check:fe` | PASS; syntax seluruh modul JS di `resources/js` melalui Node. Repo belum memiliki ESLint; tidak mengklaim pemeriksaan ESLint |
| `npm run test:fe` | 26 PASS, 0 FAIL, 0 SKIP |
| `npm run test:fe:browser` | PASS; 51 pemeriksaan responsive/state, beserta click-through dan mutasi di bawah; tanpa exception runtime tak terduga |
| `php artisan test --filter=TestingDatabaseIsolationTest` | 1 PASS, 30 assertions; seluruh koneksi SQL SQLite memory, tanpa Redis |
| `php artisan test` | 184 PASS, 0 FAIL, 0 SKIP, 2.824 assertions; 105/105 pasangan method/template endpoint teramati pada suite existing |
| `git diff --check` | PASS; hanya pemberitahuan normalisasi CRLF pada Blade Foundation existing |

Browser memakai Chrome headless dan fixture HTTP **hanya di proses tes**. Modul produksi memakai `/api` aktual tanpa data fallback atau akun contoh. Regresi Laravel menguji implementasi backend sebenarnya menggunakan HTTP Feature Tests terisolasi, terpisah dari browser fixture; angka 105/105 bukan klaim seluruh business rule atau seluruh frontend telah diuji end-to-end pada server target. Parent log: `storage/logs/api-testing/20261202-043335-2992-9a279b47.jsonl`. Child log fixture negatif sanitizer berisi FAIL/SKIP yang memang diuji oleh parent; bukan kegagalan run regresi.

Artefak lokal ignored berada di `storage/app/testing/fe-foundation/`: `browser-report.json`, screenshot `phase1-home-390.png`, `phase1-wallet-1440.png`, `phase1-review-390.png`, `phase1-admin-points-1440.png`, serta screenshot Foundation. Data browser sintetis dan request log hanya mencatat path template tanpa query/secret/identifier. Tidak ada akses database development, migration, instalasi dependency, commit, push, atau deployment.

### Click-through dan integrasi

- Login: tampil/sembunyi password, 422 dengan fokus dan nilai tetap, 429 mengikuti Retry-After, login kedua role, seluruh navigasi, guard lawan role/guest, reload, logout gagal/retry, pemulihan sesi 503 dan 404. Skip link Enter serta menu Admin Escape diperiksa.
- Activation: entry HTML statis memuat manifest/font/build aktual; token fragment dikirim hanya pada POST session lalu hilang dari URL; tidak masuk localStorage/sessionStorage; kebijakan dan agreement pending dimuat; completion mengirim versi persis dan kembali ke login. Expiry/revocation/replay ditangani server; automated Laravel suite existing mencakup aturan tersebut.
- Home/Tracker: konteks program, check-in dan refresh saldo/streak; tambah/koreksi/hapus berat; grafik; aktivitas; unggah foto multipart dan pratinjau blob privat yang dapat ditutup. Member dengan satu program tidak diberi selector berulang agar check-in tetap dekat bagian atas layar. API 422 fokus ke field dan mempertahankan nilai; gate consent; 403/503 dan retry; pagination mengikuti nomor halaman server, tidak mengikuti origin URL pagination.
- Missions: detail brief, submission link melalui multipart, histori versi 1, review revision dan catatan Admin, pengiriman revisi versi 2, approval, lalu cancellation. Bukti memakai mode API; tidak menghitung kredit poin sendiri.
- Profil/poin: perubahan identitas/sosial tanpa HP, agreement acceptance, grant/withdraw progress consent, privacy export/delete request, unduh ekspor, wallet, periode ranking monthly/weekly. Timestamp database tanpa offset diperlakukan UTC; tanggal bisnis tidak bergeser mengikuti timezone browser.
- Ops: intake akun inactive, enrollment, approval, koreksi akun/periode, aktivasi enrollment akun active, suspension, unggah PDF, terbitkan/salin/sembunyikan/cabut invitation, create/edit master misi, assignment **201 tanpa body**, rules create/version/retire, adjustment dan reversal kredit. Retry adjustment setelah 503 memakai key yang sama untuk payload yang sama. Reports/CSV memakai endpoint yang tersedia.
- Viewport: Foundation 320/360/390/430/768/1280/1440; tambahan wallet dan empat halaman Admin 320/390/768/1440; activation/foto 390; teks 200% pada 320. Tidak ada overflow dokumen, kontrol tanpa nama, atau target di bawah 44px (checkbox diukur melalui label gabungan). Satu h1, font lokal termuat, shell Member ≤480px. Overflow tabel dibatasi pada region tabel.

### File sesi Phase 1

| Jenis | File |
|---|---|
| Ditambah | `public/activation/index.html` |
| Ditambah | `resources/js/components/forms.js`, `resources/js/components/data.js` |
| Ditambah | `resources/js/pages/activation.js`, `program.js`, `member.js`, `tracker.js`, `missions.js`, `points.js`, `admin.js` |
| Diubah dari Foundation | `resources/js/app.js`, `api/client.js`, `auth/store.js`, `components/ui.js`, `layouts/shells.js`, `routing/routes.js`, `pages/login.js` |
| Diubah | `resources/css/app.css`, `package.json` (script syntax; dependency tetap) |
| Tes | `tests/Frontend/browser-check.mjs`, `client.test.mjs`; ditambah `phase1.test.mjs`, `phase1-fixture.mjs`, `check-syntax.mjs` |
| Dokumentasi | `docs/frontend/PHASE1.md` |

Blade, Vite config, tokens, ikon, tes root Laravel dan dokumen Foundation yang sudah ada sebelum sesi ini dipertahankan. Git working tree juga masih mencatat pekerjaan Foundation sebelumnya; tidak dihapus atau di-commit.

### Review dan Antislop Delivery Gate

Arah dari Foundation/`DESIGN.md` dan WEBP dinyatakan sebelum coding: bidang ivory/terracotta, aksen honey untuk progres, panel Member, tabel Admin, komponen dan tokens sama. Dials Foundation **ENERGY 1 / RHYTHM 2 / MOTION 1** diteruskan; tidak menambahkan hero, shader, foto pemasaran, ikon, logo, atau dependency. Tampilan aplikasi mengutamakan data/form, bukan pola landing page dari skill taste.

- R-02 PASS: UI tidak memakai em dash; rentang tanggal memakai en dash, bukan copy promosi.
- R-03 PASS: pemeriksaan browser pada viewport di atas mendeteksi overflow dokumen dan lolos; tabel memiliki region scroll tersendiri.
- R-17/R-18/R-36/R-38 PASS: seluruh angka/nama produksi berasal dari response API; tidak ada testimonial atau klaim performa/keamanan fiktif. Statistik Admin berlabel halaman pertama.
- R-23/R-24 PASS: aset Foundation dipakai ulang; semua tujuan nav memiliki renderer dan guard. Fitur Phase 2 tidak ditambahkan ke menu.
- R-25 PASS: pasangan warna memakai tokens yang sudah diverifikasi Foundation (teks normal minimal 5,80:1 pada matriks yang digunakan); tidak ada warna teks baru. Panel progres memakai teks putih pada terracotta dan status selalu berlabel.
- R-26/R-35 PASS: build, form, selector, tabs, disclosure, navigasi, clipboard/fallback, private preview, download, konfirmasi, retry, logout dan pola mutasi bersama dijalankan melalui browser; rincian tindakan tercatat di atas. Tidak ada tombol dekoratif tanpa handler.
- R-27 PASS: `remotePanel`, collection dan mutation form menampilkan loading/empty/error dan recovery; 403/503/422/429 diuji browser, 401/419/timeout/parser diuji client/store dan suite Laravel.
- R-28 PASS: tidak ada FAQ.
- R-32/R-39 PASS: native control/label/landmark; focus-visible existing, fokus error pertama, skip link dan Escape menu diuji. Konfirmasi memakai dialog native browser; gambar punya alt dan ukuran. Motion existing mengikuti reduced-motion; zoom tetap aktif.
- R-33/R-34 PASS: perubahan ditulis pada source dengan apply_patch; satu tema terang sesuai design system, tanpa patch runtime atau toggle tema.
- R-37 PASS: arah desain sudah tersedia dari Foundation dan dinyatakan sebelum implementasi.
- R-40 PASS: font lokal dan build nyata diperiksa; pratinjau gambar punya dimensi dan dimuat atas tindakan pengguna. Tidak ada klaim Web Vitals yang belum diukur.
- Purpose-Gate PASS: panel progres menonjolkan periode/hari; warna status membantu review; outline icons sesuai referensi; accordion mengurangi kepadatan form operasional. Tidak ada gradien/glow, efek dekoratif, ilustrasi atau tipografi tambahan.
- Liveliness PASS: progres terracotta sebagai fokus Home, ritme panel/kalender/daftar, accent honey pada progress, serta shell role-specific mempertahankan identitas HAI+; screenshot ditinjau langsung.
- C-1/C-2/C-3/C-4/C-5 dan Quality Locks PASS: hanya konten program/operasi yang diperlukan, radius dan spacing mengikuti tokens, CTA menyebut tindakan, state/keyboard/mobile diperiksa, tanpa klaim/data buatan pada aplikasi.

Review terhubung menemukan dan memperbaiki parser assignment 201 kosong, timezone detail global Admin, respons stale setelah navigasi, hilangnya form saat revalidasi visibility, fokus error, dan key retry. Snapshot/otorisasi/poin tetap diputuskan backend. Tidak ada perubahan otorisasi server untuk memudahkan UI.

### Graphify

`graphify update . --no-cluster` PASS (lokal AST, tanpa LLM), kemudian `graphify cluster-only . --no-label` PASS. Update final mendeteksi 3 file berubah dan mengekstrak 2 file kode; graph 1.390 nodes, 3.495 raw edges, 3.388 post-build edges, 95 communities. `graphify diagnose multigraph --json --max-examples 0`: missing/dangling/unverified 0; **5 self-loop, 30 potensi kolaps pasangan edge undirected**. Ini keterbatasan indeks, bukan bukti kegagalan runtime; source tetap diperiksa langsung. Run resolusi penuh sebelumnya melewati 13 file tak terklasifikasi dan 23 file tanpa simbol. Exclusion secrets, database, storage, dependencies dan build dipertahankan. Biaya LLM: 0 token input/output. Output ignored: `graphify-out/graph.json`, `GRAPH_REPORT.md`, `graph.html`.

### Belum diuji / pekerjaan lanjutan

- UAT browser dengan API/sesi/database target belum dilakukan. Tidak ada akun/credential target yang digunakan atau diminta. Pengujian browser fixture dan regresi HTTP backend dilaporkan terpisah.
- Host harus menyajikan directory index HTML untuk `/activation/`; konfigurasi Laragon/Apache/Nginx target belum diuji. Entry aktivasi memakai build, sehingga jalankan `npm run build` setelah mengubah source. Tidak ada perubahan route/backend untuk fallback server.
- Aturan legal, versi/URL policy, program, upload policy, flags dan akun Ops harus tersedia di lingkungan target. UI menampilkan 503 jika konfigurasi server belum siap.
- API belum memberi agregat global, filter rentang laporan, read profil/sosial KOL bagi Ops, read agreement Ops, maupun discovery akun inactive tanpa enrollment. Intake yang sukses tetapi enrollment tertunda menampilkan ID akun agar enrollment bisa dilanjutkan. Bila response create account hilang, pencarian/recovery memerlukan proses Ops yang sudah disetujui; FE tidak membuat endpoint baru.
- Master mission response belum mengembalikan `parent_mission_id`; mengedit insights memerlukan memilih ulang ID konten induk yang benar. Assignment lama/approved dapat dibuka kembali dengan URL detail yang sudah tersedia; API antrean Ops hanya memuat submitted.
- Grafik berat menampilkan data pada halaman riwayat yang sedang dipilih, bukan agregat seluruh riwayat. Riwayat check-in mengikuti jendela data Home yang disediakan server. Ekspor JSON menyediakan metadata foto; shortcut unduh foto export satu per satu sesudah withdrawal belum dibuat.
- Tidak ada rehearsal scheduler, retensi file, upgrade database, MySQL concurrency baru, pemeriksaan perangkat fisik, pembaca layar, atau Web Vitals pada sesi FE ini. Full regression SQLite existing mencakup keamanan dan kontrak backend; bukan pengganti pemeriksaan lingkungan target.
- Phase 2 (katalog/redeem/voucher/referral/inbox/reminder), reset credential dan perubahan HP pasca-onboarding tidak diimplementasikan. Logo/favicon resmi masih belum tersedia dari Foundation.
