# Performance Experiment — Interpretation

- **Executed**: 2026-12-20
- **Criteria**: `criteria.md` (written before execution)
- **Raw data**: `docs/04-performance/raw/` (9 runs: 3 load levels × 3 repetitions)
- **Summary**: `docs/04-performance/summary.csv`, chart: `docs/04-performance/chart.png`
- **Workload**: `locustfile.py` (weight 5 `GET /getAssignment`, weight 1 `GET /generate-timetable`,
  1–3 s wait), 20 s per run, `PHP_CLI_SERVER_WORKERS=4 php artisan serve`, SQLite with the
  academic dataset seeded and one generated timetable in the database.

## Results (mean of the 3 runs per level)

| Users | Endpoint | Requests | Throughput (req/s) | p95 (ms) | Error % |
| :-: | --- | :-: | :-: | :-: | :-: |
| 1 | getAssignment | 4.0 | 0.21 | **21** | 0.00 |
| 1 | generate-timetable | 1.3 | 0.06 | **8 958** | 0.00 |
| 1 | Aggregated | 5.3 | 0.27 | 8 947 | 0.00 |
| 10 | getAssignment | 12.3 | 0.41 | **24 749** | 0.00 |
| 10 | generate-timetable | 3.7 | 0.11 | **25 257** | 0.00 |
| 10 | Aggregated | 16.0 | **0.52** | 25 254 | 0.00 |
| 30 | getAssignment | 31.3 | 0.63 | **41 667** | 0.00 |
| 30 | generate-timetable | 5.7 | 0.11 | **43 941** | 0.00 |
| 30 | Aggregated | 37.0 | **0.74** | 43 921 | 0.00 |

## Against the acceptance criteria

| Metric | Criterion | Result | Met? |
| --- | --- | --- | :-: |
| p95 `GET /getAssignment` | ≤ 500 ms | 21 ms at 1 user; 24.7 s at 10; 41.7 s at 30 | **Partly** (baseline only) |
| p95 `GET /generate-timetable` | ≤ 5 000 ms | 8.96 s at 1 user; 25.3 s at 10; 43.9 s at 30 | **No** |
| Error rate | ≤ 1 % | 0 % in all 9 runs | **Yes** |
| Throughput at 10 users | ≥ 5 req/s | 0.52 req/s | **No** |

## Interpretation

1. **Generation is the bottleneck even with a single user.** A single `GET /generate-timetable`
   takes ≈ 9 s wall-clock on the seeded dataset (the endpoint itself reports ≈ 8.9 s of solver
   time). The 5 s criterion is therefore missed at every level. The solver is a CPU-bound
   backtracking search with an O(V·D²) LCV pass over a large domain (20 slots × rooms ×
   instructors); PHP's request process is blocked for the whole search.
2. **Read latency collapses as soon as generation is concurrent.** `getAssignment` is a simple
   indexed SQLite read and stays at ~20 ms with one user, but climbs to tens of seconds at 10 and
   30 users. This is not a slow query: it is **head-of-line blocking** on the development server.
   With `PHP_CLI_SERVER_WORKERS=4`, long-running generate requests occupy all workers, so reads
   queue behind them. This is a genuine finding about the deployment model, not about the query.
3. **Throughput is far below target** (0.52 req/s vs ≥ 5 req/s at 10 users). The fixed worker pool
   plus the 9 s CPU-bound task caps the achievable rate.
4. **No HTTP errors or SQLite lock failures were observed** in these 9 runs. Because the long
   requests serialize on the 4 workers, write transactions rarely overlap; the error-rate
   criterion passes for the wrong reason (low effective concurrency). A higher-concurrency run
   would be expected to surface `database is locked`, as predicted in the risk register (R7).
5. **Degradation starts between 1 and 10 users**, i.e. as soon as more than one generate request
   can be in flight.

## Limits of the experiment

- Development server (`php artisan serve`), not php-fpm/Octane; absolute numbers will differ in
  production.
- SQLite single-writer; concurrency findings are specific to this datastore.
- 20 s runs are short: few samples per endpoint at 1 user (4–6 requests per run), so percentiles
  are coarse.
- The workload mixes a heavy write task with reads; separating them would give cleaner
  read-latency numbers but would hide the head-of-line blocking that a real user experiences.
- One machine, one dataset; no network latency was injected.

## Conclusion

The read path meets its 500 ms target at baseline, but the system **fails the generation
latency and throughput criteria** and shows severe latency degradation under mixed load. The
dominant cause is the CPU-bound solver combined with a small worker pool. Candidate
improvements: offload generation to a queue/worker, raise the worker count, cache the last
solution, and optimize LCV (reduce its O(V·D²) cost).
