# Black-Box Test Design — State Transition Model (`useTimetable`)

> Derived from `REQ-12` for `computationStatus` in `resources/js/hooks/use-timetable.ts`.

## State Diagram

```mermaid
stateDiagram-v2
    [*] --> idle
    idle --> computing : generate() / fetch()
    computing --> completed : response.success = true
    computing --> error : network or HTTP error
    completed --> computing : generate() / refresh()
    error --> computing : retry (generate() / fetch())
    completed --> idle : clearCache() (if supported)
```

## Transition Table

| Test ID | From State | Event | Expected To State | Valid? | Observable Assertions |
| --- | --- | --- | --- | :-: | --- |
| ST1 | `idle` | `generateTimetable()` called (pending promise) | `computing` | Yes | `loading === true`, `error === null`, `computationStatus === 'computing'` |
| ST2 | `computing` | `GET /generate-timetable` resolves with `success: true` | `completed` | Yes | `loading === false`, `timetableData` populated, stored in `localStorage` |
| ST3 | `computing` | `GET /generate-timetable` fails (network / HTTP 500) | `error` | Yes | `loading === false`, `error` message set, invalid response NOT cached |
| ST4 | `error` | retry `generateTimetable()` succeeds | `computing → completed` | Yes | `error` cleared back to `null`, status moves to `completed` |
| ST5 | `idle` | unexpected `success` event without calling `generate()`/`fetch()` | *(impossible)* | No | No API exists to jump directly from `idle` to `completed` without a request or valid cache |
| ST6 | `completed` | `generateTimetable()` called again | `computing → completed` | Yes | Replaces old `timetableData` and updates `localStorage` + `lastComputedAt` |
| ST7 | `idle` (warm cache) | mount with valid `localStorage` entry | `completed` | Yes | Hydrates `timetableData` and preserves the original `lastComputedAt` timestamp without overwriting it |
| ST8 | `idle` (corrupt cache) | mount with invalid JSON in `localStorage` | `computing → completed/error` | Yes | Falls back to `fetchTimetable()` |
| ST9 | `computing` | `GET /getAssignment` resolves with empty/invalid payload (`[]` or `success: false`) | `completed` (empty state) | Yes | Does **not** overwrite `localStorage` with invalid/empty payload |

Implemented with **Vitest + `@testing-library/react` (`renderHook`) + MSW** in `resources/js/hooks/__tests__/use-timetable.test.ts`.
