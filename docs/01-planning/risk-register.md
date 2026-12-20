# Risk Register — `timetable_scheduler`

> Likelihood (`L`) and Impact (`I`) are scored from `1` (lowest) to `5` (highest). `Priority = L × I`.

| ID | Risk | L | I | Priority | Testing Response |
| --- | --- | :-: | :-: | :-: | --- |
| R1 | Same-level student clashes scheduled in the same time slot | 5 | 5 | 25 | Decision table (`C4`), integration/acceptance tests, and `REQ-13` TDD/BDD feature |
| R2 | `GET /getAssignment` returns empty `[]` instead of persisted DB schedule | 5 | 4 | 20 | System test, BVA on `?level=`, defect fix, and confirmation test |
| R3 | `forwardCheck()` does not stop on empty domain wipeout, causing wasted search / slowness | 4 | 4 | 16 | Component tests for wipeout detection + performance timing |
| R4 | `null` instructors silently assigned to tutorials (`ACM215`, `MTH111`, `MTH212`) | 4 | 3 | 12 | Equivalence partitioning on qualified instructors + integration test |
| R5 | Exponential CSP/LCV degradation (`O(V·D²)`) as course count grows | 4 | 4 | 16 | Locust performance experiment at 3 load levels + risk note in completion report |
| R6 | Failed `saveToDatabase()` leaves partial or wiped timetable data | 2 | 5 | 10 | Integration test with fault injection verifying DB transaction rollback |
| R7 | SQLite write locking (`database is locked`) under concurrent load | 4 | 4 | 16 | Concurrent Locust runs + error-rate monitoring and root-cause note |
| R8 | State-mutating `GET /generate-timetable` lacks auth/CSRF protection | 4 | 4 | 16 | Security review, static analysis, and documented defect / mitigation |
| R9 | Orphaned foreign keys in `qualified_courses` (4 rows in original SQLite snapshot) | 3 | 3 | 9 | Data-integrity test on seeded database + documented cleanup in `AcademicSeeder` |
| R10 | Stale or erroneous `localStorage` cache (`[]` / failed responses / reset `lastComputedAt`) | 3 | 3 | 9 | Vitest + `renderHook` state-transition and caching tests for `useTimetable` |
| R11 | Lab rooms not matched by specialty (`ComputerLab` vs `PhysicsLab` / `BiologyLab` / `DrawingLab`) | 3 | 3 | 9 | Equivalence partitioning on room types; documented as requirement gap |
| R12 | Public `/test` debug route calls `dd()` and leaks domain internals | 3 | 2 | 6 | Static analysis + HTTP system test verifying restricted access / removal |
