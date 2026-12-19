# RCA-02 — DEF-02: same-level student clashes are not prevented

## Symptom
Two sessions of the same student level were placed in the same time slot.

## Reproduction
1. `GET /generate-timetable`.
2. Group the saved rows by `level|day|start_time`.
3. Groups with more than one session appear (AT-01 failed).

## Investigation
- The solver's consistency check only compared instructor and room.
- The course level existed only in a hardcoded map in the controller and was written to the
  database after solving; it was not part of the CSP variables.
- The decision table for `isConsistentPair` had conditions C1–C3 (slot, instructor, room) but no
  C4 for level.

## Root cause
The level constraint was never modelled in the search: no level on domain values, no branch in
the consistency checker. Persisting the level after the fact cannot influence the solution.

## Fix (TDD, three cycles)
1. `dec2ffd` red → `b19f6a4` green: `ConstraintChecker` rejects same-slot values with equal
   non-null levels → `cd1f595` refactor (`sharesStudentLevel()`).
2. `392bac9` red → `188c3a9` green: `DomainBuilder` attaches the course level to every domain
   value → `786ce65` refactor (`buildValues()`).
3. `28c0ae3` red → `575d6fa` green: the controller passes the level map, and the persister stores
   the value's level → `4b369a6` refactor (`resolveLevel()`).

## Why it was missed
The original requirements did not include a level constraint and no test asserted it. The solver
was only validated against the two constraints it already knew about.

## Prevention
- AT-01/AT-02/AT-03 acceptance cases written before implementation
  (`docs/03-evidence/atdd-cases.md`).
- Extended decision table (`docs/02-test-design/decision-table.md`).
- Regression: `tests/Unit/ConstraintCheckerTest.php` (level rules with null-level cases),
  `tests/Integration/DomainBuilderTest.php`, `tests/Acceptance/LevelClashAcceptanceTest.php`.
