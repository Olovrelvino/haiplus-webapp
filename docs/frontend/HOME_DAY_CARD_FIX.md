GATE: FAIL 1 (round 1 of 3), pemeriksaan desain global. Card yang diubah lulus pemeriksaan browser terarah.

Koreksi tampilan 3 Desember 2026 memakai file `design/hai-plus.figcraft`, frame `02 · Home` (4884), card `Hero / Day` (4893). File desain dibaca dan diekspor untuk dibandingkan, tidak diubah. Acuan diukur melalui FigCraft: card 358 × 196 px; Day 40 px pada x22/y46; `/ 90` 18 px semibold; ring 112 px pada x222/y46; angka persentase 22 px extra bold. Warna teks pendamping #F3CBB0 berasal dari node desain.

Perubahan hanya pada `resources/css/member.css` dan tes di `tests/Frontend/browser-check.mjs`. Day dan durasi memakai flex baseline dengan jarak 9 px. Ring diperbesar dari 94 menjadi 112 px, track 10 px, dan bagian tengah transparan agar latar card tetap terlihat. Posisi angka persentase mengikuti acuan. Jarak judul, tanggal selesai dan streak disesuaikan dalam card 196 px. Layar di bawah 390 px mendapat ukuran lebih kecil agar Day 90 dan persentase dua desimal tidak bertabrakan. Komposisi, font, palet dan komponen HAI+ existing dipakai kembali.

Tidak mengubah rumus kehadiran, periode pribadi, endpoint, data akun atau file FigCraft. Label kehadiran tetap sesuai koreksi bisnis sebelumnya. Tidak mengklaim pixel-perfect: isi program, tanggal, jumlah hari dan persentase memakai data aplikasi; ujung arc masih memakai conic-gradient CSS.

Verifikasi aktual:

- `npm run build`: PASS, exit 0.
- `npm run test:fe:browser -- --registration-days`: PASS, exit 0; 30 skenario pada 320, 360, 375, 390, 768 dan 1440 px. Memeriksa Day 1/3/90, periode berakhir, 0/3/89/90 check-in, refresh setelah check-in, label progress, jarak Day/durasi/ring, baseline, angka muat, ukuran dan posisi card/ring pada 390 px. Tidak ada overflow atau console error.
- Browser awal menemukan persentase terlalu lebar pada 320 px dan Day 90 bertabrakan dengan ring pada 360 px. Ukuran font/ring pada lebar sempit diperbaiki; run final di atas lulus tanpa melemahkan assertion.
- `git diff --check -- resources/css/member.css tests/Frontend/browser-check.mjs`: PASS.
- `graphify update . --no-cluster`, kemudian `graphify cluster-only . --no-label`: PASS. Graph lokal 1.585 node, 3.990 edge setelah clustering, 102 community; 0 token LLM input/output. Source yang ditunjuk graph diperiksa langsung.
- `node .agents/skills/design-taste-frontend/scripts/gate.mjs`: percobaan sandbox gagal `spawn EPERM`; dijalankan ulang dengan eskalasi. Hasil global `GATE: FAIL 1 (round 1 of 3)`: `container`, halaman tidak mempunyai `.wrap` pada 1440/390. Warning: hero-fill, nav, spill, off-viewport, cut-text. Copy tidak diperiksa karena halaman tidak menampilkan main/section/h1; consistency tidak berhasil berjalan pada kedua lebar. Tidak menambahkan waiver, mengubah checker atau memperluas scope ke shell global.

Gate Antislop untuk perubahan card: Hard Gate PASS, angka berasal dari data API dan enam lebar tanpa overflow; Purpose PASS, ukuran dan hierarki berasal dari node FigCraft; Liveliness PASS, identitas dan komposisi existing dipertahankan; Craftsmanship PASS, build dan 30 skenario browser lulus. Hasil ini bukan klaim lulus untuk keseluruhan situs.

Bukti: `storage/app/testing/fe-foundation/attendance-report.json` serta screenshot `attendance-1-0-390.png` dan `attendance-90-89-390.png`. Screenshot berisi fixture sintetis, bukan data akun nyata. Tes backend tidak diulang karena tidak ada perubahan backend. Tidak commit, push atau deploy.
