# ATDD Acceptance Cases — `REQ-13` (Prevent Same-Level Student Clashes)

> Written **before** implementing `REQ-13`. Each acceptance case maps directly to an executable Pest test in `tests/Acceptance/LevelClashAcceptanceTest.php` and a Gherkin scenario in `features/level_clash.feature`.

| ID | Requirement | Acceptance Case (Business Language) | Expected Outcome | Executable Test |
| --- | --- | --- | --- | --- |
| AT-01 | REQ-13 | When a timetable is generated for a valid multi-level course set, no two sessions belonging to the same student level share a time slot. | `success === true`, and grouping scheduled rows by `(level, day, start_time)` produces zero groups with count `> 1`. | `tests/Acceptance/LevelClashAcceptanceTest.php` & `features/level_clash.feature` |
| AT-02 | REQ-13, REQ-10 | If no conflict-free solution exists (e.g., more sessions in Level 1 than available time slots), the system returns `success === false` with a clear message and does not persist a partial schedule. | HTTP `200`, `success === false`, non-empty `message`, and `timetable` remains unmodified / empty of partial rows. | `tests/Acceptance/LevelClashAcceptanceTest.php` & `features/level_clash.feature` |
| AT-03 | REQ-13 | Sessions belonging to different student levels may share the same time slot as long as room and instructor do not conflict (the level constraint is not over-restrictive). | Both Level 1 and Level 2 assignments in the same slot with distinct rooms and instructors are accepted. | `tests/Acceptance/LevelClashAcceptanceTest.php` & `features/level_clash.feature` |
