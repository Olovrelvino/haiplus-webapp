# Graphify: refactor authentication HAI+

Laporan historis sesi authentication. Struktur notifikasi/outbox dan hasil refresh terbaru tersedia dalam [laporan in-app](IN_APP_ONLY_REPORT.md).

1 Desember 2026. Graph hanya dipakai untuk orientasi struktur. Validasi perilaku berasal dari source dan Laravel HTTP/service tests. Tidak ada ekstraksi semantik, upload kode, atau instalasi plugin/dependency.

## Commands dan hasil aktual

CLI lokal `C:/Users/genji/.local/bin/graphify.exe`, versi terpasang 0.9.112. Interpreter yang sudah tercatat pada graphify-out/.graphify_python digunakan untuk inspeksi JSON. Skill Codex bundled serta references/query.md dan references/update.md dibaca.

| Command | Hasil |
|---|---|
| `graphify reflect --if-stale` | Exit 0; 0 memories/corrections, lessons tersedia |
| `graphify query "account activation invitation session otp login" --budget 1200` | Exit 0; kosakata berasal dari node graph. Baseline 1.194 nodes; query menemukan 215 nodes, output dibatasi 36. Pembacaan source terarah melengkapi hasil yang terpotong |
| `graphify update . --no-cluster` | Exit 0; 40/169 file berubah dipindai, 37 file AST diekstrak; 1.240 nodes, 2.821 raw edges |
| `graphify cluster-only . --no-label` | Exit 0; 1.240 nodes, 2.739 post-build edges, 100 communities; graph.json, GRAPH_REPORT.md dan graph.html diperbarui |
| `graphify diagnose multigraph --max-examples 1` | Exit 0; 0 missing endpoints, 0 dangling endpoints, 2 self-loop, 6 kemungkinan same-endpoint edge collapse undirected; 5 directed; 5 relation-variant groups |

Token cost yang dilaporkan: **0 input / 0 output LLM**. Tidak memakai external semantic service. Corpus check mode cluster-only tidak menyediakan statistik file lengkap; angka file berasal dari output update, bukan klaim full semantic coverage.

Refresh terakhir setelah dokumentasi: update exit 0, enam perubahan non-code dari 170 file terdeteksi; AST tidak dibangun ulang karena tidak ada code yang berubah. Cluster-only kembali exit 0 dengan jumlah nodes/edges/communities yang sama. Pemeriksaan node source auth menemukan nol simbol requestOtp, phoneChange atau recovery yang retired.

## Dependency yang dipakai

Source awal mengidentifikasi AccountActivation, ActivationController, ProgramMemberController, SessionController dan test OTP/completion. Inspeksi caller menemukan AppServiceProvider/limiter, User/ProgramMember/access gates, ApiSessionSecurity, policy/consent/agreement, PointRules, MessageOutbox, HaiMaintenance dan MySQL worker.

Sesudah refactor, AccountActivation menangani issue/revoke/eligibility/grant. ActivationController memakai helper itu untuk session/policy/agreement/completion serta row-lock dan atomic activation. ProgramMemberController memakai revoke untuk koreksi HP intake. Notification tetap memakai MessageOutbox; authentication tidak mengantrekan pesan lagi. Worker race memanggil controller yang sama, dengan hasil service yang tidak dihitung sebagai HTTP.

AST tidak membuktikan relasi Laravel dinamis, gate runtime, transaksi atau behavior policy. Tiga file tidak menghasilkan simbol AST: config/hai.php, scripts/api-test.ps1, tests/MySql/api-bootstrap.php. Pemeriksaan file tersebut dilakukan lewat source dan eksekusi suite, bukan melalui asumsi graph.

Audit source_file graph menemukan **0 path terlarang** untuk storage, vendor, node_modules, .env, .agents, .codex, secrets dan credentials. Exclusion tidak dibuka untuk menambah kepadatan graph. Repository sudah ada saat inspeksi; HEAD dibaca sebagai 42db76e, sesuai metadata graph. Working tree memuat pekerjaan sebelum sesi; tidak ada init, hook, commit atau push.

## Keterbatasan graph

Diagnostic self-loop dan edge-collapse di atas tetap menjadi warning integritas, bukan disembunyikan sebagai graph sempurna. Contoh pasangan: tests_mysql_isolation_isolation_verifyserver dan pdo memiliki relasi references serta references_constant. Gunakan source jika penafsiran satu edge bergantung pada jenis relasi yang terlipat. Tidak ada missing/dangling endpoint yang ditemukan.

Ringkasan hasil navigasi auto-generated:

- God nodes: User 53 edges; HaiBackendCompletionTest 35; HaiMissionCoverageTest dan TestCase 23; HaiClosedRegistrationTest 22.
- Surprising connections: closure di ProgramMemberController dan AppServiceProvider mereferensikan konstanta User. Ini hubungan AST, bukan temuan kerentanan.
- Suggested questions meliputi hubungan lintas community HaiBackendCompletionTest/User dan pemisahan Community 0; cohesion Community 0 adalah 0.041666666666666664. Tidak dilakukan refactor arsitektur di luar authentication hanya karena saran graph.

Artefak lokal:

- [graph.json](../../graphify-out/graph.json)
- [GRAPH_REPORT.md](../../graphify-out/GRAPH_REPORT.md)
- [graph.html](../../graphify-out/graph.html)

Bukti runtime dan batas validasi: [IMPLEMENTATION_REPORT.md](IMPLEMENTATION_REPORT.md), [API endpoint coverage](../audit/API_ENDPOINT_COVERAGE.md), [security coverage](../audit/SECURITY_COVERAGE_REPORT.md).
