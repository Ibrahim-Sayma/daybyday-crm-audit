# Database Optimization Report

**Skill:** `.claude/skills/laravel-database-optimization`. Applied by Claude Code; no application code changed during the audit.
**Data:** `DemoSeeder` (18 users, 85 clients, 680 tasks, 255 projects, 425 leads). MariaDB 10.4.

| # | Issue | File & Line | Severity | Suggested Solution | Status |
|---|---|---|---|---|---|
| D1 | No index on `external_id` in any of 21 tables, although show/update/delete look records up by it (`EXPLAIN`: `type=ALL`) | `database/migrations/*` | High | Add an index | Fixed |
| D2 | N+1: one `departments` query per user in the header dropdown (36 department queries on the client page) | `resources/views/partials/userheader.blade.php:36` | High | `User::with('department')` | Fixed |
| D3 | Roles and permissions queried again on every permission check when the cache store is not taggable (25 roles + 21 permissions queries on the task page) | `app/Zizaco/Entrust/Traits/EntrustUserTrait.php:54`, `EntrustRoleTrait.php:60` | High | Load the relation once per model instance | Fixed |
| D4 | Dashboard loads all recent tasks and leads to count them per day in PHP | `app/Http/Controllers/PagesController.php:36-44` | Low | `selectRaw` + `groupBy` date | Not fixed |
| D5 | Search runs one unbounded query per searchable field | `app/Http/Controllers/SearchController.php:40-41` | Medium | One query with `orWhere` and a limit | Not fixed |
| D6 | `getAssignedUserAttribute` queries on every access | `app/Models/Client.php` | Low | Use the `user` relation | Not fixed |

## D1 before / after

```
Before: tasks  type=ALL  key=NULL                      rows=680
After:  tasks  type=ref  key=tasks_external_id_index   rows=1
```

The index is non-unique on purpose: existing installations may contain duplicate or empty values.

## False positive / exaggerated

- "Add eager loading to the DataTable endpoints": they already use `with()`; 3-7 queries per request.
- "Missing indexes on foreign keys": InnoDB creates an index for declared foreign keys. Columns without a declared constraint were not checked.

Query counts before and after are in `PERFORMANCE_REPORT.md`.
