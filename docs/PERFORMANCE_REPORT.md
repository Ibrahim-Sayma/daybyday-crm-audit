# Performance Audit Report

**Skill:** `.claude/skills/benchmark` (ECC), API-latency and before/after modes. Browser Core Web Vitals and load testing were **not** measured.
**Method:** `php docs/benchmark.php all`. Each page runs in its own process through the Laravel HTTP kernel as the owner user; 8 requests, the first discarded, median reported. Local machine, demo data, so compare before/after only; these are not production timings.

## Before (`2199c1e`) vs after

BENCH_TABLE

## Findings

| # | Issue | File | Severity | Suggested Solution | Status |
|---|---|---|---|---|---|
| P1 | Repeated role/permission queries on every `can()` | `app/Zizaco/Entrust/Traits/*` | High | Memoize per instance | Fixed |
| P2 | N+1 in user header dropdown | `partials/userheader.blade.php:36` | High | Eager load | Fixed |
| P3 | Missing `external_id` indexes | migrations | High | Add indexes | Fixed |
| P4 | Main JS bundle 1,958 KB (573 KB gzipped) | `vite.config.mjs` | Medium | Code splitting | Not fixed |
| P5 | Default cache store is `database`; "user online" checks cost one query per user on the dashboard | `.env.example`, `User::isOnline` | Low | Redis in production | Not fixed |

## Reading the numbers

- The clear gain is in query count on the detail pages and dashboard.
- DataTable endpoints were already efficient and did not change.
- With this data size the index effect is too small to show in page time; it is demonstrated with `EXPLAIN` in the database report and matters as tables grow.
