# Individual Reflection — Member 1

> Replace the name/student ID. Adjust the contribution list to match your own work.

**Name / ID:** `[Member 1]`

## Contribution
- Test environment: academic migrations, factories, `AcademicSeeder`, `phpunit.xml` test DB.
- Solver refactor into `app/Services/Timetable/` (DomainBuilder, ConstraintChecker, solver,
  persister) with the characterization test `tests/Feature/TimetableCharacterizationTest.php`.
- Component/integration/system suites (`tests/Unit`, `tests/Integration`,
  `tests/Feature/TimetableApiTest.php`).
- REQ-13 TDD cycles: commits `dec2ffd` → `b19f6a4` → `cd1f595`, `392bac9` → `188c3a9` →
  `786ce65`, `28c0ae3` → `575d6fa` → `4b369a6`.
- Defect fixes DEF-01, DEF-02, DEF-05, DEF-06, DEF-11 and the CI workflow.

## Challenges
The hardest part was keeping the refactor behavior-preserving while the controller mixed
generation, persistence and retrieval. The characterization test locked the output shape, so
the retrieval fix (DEF-01) could be made without breaking generation. Debugging the level
constraint also showed that persisting metadata after solving cannot affect the solution: the
level had to enter the CSP domain itself.

## Lessons
Characterization tests are the cheapest safety net for legacy code. Also, a green suite proves
only what the tests assert: the same-level clash survived a fully passing suite until an
acceptance test was derived from the requirements.

## Links
- Commits: `git log --oneline vv-implementation`
- Docs: `docs/02-test-design/test-cases.md`, `docs/05-defects/root-cause/`
