# Hasil pengujian backend/API HAI+

1 Desember 2026. Hasil final closed registration tanpa OTP.

| Run final | PASS | FAIL | SKIP | Assertions | Durasi logger | Endpoint HTTP |
|---|---:|---:|---:|---:|---:|---:|
| SQLite memory, `php artisan test` | 181 | 0 | 0 | 2687 | 29.319 s | 105/105 |
| MySQL 8.4.3 disposable, `./scripts/api-test.ps1 -Scope MySqlApi` | 160 | 0 | 0 | 2471 | 65.564 s | 105/105 |
| MySQL constraints/service/concurrency, `./scripts/api-test.ps1 -Scope MySql` | 51 | 0 | 0 | 525 | 49.402 s | 0/105 |

- `20261201-100346-15896-35aed564.jsonl`: SQLite memory, `php artisan test`.
- `20261201-100507-18656-a911dddf.jsonl`: MySQL 8.4.3 disposable, `./scripts/api-test.ps1 -Scope MySqlApi`.
- `20261201-100523-15188-0b7ef42e.jsonl`: MySQL constraints/service/concurrency, `./scripts/api-test.ps1 -Scope MySql`.

SQLite: full php artisan test setelah preflight 1 PASS/30 assertions. MySQL: seluruh tests/Feature/Api dan suite MySql constraints/service/concurrency pada instance disposable terpisah; safety preflight 12 PASS/13 assertions. Tidak ada SKIP pada tiga suite final. Negative subprocess logger memang memiliki 2 FAIL/1 SKIP dan diassert parent yang PASS; tidak ditambahkan ke totals fitur. Tidak ada automated test pada database aktif.

Scope endpoint, status sukses/denial dan gap: [endpoint coverage](API_ENDPOINT_COVERAGE.md). Detail commands, failure awal/root cause, migration, perubahan file dan blocker: [implementation report](../backend/IMPLEMENTATION_REPORT.md). Kontrol keamanan: [security report](SECURITY_COVERAGE_REPORT.md).
