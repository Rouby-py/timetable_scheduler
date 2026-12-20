# Requirements — `timetable_scheduler`

> Numbered requirements serving as the baseline for static review, black-box/white-box test design, defect tracking, and the traceability matrix.

| ID | Priority | Requirement | Source / Notes |
| --- | :---: | --- | --- |
| REQ-01 | High | The system generates a schedule for each `(course, session_type)` session as a `(time_slot, room, instructor)` triple. | Core scheduling feature |
| REQ-02 | High | There are 20 weekly slots: Sunday–Thursday, 4 blocks per day (`09:00-10:30`, `10:45-12:15`, `12:30-14:00`, `14:15-15:45`). | Domain specification |
| REQ-03 | High | A `Lecture` is placed in a `Classroom` with `room_capacity > 25` or `NULL`, taught by an instructor whose `instructor_id` starts with `PROF`. | Room/instructor rule |
| REQ-04 | High | A `Tutorial` is placed in a `Classroom` with `room_capacity <= 25` (non-`NULL`), taught by an instructor whose `instructor_id` starts with `AP`. | Room/instructor rule |
| REQ-05 | High | A `Lab` is placed in a room whose `room_type` contains `Lab`, taught by an instructor whose `instructor_id` starts with `AP`. | Room/instructor rule |
| REQ-06 | Critical | An instructor must not be assigned to two sessions in the same time slot. | Hard constraint |
| REQ-07 | Critical | A room must not host two sessions in the same time slot. | Hard constraint |
| REQ-08 | High | The assigned instructor must be qualified for the course (`qualified_courses`). | Data constraint |
| REQ-09 | High | The generated timetable is saved to the `timetable` table inside a database transaction; previous scheduled rows (`course_id` not `NULL`) are deleted atomically. | Persistence & atomicity |
| REQ-10 | High | `GET /generate-timetable` returns JSON containing `success`, `message`, `execution_time`, `statistics` (`backtracks`, `consistency_checks`, `forward_checks`), and `assignments` (plus `data` when `success` is `true`). | API contract |
| REQ-11 | High | `GET /getAssignment` returns the saved timetable from the database and accepts an optional `level` query filter in the integer range `1` to `4` (rejecting out-of-range/invalid values with HTTP `422`). | API retrieval + filter |
| REQ-12 | Medium | The UI (`useTimetable`) tracks `idle`, `computing`, `completed`, and `error` states and caches the last valid result in `localStorage`. | Frontend workflow |
| REQ-13 | Critical | *(New feature — TDD/ATDD/BDD)* Two sessions belonging to the same student level must not be placed in the same time slot. | Hard constraint added via Activity E |
