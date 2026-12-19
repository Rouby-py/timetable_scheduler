# Coverage Evidence

## Frontend (Vitest + v8)

The Vitest configuration enables v8 coverage:

```bash
npx vitest run --coverage
```

The HTML report is written to `docs/03-evidence/coverage-frontend/` (generated on demand; the
folder is not committed because it contains build output).

## Backend (Pest/PHPUnit + Xdebug)

```bash
XDEBUG_MODE=coverage vendor/bin/pest --coverage \
  --coverage-html=docs/03-evidence/coverage-final \
  --coverage-clover=coverage.xml
```

**Local limitation:** the PHP binary on this machine (Herd-Lite 8.4.1) ships without Xdebug or
PCOV, so no coverage driver is available locally:

```
$ php -m | grep -iE 'xdebug|pcov'
(no output)
```

The CI workflow installs PHP with `coverage: xdebug`, so the same command runs there. The
`--min=70` threshold in CI gates the build. Without a driver, coverage is not asserted locally;
this is documented rather than faked.

## White-box targets

The two functions selected for white-box analysis are `ConstraintChecker::isConsistentPair` and
`DomainBuilder::build` (room/instructor filtering). Their branches are exercised by:

- `tests/Unit/ConstraintCheckerTest.php` (decision table R1–R7, level rules R2'/R8'/R9')
- `tests/Integration/DomainBuilderTest.php` (Lecture/Tutorial/Lab, null fallback, empty domain)

100% coverage would not prove correctness here: a test can execute the `capacity > 25` branch
with 26 and still miss an off-by-one at exactly 25. That is why the BVA table asserts the
boundary values themselves, and why the level-clash defect survived a fully green suite before
AT-01 existed.
