# RCA-01 — DEF-01: `GET /getAssignment` returns an empty timetable

## Symptom
After `GET /generate-timetable` reported success, `GET /getAssignment` returned `{}`.

## Reproduction
1. `GET /generate-timetable` → `success: true`, 17 assignments.
2. `GET /getAssignment` → empty JSON object.

## Investigation
- The persisted `timetable` table did contain rows, so the write path worked.
- The controller method returned `$this->assignment`, an instance property that is only
  populated inside `generateTimetable()`.
- Each HTTP request gets a fresh controller instance, so the property was always empty on the
  retrieval request. Adding a log in the method confirmed `count($this->assignment) === 0`
  while `Timetable::count() > 0`.

## Root cause
In-memory solver state was treated as persistent state. HTTP is stateless, so retrieval must read
from the database (the single source of truth), not from a per-request property.

## Fix
`getAssignment()` now queries `Timetable` (optional `level` filter, validated to `1..4` with a
`422` otherwise) and reconstructs the nested `course → session_type → {slot, room, instructor}`
payload. A `session_type` column was added so rows can be reconstructed. Commit `1c00899`.

## Why it was missed
No test exercised the retrieval endpoint; the UI read `localStorage` first, which masked the bug
whenever a previous result was cached.

## Prevention
- `tests/Feature/TimetableApiTest.php`: "returns the persisted timetable from getAssignment".
- Level-filter boundary tests (`0`, `5`, `abc`, `-1`, `1.5` → `422`).
