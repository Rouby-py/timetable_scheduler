# Black-Box Test Design — Decision Table (`isConsistentPair`)

> Derived from `REQ-06`, `REQ-07`, and planned `REQ-13`.

## Base Decision Table (`REQ-06`, `REQ-07` — pre-`REQ-13`)

**Decision question**: *Should the solver accept two assignments `(v1, v2)` simultaneously?*

| Rule | C1: Same time slot? | C2: Same non-null instructor? | C3: Same room? | Expected Action | Rationale |
| :-: | :-: | :-: | :-: | --- | --- |
| R1 | `N` | `–` | `–` | Accept (`true`) | Different slots cannot conflict on instructor or room |
| R2 | `Y` | `N` | `N` | Accept (`true`) | Parallel classes with distinct rooms and instructors |
| R3 | `Y` | `Y` | `N` | Reject (`false`) | Violates `REQ-06` (instructor double-booking) |
| R4 | `Y` | `N` | `Y` | Reject (`false`) | Violates `REQ-07` (room double-booking) |
| R5 | `Y` | `Y` | `Y` | Reject (`false`) | Violates both `REQ-06` and `REQ-07` |
| R6 | `Y` | Both `null` | `N` | Accept (`true`) | Two unassigned-instructor sessions do not conflict on instructor |
| R7 | `Y` | One `null`, one non-null | `N` | Accept (`true`) | Unassigned instructor cannot match a concrete instructor |

## Extended Decision Table (with `REQ-13` — `C4: Same student level?`)

| Rule | C1: Same slot? | C2: Same non-null instructor? | C3: Same room? | C4: Same level (non-null)? | Expected Action |
| :-: | :-: | :-: | :-: | :-: | --- |
| R1' | `N` | `–` | `–` | `–` | Accept (`true`) |
| R2' | `Y` | `N` | `N` | `N` | Accept (`true`) — different levels may share a slot (`AT-03`) |
| R3' | `Y` | `Y` | `N` | `N` | Reject (`false`) — `REQ-06` |
| R4' | `Y` | `N` | `Y` | `N` | Reject (`false`) — `REQ-07` |
| R5' | `Y` | `Y` | `Y` | `Y` | Reject (`false`) — `REQ-06`, `REQ-07`, `REQ-13` |
| R6' | `Y` | Both `null` | `N` | `N` | Accept (`true`) |
| R8' | `Y` | `N` | `N` | `Y` | Reject (`false`) — `REQ-13` (`AT-01`) |
| R9' | `Y` | `N` | `N` | Missing/`null` | Accept (`true`) — backward compatible when level is omitted |

> Every rule maps to an executable parameterized Pest dataset case in `tests/Unit/ConstraintCheckerTest.php`.
