# CI Runs Evidence

## What is configured

`.github/workflows/ci.yml` runs on every push/PR:

1. install PHP 8.4 (Xdebug for coverage) + Node 20, `composer install`, `npm ci`
2. `npm run build` (Inertia tests need the Vite manifest)
3. static analysis: `vendor/bin/pint --test`, `composer analyse`, `npm run lint`, `npm run types`
4. `php artisan migrate:fresh --seed`
5. Unit → Integration → System → Acceptance, then `npx vitest run`
6. coverage with a `--min=70` gate

By default, GitHub Actions stops at the first failing step, which satisfies "stopping on
required-stage failure".

> **Update:** the workflow uses `continue-on-error` on each diagnostic stage (DB, static
> analysis, the four Pest suites, Vitest, coverage) and a final **Stage gate**. A failure no
> longer skips the remaining checks: every stage still runs, its outcome is written to
> `stage-results.txt` and the job summary, and the gate then fails the workflow if any stage
> did not succeed. This keeps the required "fail the pipeline" behavior while giving a complete
> result in one run.
>
> To resume after a fix: run only the failing suite locally (`composer test:integration`,
> `npx vitest run`, ...) or use GitHub's *Re-run failed jobs* / push a new commit. The full
> command is always `composer test:all`.

## Green run (local equivalent)

The full suite was executed locally with the same commands:

- `docs/03-evidence/logs/pest-final.txt` → 118 passed, 422 assertions
- `npx vitest run` → 10 passed
- `npm run types` → no errors
- `npm run lint` → no issues
- `vendor/bin/pint --test` → 0 changes

## Red run (controlled failure)

No failure was manufactured in the repository. The TDD red steps are recorded failing runs that
stopped further progress:

- `docs/03-evidence/logs/tdd-red-1.txt` (1 failed: same-level constraint missing)
- `docs/03-evidence/logs/tdd-red-2.txt` (1 failed: domain has no level)
- `docs/03-evidence/logs/tdd-red-3.txt` (AT-01 failed: same-level clashes)

## Remote screenshots

> Pending: the repository owner must push the branch to GitHub to capture the Actions green/red
> pages. Links and screenshots should be added here after that push.
