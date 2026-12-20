# Coverage (Final)

Final coverage is produced by the same command as the initial run:

```bash
XDEBUG_MODE=coverage vendor/bin/pest --coverage \
  --coverage-html=docs/03-evidence/coverage-final \
  --coverage-clover=coverage.xml
```

**Status: unverified locally.** The local PHP binary has no Xdebug/PCOV driver (see
`../coverage-initial/README.md`). CI installs Xdebug and enforces `--min=70`.

After the REQ-13 work, the branch count grew on purpose (level rules were added). The
white-box targets and their covering tests are listed in `../coverage-initial/README.md`.
