# Defect Register

> Defects were verified by running the system before being logged. Severity:
> **Critical** (wrong timetable / data corruption), **High**, **Medium**, **Low**.

| ID | Req / test ref | Environment | Steps to reproduce | Expected | Actual | Severity | Status | Evidence / fix |
| --- | --- | --- | --- | --- | --- | :-: | --- | --- |
| DEF-01 | REQ-11 / `TimetableApiTest` | macOS, PHP 8.4, SQLite | 1) `GET /generate-timetable` 2) `GET /getAssignment` | The saved timetable is returned | Empty JSON (`$this->assignment` is a per-request property) | **High** | **Fixed → Verified** | Commit `1c00899`; `tests/Feature/TimetableApiTest.php`; RCA-01 |
| DEF-02 | REQ-13 / AT-01 | macOS, PHP 8.4, SQLite | Generate a timetable and group the saved rows by `(level, day, start_time)` | No group has more than one session | Several same-level sessions shared a slot | **Critical** | **Fixed → Verified** | TDD commits `dec2ffd`..`575d6fa`; AT-01; RCA-02 |
| DEF-03 | REQ-12 / ST7 | jsdom, Vitest | Store `timetableData` + an old `timetableLastComputed`, mount the hook | The stored timestamp is preserved | The save effect overwrote it with "now" | **Medium** | **Fixed → Verified** | Commit `592a77a`; Vitest ST7 |
| DEF-04 | REQ-12 / ST9 | jsdom, Vitest | `GET /getAssignment` returns `[]`, mount the hook | Nothing is cached | `"[]"` was written to `localStorage` | **High** | **Fixed → Verified** | Commit `592a77a`; Vitest ST9; RCA-03 |
| DEF-05 | REQ-09 / `ModelRelationshipsTest` | macOS, PHP 8.4, SQLite | Call `$timetable->course`, `$course->timetable` | `BelongsTo` / `HasMany` behave as expected | Relations were inverted (`HasOne`/`BelongsTo`) | **Medium** | **Fixed → Verified** | Commit `1c00899`; `tests/Integration/ModelRelationshipsTest.php` |
| DEF-06 | Security / `DebugRouteTest` | macOS, PHP 8.4 | `GET /test` on any environment | Debug endpoint is not publicly reachable | `dd($domain)` dumped internals | **Medium** | **Fixed → Verified** | `routes/web.php` now registers it only in `local`; `tests/Feature/DebugRouteTest.php` |
| DEF-07 | Security | macOS, PHP 8.4 | `GET /generate-timetable` without auth/CSRF | State-changing request should be protected | Any client can regenerate and rewrite the timetable | **High** | **Open (accepted)** | Documented in the completion report; route kept for the course demo |
| DEF-08 | Risk R3 | macOS, PHP 8.4 | Solve an instance where forward checking wipes out a domain | Fail fast on domain wipeout | Search continues and backtracks unnecessarily | **Medium** | **Open** | Documented as a known limitation / future work |
| DEF-09 | Risk R3 | macOS, PHP 8.4 | Call `calculateDegree()` for different variables | Degrees differ so the tie-break matters | Every variable gets `count(unassigned) - 1` | **Low** | **Open** | Heuristic is effectively a no-op; documented |
| DEF-10 | REQ-08 | Seeded dataset | Generate for `ACM215`, `MTH111`, `MTH212` tutorials | A qualified AP instructor is assigned | Falls back to `instructor_id = null` when no AP qualifies | **Medium** | **Open (data gap)** | Integration test documents the fallback in `DomainBuilderTest` |
| DEF-11 | REQ-04 / BVA-CAP-2 | macOS, PHP 8.4 | `RoomFilter::isEligible('Tutorial', 'Classroom', 0)` | `false` (invalid capacity partition) | `true` before the fix | **Low** | **Fixed → Verified** | `tests/Unit/RoomFilterTest.php`; commit `1c00899` |
| DEF-12 | UI | Browser | Open `/timetable` | Four real time-slot rows; valid Tailwind class | A phantom `16:00-17:30` row and `shdow-md` typo | **Low** | **Fixed → Verified** | Commit `3fda60e` |
| DEF-13 | Risk R11 | Seeded dataset | Inspect Lab assignments | Lab rooms matched by specialty | Any room whose type contains `Lab` is accepted (matches REQ-05 as written) | **Low** | **Open (enhancement)** | Requirement ambiguity, see requirements review |
| DEF-14 | Risk R9 | Seeded dataset | Check `qualified_courses` foreign keys | No orphan rows | The original SQLite snapshot had 4 orphan rows; the seeded dataset has none | **Low** | **Closed (not reproducible)** | `tests/Integration/AcademicDatasetIntegrityTest.php` |
| DEF-15 | Performance | Locust 1/10/30 users | Load test `generate-timetable` | p95 ≤ 5 s | p95 ≈ 9 s at 1 user, 25 s at 10, 44 s at 30 | **High** | **Open (performance)** | `docs/04-performance/interpretation.md` |
| DEF-16 | Data model | macOS, PHP 8.4, SQLite | Inspect the `timetable` table | Auto-incrementing primary key | `id TEXT NULL` with no primary key | **Medium** | **Open** | Documented limitation; rows are addressed by `(course_id, session_type)` |
| DEF-17 | Repository hygiene | — | `ls` repository root | No duplicate artifacts | `database copy.sqlite`, `database copy 2.sqlite`, `eslint.config copy.js` | **Low** | **Open** | Intentionally retained: the SQLite snapshots are the source of the seeded dataset |

## Summary

| Severity | Total | Fixed/Verified | Open |
| --- | :-: | :-: | :-: |
| Critical | 1 | 1 | 0 |
| High | 4 | 2 | 2 |
| Medium | 6 | 3 | 3 |
| Low | 6 | 2 | 4 |
| **Total** | **17** | **8** | **9** |

No Critical defect remains open. The open High items are the unprotected mutating GET (DEF-07) and solver performance (DEF-15); both are documented rather than hidden.
