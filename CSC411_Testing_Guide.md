# CSC411 (Software V&V) Term Project Guide for `timetable_scheduler`

> This document explains: (1) what the PDF requires, (2) how to apply each requirement to your exact project, (3) which tools to use, (4) how to present the results, and (5) how to go beyond the minimum for a possible bonus.
>
> ⚠️ **About the bonus:** the PDF does **not mention any explicit bonus**. Section 13 lists ideas that go beyond the minimum requirements and typically earn extra credit or distinction. **Ask your TA** exactly how the bonus is graded before investing time in it.
>
> ⚠️ **Golden rule from the PDF:** *"All evidence must come from your own executions."* Every number (coverage, p95, logs) must come from a real run on your machine. Tables below contain `___` or examples; fill them with your own results.

---

## 0. The Big Picture: You Are Testing, Not Building

You act as an independent testing team for an existing system (your project). The focus is **verification and validation (V&V)**, not UI polish. The PDF asks for 8 activities (A → H), each with artifacts in your Git repository.

### Is your project a valid SUT?

| PDF requirement | Your project |
| --- | --- |
| 5 functional features | (1) generate timetable, (2) view timetable, (3) retrieve assignment, (4) persist result to DB, (5) `localStorage` cache + loading/error states, (6) level filter once you add it |
| 3 interacting modules | **Data layer** (Models + SQLite) ⇄ **CSP Solver** (TimetableController) ⇄ **UI/API** (Inertia + hook) |
| Bounded inputs | room capacity (25), level (1–4), number of slots (20) |
| Multi-condition rule | room/instructor selection by session type + no conflicts in the same slot |
| Workflow with states | `idle → computing → completed / error` in `use-timetable.ts` |
| Source code + repeatable environment + resettable data | ✅ but the migrations need fixing (see Section 2) |

> **Approval:** the PDF requires approval before you start. Send your TA: a short system description + architecture diagram + numbered requirements + testing scope. (The diagram is already in `PROJECT_OVERVIEW.md`; draft requirements are in Section 3.)

---

## 1. Suggested Repository Structure (matches the Submission table)

```text
timetable_scheduler/
├── README.md                          # version, setup, test command, team members & contributions
├── docs/
│   ├── 01-planning/
│   │   ├── test-plan.md               # (A) objectives, scope, exclusions, env, tools, schedule, entry/exit
│   │   ├── risk-register.md           # (A) 10+ risks
│   │   ├── requirements.md            # numbered requirements (REQ-01 ...)
│   │   ├── architecture.md            # diagram (mermaid)
│   │   ├── requirements-review.md     # (B) ambiguities / contradictions
│   │   └── static-analysis/           # static analysis output + triage
│   ├── 02-test-design/
│   │   ├── ep-bva.md
│   │   ├── decision-table.md
│   │   ├── state-model.md
│   │   ├── test-cases.md              # all test cases (ID, req, technique, ...)
│   │   └── traceability-matrix.md
│   ├── 03-evidence/
│   │   ├── logs/                      # execution logs
│   │   ├── coverage-initial/          # coverage before
│   │   ├── coverage-final/            # coverage after
│   │   ├── atdd-cases.md
│   │   └── ci-runs/                   # screenshots/logs of the green and red runs
│   ├── 04-performance/
│   │   ├── locustfile.py
│   │   ├── raw/                       # raw CSVs for every run
│   │   ├── chart.png
│   │   └── interpretation.md
│   ├── 05-defects/
│   │   ├── defect-register.md
│   │   ├── root-cause/                # RCA for up to 3 serious defects
│   │   └── confirmation-regression.md
│   ├── 06-completion/
│   │   └── completion-report.md       # go/no-go + retrospective
│   └── reflections/
│       ├── member1.md                 # one page per student
│       └── member2.md
├── tests/
│   ├── Unit/                          # component tests
│   ├── Integration/                   # integration tests
│   ├── Feature/                       # system tests (HTTP)
│   ├── Acceptance/                    # ATDD + BDD
│   └── Browser/                       # (optional) browser system tests
├── features/                          # BDD (.feature files) if using Behat/Cucumber
└── .github/workflows/ci.yml
```

---

## 2. Prerequisites Before Any Testing — **Start Here**

Several existing problems in the project prevent repeatable testing. Fix them first.

### 2.1 Environment (build blockers)
1. `resources/js/pages/timetable.tsx` contains literal git-diff `-` markers (lines 27–45) → remove them.
2. Install missing packages: `npm i axios date-fns`.
3. Make sure `npm run build` and `npm run types` pass.

### 2.2 Resettable database (reset test data)
The current migrations (`2025_10_22_*`) assume tables `field1..field8` already exist and contain no `Schema::create`. `RefreshDatabase` will fail. Fix:

