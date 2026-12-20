# timetable_scheduler

University course timetable generator (Laravel 12 + Inertia + React 19 + TypeScript) with a
constraint-satisfaction backtracking solver, verified and validated as a CSC411 (Software V&V)
term project.

- Repository version: `1.0.0` (V&V branch)
- Base commit analysed: `a66d333`

## Requirements

| Tool | Version used |
| --- | --- |
| PHP | 8.2+ (tested with 8.4.1) |
| Composer | 2.x |
| Node / npm | Node 20+ (tested with 24.22.0) |
| Database | SQLite |
| Python (load tests only) | 3.12 with `locust`, `pandas`, `matplotlib` |

## Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

`php artisan migrate:fresh --seed` is the single command that resets the data to a known state.

## Test commands

```bash
# all PHP suites (Unit + Integration + System + Acceptance)
composer test:all

# individual levels
composer test:unit
composer test:integration
composer test:system
composer test:acceptance

# frontend (Vitest + Testing Library + MSW)
npx vitest run

# static analysis
composer analyse          # PHPStan / Larastan
vendor/bin/pint --test    # PHP code style
npm run lint              # ESLint
npm run types             # TypeScript

# coverage (requires Xdebug or PCOV)
XDEBUG_MODE=coverage vendor/bin/pest --coverage
```

The CI workflow (`.github/workflows/ci.yml`) runs static analysis, all test suites and the
frontend tests, and stops at the first failing required stage.

## Documentation

All V&V artifacts live under `docs/`:

| Folder | Contents |
| --- | --- |
| `docs/01-planning/` | Test plan, risk register, requirements + review, architecture, static-analysis triage |
| `docs/02-test-design/` | EP/BVA, decision table, state model, test cases, traceability matrix |
| `docs/03-evidence/` | Execution logs, coverage reports, ATDD cases, CI run evidence |
| `docs/04-performance/` | Locust file, raw CSVs, summary, chart, interpretation |
| `docs/05-defects/` | Defect register, root-cause analyses, confirmation/regression record |
| `docs/06-completion/` | Completion report (Go/No-Go) and retrospective |
| `docs/reflections/` | One page per team member |

The consolidated testing guide is `CSC411_Testing_Guide.md`; the system description is
`PROJECT_OVERVIEW.md`.

## Team & contributions

> Fill in names and student IDs before submission.

| Member | Contributions |
| --- | --- |
| `[Member 1]` | Build/data fixes, solver refactor, backend tests, TDD feature, CI, defect fixes |
| `[Member 2]` | Planning documents, black-box design, frontend Vitest tests, Locust experiment, completion report |

## Known limitations

- SQLite only; the single-writer lock is visible under concurrent load.
- The solver schedules the curated 17-course subset (Levels 1–2); scaling to all 165 courses is future work.
- `php artisan serve` is a development server; performance numbers reflect that setup.
