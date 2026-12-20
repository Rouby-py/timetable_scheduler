# System Architecture — `timetable_scheduler`

## System Summary

`timetable_scheduler` is a Laravel 12 + Inertia.js 2 + React 19 + TypeScript web application backed by SQLite. It models academic course scheduling as a Constraint Satisfaction Problem (CSP) and assigns `(course_id, session_type)` variables to `(slot, room_id, instructor_id)` triples across 20 weekly slots (Sunday–Thursday, 09:00–15:45).

## Three Interacting Modules

1. **Data Layer** (`app/Models/*` + SQLite): `courses`, `instructors`, `rooms`, `qualified_courses`, and `timetable`.
2. **CSP Solver Layer** (`TimetableController` → extracted into `app/Services/Timetable/*`):
   - `RoomFilter` — eligibility rules for room type and capacity boundary (`25`).
   - `DomainBuilder` — builds variable domains from courses, qualified instructors, rooms, and slots.
   - `ConstraintChecker` — enforces hard constraints (instructor clash, room clash, and level clash in REQ-13).
   - `TimetableSolver` — backtracking search with MRV, Degree tie-breaker, LCV ordering, and forward checking.
   - `TimetablePersister` — transactional persistence and retrieval from the `timetable` table.
3. **UI / API Layer** (Inertia React pages + `useTimetable` hook + `routes/web.php`): displays the weekly grid, triggers generation, retrieves saved schedules (with optional `?level=1..4` filter), manages `idle → computing → completed / error` transitions, and caches results in `localStorage`.

## Component Diagram

```mermaid
flowchart LR
    Browser["Browser (React 19 + Inertia 2)"]
    Hook["useTimetable Hook (Axios + localStorage)"]
    Routes["routes/web.php"]
    Controller["TimetableController"]
    Builder["DomainBuilder + RoomFilter"]
    Solver["TimetableSolver"]
    Checker["ConstraintChecker"]
    Persister["TimetablePersister"]
    Models["Eloquent Models"]
    DB[("SQLite")]

    Browser --> Hook
    Hook -- "GET /generate-timetable" --> Routes
    Hook -- "GET /getAssignment?level=..." --> Routes
    Routes --> Controller
    Controller --> Builder
    Controller --> Solver
    Solver --> Checker
    Controller --> Persister
    Builder --> Models
    Persister --> Models
    Models --> DB
```

## Database Entity-Relationship Diagram

```mermaid
erDiagram
    courses {
        varchar course_id PK
        varchar course_name
        integer credits
        varchar course_type
    }
    instructors {
        varchar instructor_id PK
        varchar instructor_name
        varchar preferred_slots
    }
    rooms {
        varchar room_id PK
        varchar room_type
        integer room_capacity
    }
    qualified_courses {
        varchar instructor_id FK
        varchar course_id FK
    }
    timetable {
        integer id PK
        text day
        text start_time
        text end_time
        text level
        varchar session_type
        varchar room_id FK
        varchar course_id FK
        varchar instructor_id FK
    }

    courses ||--o{ qualified_courses : "has"
    instructors ||--o{ qualified_courses : "qualified for"
    courses ||--o{ timetable : "scheduled in"
    instructors ||--o{ timetable : "teaches"
    rooms ||--o{ timetable : "hosts"
```

> Note: The original `schema.sql` snapshot had `timetable.id` as plain `TEXT` without a primary key and lacked `session_type`. Those defects are logged in Activity F and fixed via migration during defect resolution.
