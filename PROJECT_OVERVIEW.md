# Timetable Scheduler — Project Overview

A full-stack **Laravel 12 + Inertia.js + React 19 + TypeScript** web application that generates conflict-free university course timetables using a **Constraint Satisfaction Problem (CSP)** backtracking solver backed by **SQLite**.

> Repository: `https://github.com/Rouby-py/timetable_scheduler` (analyzed at commit `a66d333` on `main`).

---

## 1. What This Project Is

`timetable_scheduler` automates the scheduling of academic course sessions (`Lecture`, `Tutorial`, and `Lab`) across rooms, instructors, and weekly time slots. It combines:

- A **web UI** displaying a weekly day-by-time-slot timetable grid, session-type color coding, and solver performance metrics (execution time, assignments, backtracks, consistency checks).
- A **backend CSP solver** that assigns each course session to a `(time_slot, room, instructor)` triple while avoiding room and instructor double-bookings.
- A **SQLite academic dataset** containing courses, instructors, rooms, instructor-to-course qualifications, and a timetable table.

### Scope of the Included Dataset vs. Active Solver

Two identical SQLite database snapshots are committed at the repository root (`database copy.sqlite` and `database copy 2.sqlite`):

| Table | Row Count | Notes |
| --- | ---: | --- |
| `courses` | 165 | 353 total `(course, session_type)` pairs across `Lecture`, `Tutorial`, and `Lab` |
| `instructors` | 55 | 35 professors (`PROF*`) and 20 teaching assistants/associates (`AP*`) |
| `rooms` | 132 | `Classroom` (102), `ComputerLab` (11), `Theater` (8), `DrawingStudio` (4), `Hall` (4), `BiologyLab` (1), `DrawingLab` (1), `PhysicsLab` (1) |
| `qualified_courses` | 201 | Many-to-many join mapping qualified instructors to courses |
| `timetable` | 110 | Pre-populated unassigned placeholder slots (50 level 1, 20 each for levels 2–4) |
| `users` | 0 | Auth tables exist from the starter kit; no users are seeded in the snapshot |

Currently, `TimetableController` schedules a **hardcoded subset of 17 courses** (9 Level 1 courses and 8 Level 2 courses, totaling **30 session variables**) across **20 weekly slots** (Sunday–Thursday, 4 blocks per day from `09:00` to `15:45`).

---

## 2. How It Was Built

### Foundation: Laravel React Starter Kit

The repository was scaffolded from `laravel/react-starter-kit`, which provides the complete boilerplate out of the box:

- **Server-side framework**: Laravel 12 with Fortify authentication (registration, login, password reset, email verification, and two-factor authentication with confirmation).
- **SPA bridge**: Inertia.js v2 (including SSR entry point `resources/js/ssr.tsx`).
- **UI library**: shadcn/ui (`new-york` style, configured in `components.json`) built on Radix UI primitives and Tailwind CSS v4.
- **Account & settings flows**: Profile, password, two-factor auth, and light/dark/system appearance pages (`resources/js/pages/auth/*` and `resources/js/pages/settings/*`), plus a placeholder `dashboard.tsx` and sidebar layout (`app-sidebar.tsx`).

The custom timetable scheduling logic was then layered onto this scaffold via:

- Two controllers (`TimetableController.php`, `TestController.php`)
- Four Eloquent models (`Course`, `Instructor`, `Room`, `Timetable`)
- Two schema-cleanup migrations (`2025_10_22_053813_course.php`, `2025_10_22_071217_db_cleaning.php`)
- Two Inertia pages (`timetable.tsx`, `timetable-test.tsx`), one hook (`use-timetable.ts`), and two components (`timetable-cell.tsx`, `waiting-page.tsx`)
- Custom routes appended to `routes/web.php`

### High-Level Architecture

