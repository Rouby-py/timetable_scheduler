# Confirmation & Regression Record

For each fixed defect: (1) the test that exposed it was re-run (**confirmation**), then
(2) the whole suite was re-run (**regression**).

| Defect | Fix commit | Confirmation test | Result | Regression run | Result |
| --- | --- | --- | :-: | --- | :-: |
| DEF-01 | `1c00899` | `TimetableApiTest > returns the persisted timetable from getAssignment` | Pass | `pest` (118 tests) | 118 Pass |
| DEF-02 | `dec2ffd`..`575d6fa` | `LevelClashAcceptanceTest > AT-01` | Pass | `pest` (118 tests) | 118 Pass |
| DEF-03 | `592a77a` | `use-timetable.test.ts > ST7` | Pass | `vitest run` (10 tests) | 10 Pass |
| DEF-04 | `592a77a` | `use-timetable.test.ts > ST9` | Pass | `vitest run` (10 tests) | 10 Pass |
| DEF-05 | `1c00899` | `ModelRelationshipsTest` (2 tests) | Pass | `pest` (118 tests) | 118 Pass |
| DEF-06 | route guard | `DebugRouteTest` | Pass | `pest` (118 tests) | 118 Pass |
| DEF-11 | `1c00899` | `RoomFilterTest > tutorial cap 0` | Pass | `pest` (118 tests) | 118 Pass |
| DEF-12 | `3fda60e` | Manual/static review (no page-level test) | Pass | `npm run types` + `npm run lint` | Pass |

Final regression evidence: `docs/03-evidence/logs/pest-final.txt` (118 passed, 422 assertions)
and the Vitest run (10 passed).

Open defects (DEF-07, DEF-08, DEF-09, DEF-10, DEF-13, DEF-15, DEF-16, DEF-17) have no fix commit
and are carried in the completion report as remaining risks.
