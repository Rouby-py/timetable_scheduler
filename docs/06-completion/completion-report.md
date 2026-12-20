# Completion Report

## 1. Execution summary

| Level | Tests | Passed | Failed |
| --- | :-: | :-: | :-: |
| Component (Pest Unit) | 49 | 49 | 0 |
| Integration (Pest) | 13 | 13 | 0 |
| System (Pest Feature) | 12 | 12 | 0 |
| Acceptance (Pest) | 3 | 3 | 0 |
| Frontend (Vitest) | 10 | 10 | 0 |
| Starter-kit (out of scope) | 41 | 41 | 0 |
| **Total PHP** | **118** | **118** | **0** |

Evidence: `docs/03-evidence/logs/pest-final.txt` (482 assertions), Vitest run (10 passed),
`npm run types` and `npm run lint` clean, `vendor/bin/pint --test` clean.

## 2. Coverage

- Frontend: v8 coverage enabled in `vitest.config.ts`.
- Backend: Xdebug/PCOV is **not available on the local PHP binary**, so no local coverage
  number exists. CI installs Xdebug and enforces `--min=70` (see
  `docs/03-evidence/coverage-initial/README.md`).
- White-box targets: `ConstraintChecker::isConsistentPair`, `DomainBuilder::build`.

Coverage is therefore **not evidenced locally**; this is a stated limitation, not an assumed pass.

## 3. Defects

See `docs/05-defects/defect-register.md`.

| Severity | Total | Fixed/Verified | Open |
| --- | :-: | :-: | :-: |
| Critical | 1 | 1 | 0 |
| High | 4 | 2 | 2 |
| Medium | 6 | 3 | 3 |
| Low | 6 | 2 | 4 |
| **Total** | **17** | **8** | **9** |

Open High defects: **DEF-07** (state-mutating `GET /generate-timetable` without auth/CSRF) and
**DEF-15** (generation p95 ≈ 9 s vs the 5 s criterion).

## 4. Remaining risks and test limitations

- Solver generation is CPU-bound (~9 s) and blocks the dev-server workers; read latency degrades
  sharply under mixed load (`docs/04-performance/interpretation.md`).
- SQLite single-writer behavior means lock errors are expected at higher true concurrency; the
  load runs did not reach it because requests serialized.
- The 165-course dataset is seeded and integrity-checked, but the solver still schedules the
  17-course subset.
- No browser-level (Playwright) tests; page defects (DEF-12) are covered by manual/static review.
- No PHPStan report locally (network timeout); CI is configured to run Larastan.
- PHPUnit/CI runs are local equivalents; the GitHub Actions green/red pages are pending a push.
- Security testing is a review, not a penetration test.
- BDD: `features/level_clash.feature` documents the three Given-When-Then scenarios, but Behat
  could not be installed (network); the executable equivalents are the Pest acceptance tests
  `tests/Acceptance/LevelClashAcceptanceTest.php`.

## 5. Exit criteria check (from `docs/01-planning/test-plan.md`)

| Criterion | Status |
| --- | --- |
| 100% of high/critical-priority tests executed | **Met** |
| ≥ 90% pass rate | **Met** (100%) |
| Zero open Critical defects | **Met** |
| ≥10 component, 5 integration, 5 system, 3 acceptance | **Met** (49/13/12/3) |
| Statement/line coverage ≥ 70% documented | **Not verified locally** (no driver); CI gate configured |
| Performance experiment 3 levels × 3 runs + chart + interpretation | **Met** (executed; criteria missed) |
| CI workflow verified (green and red) | **Partially met** (workflow + local green; remote runs pending) |

## 6. Recommendation

**No-Go for production deployment.** Two High defects remain open: the unauthenticated
state-mutating GET and the missed generation-latency/throughput criteria. The system is stable and
correct for the in-scope functional requirements (all Critical/High functional tests pass), so it
is suitable for a course demo, but the performance and security findings must be addressed before
real use.

Justification: zero open Critical defects and 100% functional pass rate support correctness;
the performance table shows p95 ≈ 9 s at 1 user and ≈ 44 s at 30 users for generation, with reads
blocked behind it, which violates the pre-registered criteria.

## 7. Retrospective

**What worked**
- The characterization test made the solver refactor safe: the response shape, 17 assignments and
  30 sessions stayed identical.
- Requirements-based black-box design followed by ATDD exposed a real Critical defect (same-level
  clashes) that no static tool could see.
- Explicit cache validity rules turned two flaky UI behaviors into deterministic Vitest cases.

**What was hard**
- The network was unreliable: Composer/PHPStan downloads timed out repeatedly, which blocked
  PHPStan and the coverage driver.
- Generation is slow, which makes system tests and load tests expensive.

**What we would do differently**
- Split the load experiment into read-only and generation-only phases, and move generation to a
  queue/worker.
- Add the level requirement to the model from the start instead of discovering it in Activity E.
- Install a coverage driver (or use phpdbg) before the first white-box phase.
