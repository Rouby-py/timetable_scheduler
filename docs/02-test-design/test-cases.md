# Test Cases

> Format: `ID | Requirement | Technique | Inputs (+ justification) | Expected | Status`.
> Parameterized dataset rows are grouped; each dataset row counts as its own test.

## Component tests (`tests/Unit`)

| ID | Req | Technique | Inputs | Expected | Status |
| --- | --- | --- | --- | --- | :-: |
| TC-001..006 | REQ-03 | EP/BVA | Lecture classroom capacity `24, 25, 26, null, 0, -1` | only `26` and `null` eligible | Pass |
| TC-007..013 | REQ-04 | EP/BVA | Tutorial classroom capacity `1, 24, 25, 26, null, 0, -1` | only `1..25` eligible | Pass |
| TC-014..018 | REQ-03/04 | EP | Room types `Classroom, ComputerLab, PhysicsLab, Hall, Theater` | only `Classroom` for Lecture/Tutorial | Pass |
| TC-019..024 | REQ-05 | EP | Lab room types (`ComputerLab`, `PhysicsLab`, `BiologyLab`, `DrawingLab`, `Classroom`, `Theater`) | `*Lab*` accepted | Pass |
| TC-025..027 | REQ-03..05 | EP | Instructor prefix per type | Lecture `PROF`, Tutorial/Lab `AP` | Pass |
| TC-028 | REQ-05 | EP | Unknown type `Seminar` | Legacy Lab behavior (documented) | Pass |
| TC-029..035 | REQ-06/07 | Decision table R1–R7 | slot/instructor/room combinations | R3–R5 reject, R1/R2/R6/R7 accept | Pass |
| TC-036..038 | REQ-06/07 | Decision table symmetry | accept / instructor / room conflict | same result in both argument orders | Pass |
| TC-039 | REQ-06/07 | Decision table | candidate vs multi-value assignment | rejects any conflict | Pass |
| TC-040 | REQ-13 | Decision table R8' | same slot, same level, different room/instructor | reject | Pass |
| TC-041 | REQ-13 | Decision table R2' | same slot, different levels | accept | Pass |
| TC-042..044 | REQ-13 | Decision table R9' | one or both levels unknown | accept | Pass |
| TC-045 | REQ-01/06/07 | Path | small 2-variable instance | conflict-free assignment returned | Pass |
| TC-046 | REQ-10 | Path | unsatisfiable 2-variable instance | `null` returned | Pass |
| TC-047 | Risk R3 | White-box (MRV) | domains of size 5/2/4 | selects the size-2 variable | Pass |
| TC-048 | Risk R3 | White-box (LCV) | one conflicting, one free value | free value first | Pass |
| TC-049 | Risk R3 | White-box (forward check) | one conflicting value in a future domain | pruned then restored | Pass |

## Integration tests (`tests/Integration`)

| ID | Req | Technique | Inputs | Expected | Status |
| --- | --- | --- | --- | --- | :-: |
| TC-050 | REQ-03..05 | Integration | course with Lecture/Tutorial/Lab, PROF + AP, 3 room kinds | type-specific room + instructor | Pass |
| TC-051 | REQ-08 | Integration (EP) | Tutorial with only a PROF qualified | `instructor_id = null` fallback | Pass |
| TC-052 | REQ-03 | Integration | Lecture with only a small classroom | empty domain | Pass |
| TC-053 | REQ-01 | Integration | `course_type = "Lecture,Lab"` | one variable per type | Pass |
| TC-054 | REQ-13 | Integration | `build(..., ['CSC111' => 1])` | every value carries level 1 | Pass |
| TC-055 | REQ-09 | Integration | persist over an existing row | old rows replaced, level/type stored | Pass |
| TC-056 | REQ-09 | Integration | persist with `course_id = null` placeholders | placeholders preserved | Pass |
| TC-057 | REQ-09 / R6 | Integration (fault injection) | assignment with a non-existent room | exception + full rollback | Pass |
| TC-058 | REQ-09 | Integration | `Timetable->course/instructor/room` | `BelongsTo` instances | Pass |
| TC-059 | REQ-09 | Integration | `Course/Instructor/Room->timetable` | `HasMany`, 2 rows each | Pass |
| TC-060 | R9 | Data integrity | seeded `qualified_courses` | 0 orphans | Pass |
| TC-061 | R9 | Data integrity | seeded `timetable` FKs | 0 dangling references | Pass |
| TC-062 | Data | Integration | seed the snapshot | 165 courses, 55 instructors, 132 rooms | Pass |

## System tests (`tests/Feature`)

| ID | Req | Technique | Inputs | Expected | Status |
| --- | --- | --- | --- | --- | :-: |
| TC-063 | REQ-06/07/10 | Black-box HTTP | `GET /generate-timetable` | success, 17 assignments, no instructor/room clashes in DB | Pass |
| TC-064 | REQ-09 | Black-box HTTP | generate twice | same persisted row count | Pass |
| TC-065 | REQ-11 | Black-box HTTP | generate then `GET /getAssignment` | 17 courses, nested payload | Pass |
| TC-066 | REQ-11 | BVA | `?level=1..4` | only matching rows, count matches DB | Pass |
| TC-067..071 | REQ-11 | BVA | `?level=0,5,abc,-1,1.5` | `422` | Pass |
| TC-072 | REQ-11 | Black-box HTTP | empty DB, `GET /getAssignment` | `success: true`, empty data | Pass |
| TC-073 | REQ-10 | Characterization | `GET /generate-timetable` | response shape, 17 courses, 30 sessions | Pass |
| TC-074 | Security | Black-box HTTP | `GET /test` in testing env | `404` | Pass |

## Acceptance tests (`tests/Acceptance`)

| ID | Req | Technique | Inputs | Expected | Status |
| --- | --- | --- | --- | --- | :-: |
| AT-01 | REQ-13 | ATDD | generated timetable | no `(level, slot)` group with >1 session | Pass |
| AT-02 | REQ-10/13 | ATDD | no rooms → no solution | `success: false`, message, no partial rows | Pass |
| AT-03 | REQ-13 | ATDD | level 1 vs level 2 in one slot | accepted | Pass |

## Frontend tests (Vitest, `resources/js`)

| ID | Req | Technique | Inputs | Expected | Status |
| --- | --- | --- | --- | --- | :-: |
| ST1/ST2 | REQ-12 | State transition | successful generate | `computing → completed`, cached | Pass |
| ST3 | REQ-12 | State transition | HTTP 500 | `error`, no cache | Pass |
| ST4 | REQ-12 | State transition | fail then retry | `error → computing → completed` | Pass |
| ST6 | REQ-12 | State transition | regenerate from completed | data replaced | Pass |
| ST7 | REQ-12 | State transition | warm cache with old timestamp | timestamp preserved | Pass |
| ST8 | REQ-12 | State transition | corrupt JSON cache | falls back to fetch | Pass |
| ST9 | REQ-12 | State transition | empty response | nothing cached | Pass |
| UI-1..3 | REQ-12 | Component | `TimetableCell` empty / full / null-instructor | renders expected details | Pass |

**Counts:** 49 component, 13 integration, 12 system, 3 acceptance, 10 frontend.
The full PHP run also executes 41 out-of-scope starter-kit tests (118 total).
