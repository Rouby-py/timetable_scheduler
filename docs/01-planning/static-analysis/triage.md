# Static Analysis Triage

Raw logs: `eslint-initial.txt`, `tsc-initial.txt` in this folder.

| # | Tool | File:Line | Message | Genuine? | Explanation | Resolution |
| --- | --- | --- | --- | :-: | --- | --- |
| S1 | ESLint | `resources/js/pages/timetable.tsx:28` | `getCourseColor` is assigned but never used | ✅ Genuine | Dead code left after the grid cell took over colouring | Removed the function (`3fda60e`) |
| S2 | tsc | `resources/js/test/setup.ts:6` | `onUnhandledRequest` does not exist in MSW options | ✅ Genuine | MSW v3 renamed the option | Changed to `onUnhandledFrame`; `npm run types` passes |
| S3 | ESLint | `.venv/lib/python3.12/site-packages/**` | 4 310 issues (`no-unused-expressions`, …) | ❌ Irrelevant | ESLint was scanning the Python virtualenv of the load-testing tools | Added `.venv` (and generated output folders) to the ESLint ignores |
| S4 | Pint | `app/`, `routes/`, `tests/` | Code style | ✅ Genuine when reported | Laravel code style | `vendor/bin/pint --test`: 0 changes |
| S5 | PHPStan/Larastan | `app/` | Type/relationship errors | ⚠️ Pending | `larastan` is configured in `phpstan.neon` and `composer analyse`, but the 32 MB PHPStan archive timed out on this machine's network | Runs in CI (`.github/workflows/ci.yml`); no local JSON report |
| S6 | Manual review | `resources/js/pages/timetable.tsx` | `shdow-md` unknown Tailwind class | ✅ Genuine (cosmetic) | Typo; ESLint cannot see Tailwind classes | `shadow-md` (`3fda60e`) |

## Summary

- Genuine findings: S1, S2, S4, S6 — all resolved.
- Irrelevant warning: S3 (tooling configuration, not application code).
- Pending: S5 (environment/network limitation; CI is configured to run it).

Note: static analysis proves the *absence of certain error classes*, nothing more. The
level-clash defect (DEF-02) was invisible to every tool above; it was found by requirements-based
black-box design and ATDD, which is exactly the point of the V&V activities.
