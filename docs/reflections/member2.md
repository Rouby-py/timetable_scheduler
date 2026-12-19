# Individual Reflection — Member 2

> Replace the name/student ID. Adjust the contribution list to match your own work.

**Name / ID:** `[Member 2]`

## Contribution
- Planning: `docs/01-planning/test-plan.md`, `risk-register.md`, `requirements.md`,
  `requirements-review.md`, `architecture.md`.
- Black-box design before reading the implementation:
  `docs/02-test-design/ep-bva.md`, `decision-table.md`, `state-model.md`.
- Frontend V&V with Vitest + Testing Library + MSW
  (`resources/js/hooks/__tests__/use-timetable.test.ts`,
  `resources/js/components/__tests__/timetable-cell.test.tsx`).
- Performance experiment: `docs/04-performance/criteria.md`, Locust runs (9), summary CSV,
  chart, `interpretation.md`.
- Static-analysis triage (`docs/01-planning/static-analysis/triage.md`) and the completion
  report.

## Challenges
Deriving the EP/BVA and decision tables from the requirements *before* looking at the code
forced the ambiguities (NULL capacity, unknown session type, missing level rule) into the open.
On the frontend, the two caching defects were only visible once the state-transition table
included warm-cache and invalid-response paths. Running the load experiment on a development
server with SQLite made it clear that the read endpoint's degradation came from worker
starvation, not from the query.

## Lessons
Test design is most valuable before implementation. Performance numbers need a stated
environment and pre-registered criteria to mean anything, and "high error rate" is not the only
way a system fails under load: latency collapse with 0% errors is just as real.

## Links
- Docs: `docs/02-test-design/`, `docs/04-performance/interpretation.md`
- Frontend tests: `resources/js/hooks/__tests__/use-timetable.test.ts`