1. Create a new migration `create_academic_tables` with `Schema::create` for `courses`, `instructors`, `rooms`, `qualified_courses`, `timetable` (take the schema from `schema.sql`).
2. Disable/delete the old rename migrations (or guard them with `Schema::hasColumn(...)`).
3. Create **Factories** for the models (`CourseFactory`, `InstructorFactory`, `RoomFactory`) so tests build small, controlled data instead of depending on 165 real courses.
4. Create an `AcademicSeeder` that loads the real dataset (from the SQLite snapshot) for system/performance tests.
5. In `phpunit.xml`: `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`.

> "Reset test data" then becomes one command: `php artisan migrate:fresh --seed`.

### 2.3 Make the code testable (small refactor)
The whole solver is `private` inside `TimetableController`, so you can't write component tests. Extract:

```text
app/Services/Timetable/
├── DomainBuilder.php        # buildDomain + room/instructor filtering
├── ConstraintChecker.php    # isConsistent / isConsistentPair
├── TimetableSolver.php      # backtracking + MRV + LCV + forwardCheck
└── TimetablePersister.php   # saveToDatabase
```
Make the refactor a **separate commit** with a clear message (`refactor: extract solver into services, no behavior change`) so Git history shows you did not change behavior.

> 💡 **Tactic:** before refactoring, write one **characterization test** that calls `/generate-timetable` and snapshots the response shape, so you can prove the refactor broke nothing.

---

## 3. Numbered Requirements — Starting Point

Put these in `docs/01-planning/requirements.md` and adjust them. The IDs are what you link to tests and defects in the traceability matrix.

| ID | Requirement |
| --- | --- |
| REQ-01 | The system generates a schedule for each `(course, session_type)` session as a `(time_slot, room, instructor)` triple. |
| REQ-02 | There are 20 weekly slots: Sunday–Thursday, 4 blocks per day (09:00–15:45). |
| REQ-03 | A Lecture is placed in a `Classroom` with capacity > 25 or `NULL`, taught by an instructor whose ID starts with `PROF`. |
| REQ-04 | A Tutorial is placed in a `Classroom` with capacity ≤ 25 (non-NULL), taught by an instructor whose ID starts with `AP`. |
| REQ-05 | A Lab is placed in a room whose type contains `Lab`, taught by an instructor whose ID starts with `AP`. |
| REQ-06 | An instructor must not be assigned to two sessions in the same slot. |
| REQ-07 | A room must not host two sessions in the same slot. |
| REQ-08 | The instructor must be qualified for the course (`qualified_courses`). |
| REQ-09 | The result is saved to the `timetable` table inside a transaction; previous rows (course_id not NULL) are deleted. |
| REQ-10 | The response returns `success`, `execution_time`, `statistics` (backtracks, consistency_checks, forward_checks), and `assignments`. |
| REQ-11 | `GET /getAssignment` returns the saved timetable and accepts a `level` filter from 1 to 4. |
| REQ-12 | The UI shows idle / computing / completed / error states and caches the last result in `localStorage`. |
| REQ-13 | (**New feature for TDD**) Two sessions of the same level must not be placed in the same slot. |

---

## 4. Activity A — Planning & Risk Analysis

### 4.1 Test Plan (`test-plan.md`) — required sections
- **Objectives**: what you are trying to prove.
- **Scope / Exclusions**: in scope: solver + API + hook. Out of scope: the starter-kit auth pages (Fortify). **State this exclusion explicitly with justification.**
- **Environment**: PHP 8.2, Laravel 12, SQLite, Node, OS, run commands.
- **Tools**: the tool table (Section 11).
- **Responsibilities**: who does what.
- **Schedule**: dates/weeks.
- **Entry criteria**: system builds and runs, requirements approved, data resets cleanly.
- **Exit criteria**: e.g. 100% of high-priority tests executed, ≥ 90% pass, zero open Critical defects, statement coverage ≥ X% on the solver.

### 4.2 Risk Register (`risk-register.md`) — at least 10
Columns: `ID | Risk | Likelihood (1-5) | Impact (1-5) | Priority = L×I | Testing Response`

Ready examples from your project (all backed by issues in the overview):

