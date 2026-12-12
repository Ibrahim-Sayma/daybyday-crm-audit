# Performance Audit Report

**Skill:** `.claude/skills/benchmark` (ECC), API-latency and before/after modes. Browser Core Web Vitals and load testing were **not** measured.
**Method:** `php docs/benchmark.php all`. Each page runs in its own process through the Laravel HTTP kernel as the owner user; 8 requests, the first discarded, median reported. Local machine, demo data, so compare before/after only; these are not production timings.

## Before (`2199c1e`) vs after

| Page | Queries before | Queries after | Median ms before | Median ms after | Peak MB before | Peak MB after |
|---|---|---|---|---|---|---|
| Dashboard | 56 | 34 | 131 | 78 | 12 | 14 |
| Users list | 30 | 8 | 91 | 36 | 6 | 8 |
| Client page | 84 | 23 | 193 | 66 | 8 | 10 |
| Task page | 72 | 28 | 195 | 81 | 8 | 8 |
| Overdue invoices | 22 | 6 | 72 | 31 | 6 | 8 |
| Projects data | 6 | 6 | 29 | 29 | 6 | 6 |
| Tasks data | 6 | 6 | 32 | 32 | 6 | 6 |
| Clients data | 3 | 3 | 11 | 23 | 6 | 6 |
| Roles data | 7 | 7 | 23 | 37 | 10 | 10 |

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
- DataTable endpoints were already efficient; their query counts did not change. Their code was not touched for speed, so the differences in ms (Clients 11 to 23, Roles 23 to 37) show the run-to-run noise on this machine. Treat small time differences with caution; query counts are deterministic.
- Peak memory did not improve: it is 2 MB higher on some pages (PHP reports it in 2 MB steps). The cause was not profiled.
- With this data size the index effect is too small to show in page time; it is demonstrated with `EXPLAIN` in the database report and matters as tables grow.