```mermaid
flowchart LR
    Browser["Browser (React 19 + Inertia 2)"]
    Hook["useTimetable Hook (Axios + localStorage)"]
    Routes["routes/web.php"]
    InertiaPage["Inertia Pages (/timetable, /timetable-test)"]
    Controller["TimetableController (CSP Solver)"]
    Models["Eloquent Models (Course, Room, Instructor, Timetable)"]
    DB[("SQLite Database")]

    Browser --> InertiaPage
    InertiaPage --> Hook
    Hook -- "GET /generate-timetable" --> Routes
    Hook -- "GET /getAssignment" --> Routes
    Routes --> Controller
    Controller --> Models
    Models --> DB
    Controller -- "JSON (stats + assignments)" --> Hook
```

### Database Schema & Origin

The custom migrations reveal how the database was originally constructed:

1. Data tables were **imported externally into SQLite** (e.g., from CSV files), landing with generic column names (`field1`, `field2`, ..., `field8`).
2. `database/migrations/2025_10_22_053813_course.php` used `doctrine/dbal` to rename `field*` columns to meaningful names and attach cascading foreign keys.
3. `database/migrations/2025_10_22_071217_db_cleaning.php` assigned primary keys (`course_id`, `instructor_id`, `room_id`), adjusted column types/nullability, and recreated foreign keys.
4. `schema.sql` at the repo root holds a dump of the resulting SQLite schema.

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
        text id
        text day
        text start_time
        text end_time
        text level
        varchar room_id FK
        varchar course_id FK
        varchar instructor_id FK
    }

    courses ||--o{ qualified_courses : "has"
    instructors ||--o{ qualified_courses : "teaches"
    courses ||--o{ timetable : "scheduled in"
    instructors ||--o{ timetable : "assigned to"
    rooms ||--o{ timetable : "hosts"
```

### CSP Solver Pipeline (`app/Http/Controllers/TimetableController.php`)

When `GET /generate-timetable` is called, `TimetableController::generateTimetable()` runs a recursive backtracking CSP solver:

1. **Domain Construction (`buildDomain`)**
   - Loads the 17 hardcoded courses with eager-loaded `qualifiedInstructors` and all rooms.
   - Splits `course_type` on `,` (e.g., `Lecture,Tutorial,Lab`) to create one CSP variable per `(course_id, type)`.
   - Filters eligible rooms and instructors per session type:
     - **Lecture**: `room_type === 'Classroom'` with `room_capacity > 25` or `NULL`; instructors starting with `PROF`.
     - **Tutorial**: `room_type === 'Classroom'` with `room_capacity <= 25` (non-null); instructors starting with `AP`.
     - **Lab**: `room_type` containing `'Lab'`; instructors starting with `AP`.
   - Builds the Cartesian product of `(20 time slots × matching rooms × matching instructors)`. If no matching instructor exists, it emits a single entry with `instructor_id => null`.

2. **Variable Ordering (`selectUnassignedVariable`)**
   - Uses the **Minimum Remaining Values (MRV)** heuristic to pick the unassigned variable with the smallest remaining domain.
   - Attempts to break ties with a **Degree heuristic** (`calculateDegree()`).

3. **Value Ordering (`orderDomainValues`)**
   - Uses the **Least Constraining Value (LCV)** heuristic, counting how many domain entries in other unassigned variables would conflict with each candidate value and trying the least-constraining values first.

4. **Consistency Check (`isConsistent` / `isConsistentPair`)**
   - Enforces two hard constraints for assignments sharing the same time slot:
     - No instructor teaches two sessions simultaneously (when both have a non-null `instructor_id`).
     - No room hosts two sessions simultaneously.

5. **Forward Checking & Backtracking (`forwardCheck` / `restoreDomains`)**
   - After placing a tentative assignment, removes conflicting values from unassigned variables' domains.
   - On backtrack, removes the assignment, increments the backtrack counter, and restores pruned domain values.
   - Tracks `backtracks`, `consistency_checks`, and `forward_checks` alongside wall-clock `execution_time`.

6. **Persistence & Response (`saveToDatabase`)**
   - Runs inside a `DB::beginTransaction()` block: deletes existing timetable entries where `course_id IS NOT NULL`, inserts the newly generated rows with `day`, `start_time`, `end_time`, `level`, `room_id`, `course_id`, and `instructor_id`, and commits.
   - Returns JSON containing `success`, `message`, `execution_time`, `statistics`, `assignments`, and `data`.

`app/Http/Controllers/TestController.php` is a scratch/debug controller (`/test`) that duplicates `buildDomain()` without the capacity filter and calls `dd($domain)` to inspect the generated domains.

### Frontend Layer

- **Root template & styling**: `resources/views/app.blade.php` boots Vite + Inertia and runs an inline script to apply system dark mode immediately. `resources/css/app.css` uses Tailwind CSS v4 (`@import 'tailwindcss'`), `@theme` design tokens using OKLCH color variables, and `Instrument Sans` from Bunny Fonts.
- **State management (`resources/js/hooks/use-timetable.ts`)**:
  - Manages `timetableData`, `loading`, `error`, `computationStatus` (`idle` / `computing` / `completed` / `error`), and `lastComputedAt`.
  - Hydrates from `localStorage` on mount (falling back to `GET /getAssignment` if absent) and persists updates back to `localStorage`.
  - Calls `GET /generate-timetable` and `GET /getAssignment` via `axios`.
- **Pages & components**:
  - `resources/js/pages/timetable.tsx`: main grid view with Refresh/Generate buttons, statistics card, legend, 5 time-slot rows (`09:00-10:30` through `16:00-17:30`), error alert, and `localStorage` timestamp display.
  - `resources/js/pages/timetable-test.tsx`: an alternate, cleaner-styled iteration of the timetable page with 4 time slots (`09:00-10:30` through `14:15-15:45`) and no Refresh button.
  - `resources/js/components/timetable-cell.tsx`: renders assigned sessions color-coded by type (blue `Lecture`, green `Lab`, purple `Tutorial`) with room and instructor icons, or a dashed `Available` box when empty.
  - `resources/js/components/waiting-page.tsx`: full-screen loading card with spinner and progress bar displayed during fetch/generation.
- **Typed routing**: `laravel/wayfinder` + `@laravel/vite-plugin-wayfinder` auto-generates TypeScript route and controller action helpers in `resources/js/routes/` and `resources/js/actions/` (used by starter-kit pages, though `use-timetable.ts` currently uses hardcoded URL strings).

### Key Directory Structure

```text
app/
  Actions/Fortify/            # Starter-kit user creation & password reset actions
  Http/Controllers/
    Settings/                 # Profile, password, and 2FA controllers
    TestController.php        # Debug endpoint dumping CSP domains (dd)
    TimetableController.php   # CSP backtracking solver & DB persistence
  Http/Middleware/            # HandleAppearance, HandleInertiaRequests
  Models/                     # Course, Instructor, Room, Timetable, User
  Providers/                  # AppServiceProvider, FortifyServiceProvider
database/
  factories/                  # UserFactory
  migrations/                 # Starter-kit tables + 2025_10_22_* rename/cleanup migrations
  seeders/                    # DatabaseSeeder (default test user only)
resources/
  css/app.css                 # Tailwind v4 + OKLCH theme tokens
  js/
    actions/ & routes/        # Wayfinder-generated TypeScript route helpers
    components/
      timetable-cell.tsx      # Session card grid cell
      waiting-page.tsx        # Loading screen during computation
      ui/                     # 25 shadcn/ui + Radix primitives
    hooks/
      use-timetable.ts        # Timetable fetch/generate/cache hook
    pages/
      auth/ & settings/       # Starter-kit auth & account management pages
      dashboard.tsx           # Starter-kit placeholder dashboard
      timetable.tsx           # Main timetable page
      timetable-test.tsx      # Alternate timetable UI
      welcome.tsx             # Starter-kit landing page
  views/app.blade.php         # Root Blade template for Inertia
routes/
  web.php                     # Public + auth routes and timetable endpoints
  settings.php                # Authenticated account settings routes
tests/                        # Default starter-kit Pest tests (auth, settings, dashboard)
database copy.sqlite          # Root SQLite snapshot (147 KB)
database copy 2.sqlite        # Identical duplicate snapshot (147 KB)
schema.sql                    # Exported SQLite CREATE TABLE statements
eslint.config.js              # ESLint 9 flat config (duplicated as eslint.config copy.js)
```

---

## 3. Technologies Used

### Backend (`composer.json`)

| Technology | Version | Role |
| --- | --- | --- |
| PHP | `^8.2` | Server runtime |
| Laravel Framework | `^12.0` | MVC framework, routing, Eloquent ORM, migrations, queues, sessions |
| Inertia Laravel | `^2.0` | Server-side adapter for SPA rendering without a separate REST API |
| Laravel Fortify | `^1.30` | Headless auth backend (login, registration, reset, email verification, 2FA) |
| Laravel Wayfinder | `^0.1.9` | Generates typed TypeScript helpers for Laravel routes/controllers |
| Doctrine DBAL | `^4.3` | Required for schema column renaming/alteration in migrations |
| Laravel Tinker | `^2.10.1` | Interactive PHP REPL |

### Frontend (`package.json`)

| Technology | Version | Role |
| --- | --- | --- |
| React & React DOM | `^19.2.0` | UI library |
| Inertia React | `^2.1.4` | Client-side router & page hydration |
| TypeScript | `^5.7.2` | Static typing (`strict: true`, path alias `@/*`) |
| Tailwind CSS (`@tailwindcss/vite`) | `^4.0.0` / `^4.1.11` | Utility-first styling with Vite integration |
| Radix UI (`@radix-ui/react-*`) | `^1.1`–`^2.1` | Accessible headless primitives powering `components/ui/` (avatar, dialog, select, tooltip, etc.) |
| Headless UI | `^2.2.0` | Additional unstyled UI primitives |
| Lucide React | `^0.475.0` | Icon library |
| `class-variance-authority`, `clsx`, `tailwind-merge` | `^0.7.1`, `^2.1.1`, `^3.0.1` | Component variant styling and class merging |
| `tw-animate-css` | `^1.4.0` | CSS animation utilities for Tailwind v4 |
| `input-otp` | `^1.4.2` | One-time passcode input (2FA verification) |
| `babel-plugin-react-compiler` | `^1.0.0` | React Compiler Babel plugin enabled in `vite.config.ts` |

> **Note on undeclared frontend imports**: `use-timetable.ts` imports `axios` directly (present only transitively at `^1.11.0` in `package-lock.json`), and `timetable.tsx` imports `date-fns` (not listed in `package.json` or `package-lock.json`).

### Build, Dev Tooling & Code Quality

| Technology | Version | Role |
| --- | --- | --- |
| Vite | `^7.0.4` | Frontend bundler and dev server |
| `laravel-vite-plugin` | `^2.0` | Laravel/Vite asset & SSR integration |
| `@vitejs/plugin-react` | `^5.0.0` | React JSX/Fast Refresh + React Compiler integration |
| `@laravel/vite-plugin-wayfinder` | `^0.1.3` | Regenerates Wayfinder route/action TS files during builds |
| `concurrently` | `^9.0.1` | Runs PHP server, queue listener, Pail logs, and Vite together |
| ESLint + `typescript-eslint` + `eslint-plugin-react(-hooks)` | `^9.17.0` / `^8.23.0` | JavaScript/TypeScript/React linting |
| Prettier (+ `organize-imports`, `tailwindcss`) | `^3.4.2` | Formatting, import sorting, and Tailwind class ordering |
| Laravel Pint | `^1.18` | PHP code formatter |
| Laravel Pail | `^1.2.2` | Real-time log tailing |
| Laravel Sail | `^1.41` | Optional Docker dev environment |

### Testing & Diagnostics (`require-dev`)

| Technology | Version | Role |
| --- | --- | --- |
| Pest PHP (`pestphp/pest`, `pest-plugin-laravel`) | `^4.1` / `^4.0` | Feature and unit test framework |
| Mockery | `^1.6` | Mocking library |
| FakerPHP | `^1.23` | Synthetic test data |
| Collision | `^8.6` | Pretty CLI error reporting |

### Data & Storage

- **SQLite** (default in `.env.example` and `config/database.php`): stores domain tables, users, sessions, cache, and queue jobs; foreign key constraints are enabled by default in Laravel's SQLite config. (MySQL configuration blocks are also present in `config/database.php`.)
- **Browser `localStorage`**: caches the last fetched/generated timetable payload (`timetableData`) and timestamp (`timetableLastComputed`).

---

## 4. Routes & Scripts

### Application Routes (`routes/web.php`)

| Method & Path | Handler | Auth | Purpose |
| --- | --- | --- | --- |
| `GET /` | Closure → Inertia `welcome` | Public | Starter-kit landing page |
| `GET /dashboard` | Closure → Inertia `dashboard` | `auth`, `verified` | Starter-kit placeholder dashboard |
| `GET /timetable` | Closure → Inertia `timetable` | Public | Primary timetable UI |
| `GET /timetable-test` | Closure → Inertia `timetable-test` | Public | Alternate timetable UI |
| `GET /generate-timetable` | `TimetableController@generateTimetable` | Public | Runs CSP solver, saves to DB, returns JSON |
| `GET /getAssignment` | `TimetableController@getAssignment` | Public | Intended to return current timetable assignment |
| `GET /test` | `TestController@index` | Public | Debug route calling `dd($domain)` |
| `/settings/*` | `routes/settings.php` | `auth` | Profile, password, appearance, 2FA settings |

### Useful Scripts

- **Composer (`composer.json`)**: `composer run setup`, `composer run dev`, `composer run dev:ssr`, `composer run test`
- **npm (`package.json`)**: `npm run dev`, `npm run build`, `npm run build:ssr`, `npm run types`, `npm run lint`, `npm run format` / `format:check`

---

## 5. Current State & Known Limitations

If you plan to run or extend this project, be aware of the following gaps present in the initial commit:

1. **Build blockers**: `resources/js/pages/timetable.tsx` lines 27–45 contain literal `-` git-diff markers (syntax error), `date-fns` is not installed, and `axios` is not declared in `package.json`.
2. **Non-reproducible migrations**: `database/database.sqlite` is absent (only root `database copy*.sqlite` snapshots exist), and the `2025_10_22_*` migrations expect pre-existing `field1`–`field8` tables with no `Schema::create` statements or `down()` implementations.
3. **Persistence & retrieval bugs**: `GET /getAssignment` returns the empty in-memory `$this->assignment` property instead of querying the DB; `timetable` has no `type` column or auto-increment primary key (`id` is plain `TEXT`), and `saveToDatabase()` leaves the 110 `NULL`-course rows intact.
4. **CSP solver gaps**: same-level student clashes and same-course session overlaps are not checked; lab rooms are not matched by specialty (`ComputerLab` vs. `PhysicsLab`, etc.); `Hall`, `Theater`, and `DrawingStudio` are unused; `calculateDegree()` assigns every variable the same degree; `forwardCheck()` does not stop on empty domain wipeout; LCV ordering is $O(V \cdot D^2)$ per node; and `ACM215`, `MTH111`, and `MTH212` tutorials fall back to `instructor_id => null`.
5. **Model & data anomalies**: Eloquent relationships between `Timetable` and `Course`/`Instructor`/`Room` are inverted (`HasOne`/`BelongsTo` instead of `BelongsTo`/`HasMany`), `Instructor::$fillable` omits `preferred_slots`, and `database copy.sqlite` contains 4 orphaned `qualified_courses` foreign keys (`SPS315`, `CSC115` ×2, `ECE324`).
6. **Frontend & UX issues**: `timetable.tsx` shows a `16:00-17:30` row that the backend never generates, has a `shdow-md` class typo, lacks optional chaining on `statistics`, `timetable-test.tsx` hides errors, and `use-timetable.ts` resets `lastComputedAt` on every reload and caches empty/failed responses.
7. **Security, clutter & testing**: state-mutating `GET /generate-timetable` and all timetable/debug routes (`/test` with `dd()`) lack auth/CSRF guards; duplicate files exist at the root (`database copy 2.sqlite`, `eslint.config copy.js`); and there are no tests covering the scheduler or its endpoints.