| ID | Risk | L | I | Priority | Testing response |
| --- | --- | :-: | :-: | :-: | --- |
| R1 | Same-level student clashes in the same slot | 5 | 5 | 25 | decision table + integration tests + new TDD feature |
| R2 | `getAssignment` doesn't return the saved data | 5 | 4 | 20 | system test + confirmation test |
| R3 | forwardCheck doesn't stop on empty domain → slowness/hang | 4 | 4 | 16 | component tests + performance |
| R4 | `null` instructors for tutorials (ACM215, MTH111, MTH212) | 4 | 3 | 12 | EP on qualified instructors |
| R5 | Performance degrades as courses grow (exponential CSP) | 4 | 4 | 16 | JMeter/Locust at 3 load levels |
| R6 | Failed save transaction leaves partial data | 2 | 5 | 10 | integration test with fault injection |
| R7 | SQLite locking under concurrent load | 4 | 4 | 16 | performance test + error-rate monitoring |
| R8 | State-mutating `GET` with no auth/CSRF | 4 | 4 | 16 | security review + static analysis |
| R9 | Orphaned foreign keys in `qualified_courses` (4 rows) | 3 | 3 | 9 | data-integrity test |
| R10 | Stale `localStorage` cache shows wrong result | 3 | 3 | 9 | component test for the hook |
| R11 | Lab rooms not matched by specialty (PhysicsLab/ComputerLab) | 3 | 3 | 9 | EP on room types |
| R12 | `/test` with `dd()` publicly accessible | 3 | 2 | 6 | static analysis + system test |

---

## 5. Activity B — Static Testing

### 5.1 Requirements review
Read the 13 requirements and log findings in `requirements-review.md`:
`ID | Requirement | Issue | Type (ambiguity/contradiction/missing/untestable) | Proposed resolution`

Real examples from your project:
- REQ-03: *"> 25 or NULL"* → **ambiguity**: why is NULL treated as "large"? Not documented.
- Tutorial: capacity ≤ 25 *non-null* → is a `NULL`-capacity room ineligible for Tutorial and Lab? → **missing rule** for Lab capacity.
- No requirement for the "no solution" case → **missing**.
- No requirement for `null` instructors → **missing / contradiction** with REQ-08.
- Overview says the UI shows 5 rows (up to 17:30) while the backend generates 4 → **contradiction**.

### 5.2 Static analysis (tools + commands)

| Tool | Purpose | Install & run |
| --- | --- | --- |
| **Larastan (PHPStan)** | Static analysis for PHP/Laravel (types, variables, relationships) | `composer require --dev larastan/larastan` then `vendor/bin/phpstan analyse --level=6 --error-format=json > docs/01-planning/static-analysis/phpstan.json` |
| **Laravel Pint** | Code style (already present) | `vendor/bin/pint --test` |
| **ESLint** | JS/TS/React (already present) | `npm run lint` |
| **TypeScript** | Type errors | `npm run types` |
| **(Optional) SonarQube/SonarCloud** | Full code-smell report | Free for public repos |

Create `phpstan.neon`:
```neon
includes:
    - vendor/larastan/larastan/extension.neon
parameters:
    level: 6
    paths:
        - app
```

### 5.3 How to present results (**"distinguish genuine issues from irrelevant warnings"**)
One row per finding:

| # | Tool | File:Line | Message | Genuine? | Explanation | Resolution |
| --- | --- | --- | --- | --- | --- | --- |
| S1 | PHPStan | `Timetable.php:NN` | relationship return type mismatch | ✅ Genuine | `HasOne/BelongsTo` are inverted | Fix to `BelongsTo/HasMany` |
| S2 | PHPStan | `TimetableController.php:NN` | `$this->assignment` always empty in getAssignment | ✅ Genuine | functional bug | Query from DB |
| S3 | ESLint | `timetable.tsx` | `shdow-md` unknown class | ✅ Genuine (cosmetic) | typo | `shadow-md` |
| S4 | PHPStan | `app/Http/Controllers/Settings/*` | any warning in starter-kit code | ❌ Irrelevant | boilerplate outside scope | exclude in `phpstan.neon` |

> Line numbers and messages **must come from your actual run**; this table is only the format.

---

## 6. Activity C — Test Design

> **Order matters:** the PDF says derive black-box tests **from requirements before inspecting the implementation**. Write the EP/BVA and decision table from the requirements first, then look at the code.

### 6.1 Equivalence Partitioning (at least 2 inputs)

**Input 1: `room_capacity` (for Lecture/Tutorial sessions)**

| Partition | Values | Valid? | Used for |
| --- | --- | --- | --- |
| P1 | `NULL` | valid for Lecture | Lecture |
| P2 | 1 – 25 | valid for Tutorial | Tutorial |
| P3 | > 25 | valid for Lecture | Lecture |
| P4 | ≤ 0 or negative | invalid (corrupt data) | — |

**Input 2: `session_type`**

| Partition | Value | Expected result |
| --- | --- | --- |
| E1 | `Lecture` | large Classroom + PROF |
| E2 | `Tutorial` | small Classroom + AP |
| E3 | `Lab` | `*Lab*` room + AP |
| E4 | unknown value (`Seminar`) | ignored/error (define the behavior and test it) |

**Input 3 (optional): `instructor_id` prefix**: `PROF*` / `AP*` / other.

### 6.2 Boundary Value Analysis (2 bounded inputs)

**BVA-1: `room_capacity` (boundary at 25)**

