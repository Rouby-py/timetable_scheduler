# Traceability Matrix

> Requirement → test cases → level → technique → result → defects.
> Test IDs refer to `docs/02-test-design/test-cases.md`.

| Requirement | Test cases | Level | Technique | Result | Defects |
| --- | --- | --- | --- | :-: | --- |
| REQ-01 (session triples) | TC-045, TC-053, TC-063 | Component, Integration, System | Path, Black-box | Pass | — |
| REQ-02 (20 weekly slots) | TC-063 (slot-set assertions) | System | Black-box | Pass | DEF-12 (phantom UI row) |
| REQ-03 (Lecture rules) | TC-001..006, TC-014..018, TC-025, TC-050, TC-052 | Component, Integration | EP/BVA | Pass | — |
| REQ-04 (Tutorial rules) | TC-007..013, TC-014..018, TC-026, TC-050, TC-051 | Component, Integration | EP/BVA | Pass | DEF-11 |
| REQ-05 (Lab rules) | TC-019..024, TC-027, TC-028, TC-050 | Component, Integration | EP | Pass | DEF-13 |
| REQ-06 (instructor clash) | TC-029..039, TC-045, TC-063 | Component, System | Decision table | Pass | — |
| REQ-07 (room clash) | TC-029..039, TC-045, TC-063 | Component, System | Decision table | Pass | — |
| REQ-08 (qualified instructor) | TC-051 | Integration | EP | Pass | DEF-10 |
| REQ-09 (atomic persistence) | TC-055..059, TC-064 | Integration, System | Fault injection | Pass | DEF-05, DEF-16 |
| REQ-10 (generate contract) | TC-046, TC-063, TC-073, AT-02 | Component, System, Acceptance | Characterization | Pass | DEF-15 (performance) |
| REQ-11 (retrieval + level filter) | TC-065..072 | System | BVA / Black-box | Pass | DEF-01 |
| REQ-12 (UI states + cache) | ST1..ST9, UI-1..3 | Component (frontend) | State transition | Pass | DEF-03, DEF-04 |
| REQ-13 (same-level clash) | TC-040..044, TC-054, AT-01..03 | Component, Integration, Acceptance | ATDD / TDD | Pass | DEF-02 |

## Gaps and notes

- REQ-02 is covered indirectly through the persisted slot values (TC-063); there is no dedicated
  unit test for the slot constant because it is private to the controller.
- REQ-05 (Lab) accepts any `*Lab*` room, so room-specialty matching is an enhancement rather
  than a requirement violation (DEF-13).
- Security requirements are not numbered; DEF-06 and DEF-07 are tracked in the defect register.
- Every requirement has at least one automated test. No requirement row is untested.
