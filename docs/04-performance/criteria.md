# Performance Acceptance Criteria — `timetable_scheduler`

> **Defined and committed before running Locust load tests.**

- **Date defined**: `2026-12-19`
- **Target environment**: Local macOS (arm64), PHP 8.4.1 with `PHP_CLI_SERVER_WORKERS=4 php artisan serve`, SQLite (`database/database.sqlite` seeded via `AcademicSeeder`), Python 3.12 + Locust.

## Acceptance Criteria

| Metric | Target | Rationale |
| --- | --- | --- |
| p95 latency of `GET /getAssignment` | `<= 500 ms` | Simple indexed DB read returning ~30 scheduled rows |
| p95 latency of `GET /generate-timetable` | `<= 5000 ms` | CPU-bound CSP backtracking solver + SQLite write transaction (evaluated at low concurrency and during mixed load) |
| Error rate | `<= 1%` | At most 1% failed HTTP requests across steady-state load |
| Throughput (combined workload) | `>= 5 req/s` at 10 users | Sufficient for normal department scheduling traffic |

## Load Levels & Protocol

Three justified load levels, each repeated **3 times** under identical conditions (DB reset/seeded beforehand):

1. **1 user (`u1`)** — single-user baseline (no contention, measures raw app latency).
2. **10 users (`u10`)** — normal department usage (mixed viewing and occasional generation).
3. **30 users (`u30`)** — peak traffic (stress-tests SQLite concurrency and PHP CLI server worker saturation).

Workload mix (`docs/04-performance/locustfile.py`):
- Weight `5`: `GET /getAssignment` (read-heavy viewing)
- Weight `1`: `GET /generate-timetable` (write + CPU-bound generation)
- Wait time: `1–3 s` between tasks
- Duration per run: `20 s` (3 runs × 3 levels = 9 runs total; raw CSVs saved under `docs/04-performance/raw/`).

> Known experimental limitation: `php artisan serve` uses a built-in development server (even with `PHP_CLI_SERVER_WORKERS=4`), and SQLite allows only one writer at a time. Any `database is locked` errors at higher concurrency will be recorded as genuine findings.
