# Demo Phase 1 terisolasi

Jalankan dari root project pada PowerShell:

```powershell
npm run build
./scripts/phase1-demo.ps1
```

Masukkan password khusus demo saat prompt, minimal 12 karakter dengan huruf besar/kecil dan angka, maksimal 72 byte. Password tidak dicetak atau ditulis ke file. Server berjalan di `http://127.0.0.1:54080/#/login` sampai Ctrl+C. Port dapat diganti dengan `-Port` pada rentang 49152–65535.

Akun sintetis `demo-ops@example.test` dan `demo-kol@example.test` memakai password yang dimasukkan. Bisa juga memakai **Daftar Akun** untuk menguji pendaftaran baru tanpa Admin. Akun baru mempunyai data sendiri; data seed milik akun demo tidak disalin kepadanya.

Seed menyiapkan cohort active, consent khusus testing, baseline BB/TB, pengukuran berat, aktivitas, satu PNG sintetis untuk jalur file privat, check-in, misi to-do/submitted/approved/revision, review, saldo/ledger dan ranking. PNG adalah fixture teknis, bukan foto orang. Isi kebijakan/demo tidak untuk production. Rewards hanya wallet, riwayat dan leaderboard Phase 1.

Setiap peluncuran membuat folder acak baru pada `storage/app/testing/registration-e2e/`, dengan SQLite, sesi, cache, file privat dan log sendiri. Bootstrap memverifikasi path, marker, APP_ENV testing dan semua koneksi SQLite sebelum migration/seed. Seeder menolak database biasa/MySQL, akun Member existing, serta misi existing. Database development normal, `.env`, akun existing dan production tidak diubah. Mail, notification, bus dan HTTP eksternal diblokir/fake pada demo.

Script memakai bootstrap E2E existing agar isolasi tidak diduplikasi. Folder demo dipertahankan untuk inspeksi setelah server berhenti; script tidak mereset/menghapus database lama. Pada aplikasi normal port 8000, gunakan konfigurasi cohort/policy nyata yang dijelaskan dalam [PRD Phase 1](../PRD_PHASE1.md); script ini tidak memasangnya ke database normal.
