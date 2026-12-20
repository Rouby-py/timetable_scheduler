# Black-Box Test Design — Equivalence Partitioning & Boundary Value Analysis

> Derived strictly from `docs/01-planning/requirements.md` (`REQ-02`, `REQ-03`, `REQ-04`, `REQ-05`, `REQ-11`) **before** inspecting or refactoring solver implementation details.

## 1. Equivalence Partitioning (EP)

### Input 1: `room_capacity` (with `room_type = 'Classroom'`)

| Partition | Values | Valid for Lecture? (REQ-03) | Valid for Tutorial? (REQ-04) | Representative Test Value |
| --- | --- | :-: | :-: | --- |
| P1 | `NULL` | Yes | No | `null` |
| P2 | `1 .. 25` | No | Yes | `20` |
| P3 | `> 25` | Yes | No | `40` |
| P4 | `<= 0` (invalid / corrupt data) | No | No | `0`, `-5` |

### Input 2: `session_type`

| Partition | Values | Expected Behavior (REQ-03..05) | Representative Value |
| --- | --- | --- | --- |
| E1 | `Lecture` | Eligible rooms: `Classroom` with cap `> 25` or `NULL`; instructors: `PROF*` | `'Lecture'` |
| E2 | `Tutorial` | Eligible rooms: `Classroom` with cap `1..25` (non-`NULL`); instructors: `AP*` | `'Tutorial'` |
| E3 | `Lab` | Eligible rooms: `room_type` containing `'Lab'`; instructors: `AP*` | `'Lab'` |
| E4 | Unknown / unsupported type | Not a valid session type; returns empty/ineligible (or rejected explicitly) | `'Seminar'` |

### Input 3: `instructor_id` Prefix

| Partition | Values | Lecture? | Tutorial? | Lab? |
| --- | --- | :-: | :-: | :-: |
| I1 | Starts with `PROF` | Yes | No | No |
| I2 | Starts with `AP` | No | Yes | Yes |
| I3 | Other prefix (e.g., `TA01`, `ADJ1`) | No | No | No |
| I4 | `null` (no qualified instructor) | Fallback documented in RR-04 | Fallback documented in RR-04 | Fallback documented in RR-04 |

---

## 2. Boundary Value Analysis (BVA)

### BVA-1: `room_capacity` around boundary `25` (`room_type = 'Classroom'`)

| Test ID | Value | Rationale | Expected (`Lecture`) | Expected (`Tutorial`) |
| --- | --- | --- | :-: | :-: |
| BVA-CAP-1 | `-1` | Below valid domain | `false` | `false` |
| BVA-CAP-2 | `0` | Lower invalid boundary | `false` | `false` |
| BVA-CAP-3 | `1` | Minimum valid positive capacity | `false` | `true` |
| BVA-CAP-4 | `24` | Just below threshold `25` | `false` | `true` |
| BVA-CAP-5 | **`25`** | Exact boundary (`>` vs `<=`) | `false` | `true` |
| BVA-CAP-6 | **`26`** | Just above threshold `25` | `true` | `false` |
| BVA-CAP-7 | `null` | Special null partition | `true` | `false` |

> **Note**: Checking `capacity = 0` and `-1` tests invalid partition `P4`. If the implementation lacks a `capacity > 0` check for Tutorials, that difference will be caught by white-box/black-box execution and logged as a defect.

### BVA-2: `level` query parameter on `GET /getAssignment?level=` (`1`–`4`)

| Test ID | Value | Rationale | Expected HTTP Status |
| --- | --- | --- | :-: |
| BVA-LVL-1 | *(omitted)* | No filter — return all saved levels | `200` |
| BVA-LVL-2 | `0` | Just below lower bound `1` | `422` |
| BVA-LVL-3 | **`1`** | Lower valid boundary | `200` |
| BVA-LVL-4 | `2` | Interior valid value | `200` |
| BVA-LVL-5 | **`4`** | Upper valid boundary | `200` |
| BVA-LVL-6 | `5` | Just above upper bound `4` | `422` |
| BVA-LVL-7 | `'abc'` | Non-integer invalid value | `422` |

### BVA-3 (supplementary): Weekly time-slot index (`0`–`19`, REQ-02)

| Value | Rationale | Expected |
| --- | --- | --- |
| `-1` | Below first slot | Out of bounds |
| `0` | First slot (`Sunday-09:00-10:30`) | Valid |
| `19` | Last slot (`Thursday-14:15-15:45`) | Valid |
| `20` | Above last slot | Out of bounds |