| Test | Value | Expected (Lecture) | Expected (Tutorial) |
| --- | --- | --- | --- |
| B1 | 24 | ❌ | ✅ |
| B2 | **25** | ❌ (because `> 25`) | ✅ (because `<= 25`) |
| B3 | **26** | ✅ | ❌ |
| B4 | `NULL` | ✅ | ❌ |
| B5 | 0 / 1 | ❌ | ✅ (per the rule) |

> 25 is the best boundary in the project: `>` vs `<=`. Any off-by-one error shows up here.

**BVA-2: `level` (1–4) in `getAssignment?level=`**

| Value | Expected |
| --- | --- |
| 0 | 422 / invalid |
| **1** | OK |
| 2 | OK |
| **4** | OK |
| 5 | 422 / invalid |

(Alternative: time-slot index 0 to 19: values -1, 0, 19, 20.)

### 6.3 Decision Table (a feature with 3+ conditions)
**Feature:** "Does `isConsistent` accept the new assignment?"

| Rule | C1: same time slot? | C2: same instructor (non-null)? | C3: same room? | Action |
| :-: | :-: | :-: | :-: | --- |
| R1 | N | – | – | ✅ accept |
| R2 | Y | N | N | ✅ accept |
| R3 | Y | Y | N | ❌ reject (instructor conflict) |
| R4 | Y | N | Y | ❌ reject (room conflict) |
| R5 | Y | Y | Y | ❌ reject |
| R6 | Y | (null/null) | N | ✅ accept (null instructors don't conflict) |

(Each rule = a test case. If a rule is infeasible, explain why.)
After the TDD feature you can add a fourth condition: C4 = same level.

### 6.4 State Transition Testing (at least 3 states)
**Workflow:** `computationStatus` in `use-timetable.ts`.

```mermaid
stateDiagram-v2
    [*] --> idle
    idle --> computing : generate()
    computing --> completed : response.success
    computing --> error : request fails
    completed --> computing : generate() again
    error --> computing : retry
    completed --> idle : clear cache
```

| Test | From | Event | To | Valid? |
| --- | --- | --- | --- | --- |
| ST1 | idle | generate | computing | ✅ |
| ST2 | computing | success | completed | ✅ |
| ST3 | computing | network error | error | ✅ |
| ST4 | error | retry | computing | ✅ |
| ST5 | idle | success (without generate) | — | ❌ invalid (impossible) |
| ST6 | completed | generate | computing | ✅ |

Tooling: **Vitest + @testing-library/react (`renderHook`) + `axios` mocking (MSW or `vi.mock`)**.

### 6.5 White-box (two business-logic functions)
**Pick:**
1. `ConstraintChecker::isConsistentPair` — many branches (null instructors, same slot...).
2. `DomainBuilder` (room/instructor filtering by session type) — Lecture/Tutorial/Lab branches plus the `null` fallback.

**Steps (the PDF requires this order):**
1. Run existing (black-box) tests and measure **statement + branch coverage** → save in `coverage-initial/`.
2. Identify gaps (uncovered lines/branches).
3. Write new tests to cover them.
4. Measure again → `coverage-final/`.
5. Explain what remains uncovered and why.
6. Write the sentence "100% coverage doesn't prove correctness" with an example (e.g. coverage executes `>` but doesn't prove 25 was handled correctly).

```bash
# enable coverage (needs PCOV or Xdebug)
php artisan test --coverage --coverage-html=docs/03-evidence/coverage-initial
# or for branch coverage with Xdebug 3: XDEBUG_MODE=coverage
vendor/bin/pest --coverage --path-coverage --coverage-clover=coverage.xml
```
> **Branch coverage** needs `--path-coverage` and Xdebug. PCOV gives line coverage only. Use Xdebug for white-box work.

---

## 7. Activity D — Test Levels & Types

**Minimum:** 10 component + 5 integration + 5 system + 3 acceptance. **Parameterized cases count individually** → use Pest `dataset`s to grow the count easily (but keep them meaningful).

### 7.1 Levels mapped to your project

| Level | What it tests | Tool | Examples |
| --- | --- | --- | --- |
| **Component** (Unit) | One function in isolation, no DB | Pest (`tests/Unit`) | `isConsistentPair` (6 rules), room filter (25 boundary), splitting `course_type` on `,`, MRV picks smallest domain, LCV value ordering |
| **Integration** | Interaction between modules | Pest + `RefreshDatabase` | `DomainBuilder` + Models + DB, `Persister` + transaction rollback, Solver + `ConstraintChecker`, qualifiedInstructors eager-loading, Controller + Service |
| **System** | Complete end-to-end behavior | Pest Feature (HTTP) or Pest Browser/Playwright | `GET /generate-timetable` on the real data → `success=true` and no conflicts, `GET /getAssignment` returns what was saved, UI renders the grid |
| **Acceptance** | User/business need | Pest (ATDD) + BDD | "Admin generates a conflict-free timetable", "Level 1 timetable is shown completely" |

**Component test with a dataset (Pest):**
```php
// tests/Unit/RoomEligibilityTest.php
it('classifies rooms by capacity boundary', function (?int $cap, string $type, bool $expected) {
    expect((new RoomFilter)->isEligible($type, $cap, 'Classroom'))->toBe($expected);
})->with([
    'lecture cap 24'   => [24, 'Lecture', false],
    'lecture cap 25'   => [25, 'Lecture', false],
    'lecture cap 26'   => [26, 'Lecture', true],
    'lecture null'     => [null, 'Lecture', true],
    'tutorial cap 25'  => [25, 'Tutorial', true],
    'tutorial cap 26'  => [26, 'Tutorial', false],
    'tutorial null'    => [null, 'Tutorial', false],
]);
```
(That is 7 counted tests, but make sure they derive from the BVA table, not at random.)

**System test example:**
```php
it('generates a conflict-free timetable', function () {
    $this->seed(AcademicSeeder::class);
    $res = $this->getJson('/generate-timetable')->assertOk();
    expect($res['success'])->toBeTrue();

    $rows = Timetable::whereNotNull('course_id')->get();
    // no instructor/room conflict at the same time
    $dupes = $rows->whereNotNull('instructor_id')
                  ->groupBy(fn($r) => $r->day.$r->start_time.$r->instructor_id)
                  ->filter(fn($g) => $g->count() > 1);
    expect($dupes)->toBeEmpty();
});
```

### 7.2 Performance Experiment (Locust or JMeter)

**Step 1: define acceptance criteria before execution** (written and dated before the first run):

| Metric | Criterion |
| --- | --- |
| p95 of `GET /getAssignment` | ≤ 500 ms |
| p95 of `GET /generate-timetable` | ≤ ___ s (set after a small pilot run, and justify it) |
| Error rate | ≤ 1% |
| Throughput | ≥ ___ req/s |

**Step 2: three justified load levels:** e.g. **1 / 10 / 30 users** (1 = baseline, 10 = normal department usage, 30 = peak).

**Step 3: repeat each level 3 times** under the same conditions (same machine, same data, DB reset between runs, no heavy background programs).

**`locustfile.py`:**
```python
from locust import HttpUser, task, between

class TimetableUser(HttpUser):
    wait_time = between(1, 3)

    @task(5)
    def view(self):
        self.client.get("/getAssignment", name="getAssignment")

    @task(1)
    def generate(self):
        self.client.get("/generate-timetable", name="generate")
```
```bash
pip install locust
# headless run, saving CSV for each run
locust -f docs/04-performance/locustfile.py --headless -u 10 -r 2 -t 2m \
  --host http://127.0.0.1:8000 --csv docs/04-performance/raw/u10_run1
```

**Project-specific notes (they will affect results; mention them in the interpretation):**
- `php artisan serve` runs a single worker → use `PHP_CLI_SERVER_WORKERS=4 php artisan serve` or Laravel Octane / nginx+php-fpm, and record the setup.
- `/generate-timetable` **writes** to SQLite. With 30 concurrent users expect `database is locked` → that is a real **finding**; record it as a defect/risk instead of hiding it.
- `/generate-timetable` is heavy (CPU-bound). You may separate them: load test `getAssignment` (read-heavy) and test generate separately with fewer users, and justify it.
- **"Performance tests may run separately"** from CI.

**Presentation:** table + chart.

| Users | Run | Requests | Throughput (req/s) | p95 (ms) | Error % | Criteria met? |
| :-: | :-: | :-: | :-: | :-: | :-: | :-: |
| 1 | 1,2,3 | ___ | ___ | ___ | ___ | ___ |
| 10 | 1,2,3 | ___ | ___ | ___ | ___ | ___ |
| 30 | 1,2,3 | ___ | ___ | ___ | ___ | ___ |

Build the chart with matplotlib from the CSVs:
```python
import pandas as pd, glob, matplotlib.pyplot as plt
rows = []
for f in glob.glob("docs/04-performance/raw/*_stats.csv"):
    df = pd.read_csv(f); agg = df[df["Name"]=="Aggregated"].iloc[0]
    rows.append({"run": f, "p95": agg["95%"], "rps": agg["Requests/s"], "fail": agg["Failure Count"]})
pd.DataFrame(rows).to_csv("docs/04-performance/summary.csv", index=False)
```
In `interpretation.md`: were the criteria met? Where did degradation start? What is the likely cause (single worker, SQLite lock, CSP complexity)? What are the experiment's limits?

---

## 8. Activity E — Test-First (TDD + ATDD + BDD)

### Suggested feature: **prevent same-level student clashes** (REQ-13)
This is a real gap documented in the overview ("same-level student clashes are not checked"), so it becomes a useful, logical new feature.

### 8.1 ATDD — 3 acceptance cases (written **before** implementation, in `docs/03-evidence/atdd-cases.md`)

| ID | Acceptance case (business language) |
| --- | --- |
| AT-01 | When a timetable is generated, no two sessions of the same level share a slot. |
| AT-02 | If no conflict-free solution exists, the system returns `success=false` with a clear message. |
| AT-03 | Sessions of different levels may share a slot (the constraint isn't over-restrictive). |

They become executable tests in `tests/Acceptance/`.

### 8.2 TDD — 3 Red → Green → Refactor cycles **visible in Git**
**Every phase must be a separate commit with its own message:**

```text
test(red): same-level sessions in same slot are rejected      <- failing
feat(green): add level check to ConstraintChecker             <- passing (simplest code)
refactor: extract sameLevel() helper                          <- cleanup, tests still green

test(red): sessions of different levels may share a slot
feat(green): ...
refactor: ...

test(red): solver returns failure when no conflict-free solution exists
feat(green): ...
refactor: ...
```
> Your TA will review `git log --oneline`. **Don't put everything in one commit** and don't write the tests after the code (the timestamps reveal it).

Cycle 1 example:
```php
// RED
it('rejects two sessions of the same level in the same slot', function () {
    $a = ['slot'=>3,'room'=>'R1','instructor'=>'PROF1','level'=>1];
    $b = ['slot'=>3,'room'=>'R2','instructor'=>'PROF2','level'=>1];
    expect((new ConstraintChecker)->isConsistentPair($a, $b))->toBeFalse();
});
```

### 8.3 BDD — 3 executable Given-When-Then scenarios
Pick one tool:

- **PHP:** **Behat** (`composer require --dev behat/behat`) + `.feature` files.
- **JS:** **Cucumber.js + Playwright** if you want to test the UI.
- **Lighter:** Pest with Given/When/Then naming + `describe` (acceptable if **executable** and clear, but real `.feature` files are better).

```gherkin
# features/level_clash.feature
Feature: Prevent student clashes within a level

  Scenario: Same-level sessions never share a slot
    Given the academic dataset is loaded
    When the admin generates the timetable
    Then no two sessions of the same level share a time slot

  Scenario: Different levels may share a slot
    Given a level 1 session and a level 2 session
    When both are assigned to Sunday 09:00
    Then the assignment is accepted

  Scenario: No conflict-free solution exists
    Given more level 1 sessions than available slots
    When the admin generates the timetable
    Then the response has success false and a clear message
```

> ⚠️ **Note:** confirm the current solver knows each session's `level` (only the `timetable` table has `level`). You will need to add `course_id → level` to the solver variables. That is part of the feature's design.

---

## 9. Activity F — Defect Management

### 9.1 Defect Register (`defect-register.md`)

| ID | Req/Test ref | Environment | Steps | Expected | Actual | Severity | Status | Evidence |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| DEF-01 | REQ-11 / ST-xx | Win11, PHP 8.2, SQLite | 1) `GET /generate-timetable` 2) `GET /getAssignment` | returns the saved timetable | returns empty | **High** | Open → Fixed → Verified | screenshot/log |
| DEF-02 | REQ-13 | ... | ... | ... | ... | **Critical** | ... | ... |
| ... | | | | | | | | |

**Severity:** Critical (system produces a wrong timetable) / High / Medium / Low.

### 9.2 Candidate defects (from the overview) — **verify each by running before logging it**
1. `getAssignment` returns the empty `$this->assignment`.
2. Same-level clash is unchecked.
3. `calculateDegree()` returns the same value for every variable (tie-break has no effect).
4. `forwardCheck` doesn't stop on domain wipeout.
5. Tutorials with no instructor (`instructor_id = null`) for ACM215/MTH111/MTH212.
6. `Timetable` relationships are inverted.
7. `GET` mutates data (not safe/idempotent).
8. `/test` exposes `dd()`.
9. UI shows a 16:00–17:30 row that doesn't exist in the backend.
10. 4 orphaned `qualified_courses` rows.
11. The hook caches empty/failed responses.

### 9.3 Root Cause Analysis (up to 3 serious defects)
For each (`root-cause/DEF-0X.md`):
- **Symptom** → **Reproduction** → **Investigation** (how you reached the cause: debugger / log / bisect)
- **Root cause** (e.g. `getAssignment` reads an instance property that is only populated inside `generateTimetable` in a separate request → HTTP is stateless)
- **Fix** + **Why it was missed** (no test) + **Prevention** (new test).

### 9.4 Confirmation + Regression
After the fix: (1) rerun the same test that exposed the defect (**confirmation**), (2) run the whole suite or the affected part (**regression**). Record in `confirmation-regression.md`:

| Defect | Fix commit | Confirmation test | Result | Regression run | Result |
| --- | --- | --- | --- | --- | --- |

---

## 10. Activity G — Automation & CI

### 10.1 One command for the functional suite
In `composer.json`:
```json
"scripts": {
    "test:unit": "pest --testsuite=Unit",
    "test:integration": "pest --testsuite=Integration",
    "test:system": "pest --testsuite=Feature",
    "test:acceptance": "pest --testsuite=Acceptance",
    "test:all": [
        "@test:unit", "@test:integration", "@test:system", "@test:acceptance"
    ],
    "analyse": "phpstan analyse --memory-limit=1G"
}
```
In `phpunit.xml`, define the testsuites: Unit/Integration/Feature/Acceptance. In the README: **`composer test:all`**.

### 10.2 GitHub Actions (`.github/workflows/ci.yml`)
```yaml
name: CI
on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4

      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
          extensions: pdo_sqlite, sqlite3
          coverage: xdebug

      - uses: actions/setup-node@v4
        with:
          node-version: '20'
          cache: npm

      - name: Install dependencies
        run: |
          composer install --no-interaction --prefer-dist
          npm ci
          cp .env.example .env
          php artisan key:generate

      - name: Static analysis (PHP)
        run: |
          vendor/bin/pint --test
          composer analyse

      - name: Static analysis (JS/TS)
        run: |
          npm run lint
          npm run types

      - name: Prepare DB
        run: |
          touch database/database.sqlite
          php artisan migrate:fresh --seed --force

      - name: Unit tests
        run: composer test:unit
      - name: Integration tests
        run: composer test:integration
      - name: System tests
        run: composer test:system
      - name: Acceptance tests
        run: composer test:acceptance

      - name: Frontend tests
        run: npx vitest run

      - name: Coverage
        run: XDEBUG_MODE=coverage vendor/bin/pest --coverage --min=70
      - uses: actions/upload-artifact@v4
        if: always()
        with:
          name: reports
          path: |
            coverage.xml
            docs/03-evidence/logs
```
- Each step stops the pipeline on failure (GitHub Actions default) = "stopping on required-stage failure".
- Performance is **not** in CI (allowed by the PDF).

### 10.3 Required evidence
1. **Successful run:** screenshot of the green Actions page + link + log.
2. **Controlled failing run:** create a `ci-failure-demo` branch, deliberately break a test (e.g. change 25 to 26 in the filter), push, screenshot the red run and the step that stopped it, then revert.
3. Put the links in `docs/03-evidence/ci-runs/README.md`.

---

## 11. Tools Table (for the Test Plan)

| Purpose | Tool | Why |
| --- | --- | --- |
| Backend test runner | **Pest 4** (already present) | datasets for parameterized tests, coverage, mutation |
| Frontend tests | **Vitest + Testing Library + MSW** | to test `use-timetable` and components |
| Browser/system | **Pest Browser (Playwright)** or Playwright directly | test the real UI |
| BDD | **Behat** or **Cucumber.js** | executable Given-When-Then |
| Static (PHP) | **Larastan/PHPStan** + **Pint** | |
| Static (JS) | **ESLint + tsc** | already present |
| Coverage | **Xdebug** (branch) / **PCOV** (line) | |
| Performance | **Locust** (Python, simpler) or **JMeter** | |
| CI | **GitHub Actions** | the repo is already on GitHub |
| Defect tracking | Markdown table or **GitHub Issues** (with labels) | |
| Charts | **matplotlib/pandas** or Excel | |

---

## 12. Activity H — Test Completion

### 12.1 Traceability Matrix (`traceability-matrix.md`)

| Requirement | Test cases | Level | Technique | Result | Defects |
| --- | --- | --- | --- | --- | --- |
| REQ-03 | TC-005..TC-011 | Component | EP/BVA | Pass | — |
| REQ-06 | TC-020..TC-025 | Component | Decision table | Pass | DEF-03 |
| REQ-11 | TC-040, TC-041 | System | Black-box | Fail → Pass | DEF-01 |
| REQ-12 | TC-050..TC-055 | Component | State transition | Pass | DEF-09 |
| REQ-13 | AT-01..03, BDD-1..3 | Acceptance | ATDD/BDD | Pass | DEF-02 |

Make sure **every requirement has at least one test** and every defect references a requirement/test. Rows with no tests are a gap; explain them.

### 12.2 Test case format (`test-cases.md`)
`ID | Requirement | Technique | Inputs (+ justification) | Expected | Actual | Status`

Example: `TC-007 | REQ-03 | BVA | room_capacity=25, type=Lecture (upper limit for Tutorial) | room rejected | room rejected | Pass`

### 12.3 Completion Report
1. Execution summary: number of tests per level, passed/failed.
2. Coverage (before/after) + interpretation.
3. Defects: open/closed by severity.
4. Remaining risks + test limitations: e.g. the full 165-course dataset not fully exercised, SQLite only, no deep security testing.
5. Comparison against the Exit criteria from the Test Plan (met / not met).
6. **Recommendation: Go / No-Go** + justification based on evidence (e.g. *No-Go* if a Critical defect is open or performance misses the criteria).
7. **Retrospective:** what worked? what did we learn? what would we do differently?

### 12.4 Individual Reflection (one page per student)
Your contribution + challenges + lessons + **links to your commits/PRs/files**.

---

## 13. Ideas for Distinction / Bonus (confirm with your TA)

The PDF has no written bonus. These are what separate an excellent project from an average one, ordered from easiest to hardest:

| # | Idea | Effort | How |
| --- | --- | :-: | --- |
| 1 | **Mutation Testing** — proves your tests actually catch bugs (not just cover lines) | ⭐ easy | `vendor/bin/pest --mutate --covers` → show the Mutation Score before/after and explain surviving mutants. **This answers "100% coverage doesn't prove correctness" in practice** |
| 2 | **Coverage thresholds in CI** + badge | ⭐ | `--min=80` fails the pipeline |
| 3 | **Security smoke test** — backs up the GET-mutating/CSRF/`dd()` defects | ⭐⭐ | **OWASP ZAP baseline scan** (Docker) + report + triage of results |
| 4 | **Property-based/fuzz testing** for the solver | ⭐⭐ | Generate random instances (courses/rooms) and check the invariant: "any returned solution has no conflicts". Use Pest datasets + `fake()` with a fixed seed for repeatability |
| 5 | **Accessibility testing** for the UI | ⭐⭐ | `axe-core` with Playwright |
| 6 | **Cross-browser/visual regression** | ⭐⭐ | Playwright snapshots |
| 7 | **Performance profiling** — not just measuring but locating the bottleneck | ⭐⭐⭐ | Xdebug profiler/Blackfire/`Telescope` + compare LCV O(V·D²) before/after an optimization |
| 8 | **Test pyramid dashboard** in the README (counts/ratios) + Allure/HTML report | ⭐⭐ | |
| 9 | **Documented risk-based test prioritization**: run high-priority tests first and show they found most defects | ⭐ | From the risk register |
| 10 | **Defect metrics:** defect density, detection by technique (which technique found the most bugs) | ⭐ | A simple table in the completion report |

**My advice:** if time is short, do **#1 + #2 + #9 + #10**: lowest effort, highest impact, and closely tied to what is already required.

---

## 14. Suggested Execution Plan

| Phase | Work |
| :-: | --- |
| 1 | Fix the build + migrations + factories + seeders (Sections 2.1–2.2) |
| 2 | Send description + requirements to your TA for approval (if not done yet) |
| 3 | Test plan + risk register + requirements review (A, B-requirements) |
| 4 | Static analysis + triage (B) |
| 5 | Black-box test design (EP/BVA/decision/state) **before** reading the code (C) |
| 6 | Refactor the solver into services + characterization test |
| 7 | Write component/integration/system tests + initial coverage (C/D) |
| 8 | White-box: gaps → new tests → final coverage |
| 9 | Log defects + RCA + fixes + confirmation/regression (F) |
| 10 | New feature with ATDD/BDD/TDD **with organized commits** (E) |
| 11 | CI + the green and red runs (G) |
| 12 | Performance experiment (D) — once the code is stable |
| 13 | Traceability + completion report + reflections (H) |
| 14 | Bonus (Section 13) if time remains |

---

## 15. Final Checklist Before Submission

- [ ] README with: version, setup, `composer test:all`, members and contributions
- [ ] Test plan + 10+ risks (L, I, priority, response)
- [ ] Numbered requirements + review findings
- [ ] Static analysis output + triage (genuine vs irrelevant)
- [ ] EP (≥2 inputs) + BVA (2 inputs) + Decision table (≥3 conditions) + State model (≥3 states)
- [ ] White-box on two functions: coverage before/after + explanation of remaining gaps
- [ ] ≥10 component, ≥5 integration, ≥5 system, ≥3 acceptance tests (automated)
- [ ] Performance: criteria set before execution, 3 load levels, 3 runs, p95/throughput/error/requests, chart, interpretation
- [ ] TDD: 3 red-green-refactor cycles visible in `git log`
- [ ] ATDD (3 cases) + BDD (3 executable scenarios)
- [ ] Defect register + RCA for ≤3 + confirmation + regression
- [ ] CI: installs, runs static analysis and test stages, stops on failure, + a green run + a red run
- [ ] Full traceability matrix
- [ ] Completion report: Go/No-Go + retrospective
- [ ] Reflection page per student with links
- [ ] **All numbers come from your own executions**
- [ ] Clean the repo: delete `database copy*.sqlite` and `eslint.config copy.js` (or move them to `docs/`)
