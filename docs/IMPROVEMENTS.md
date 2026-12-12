# Improvements

## Validation of the agent's findings (Task 4)

Each fixed finding was checked before fixing: a test that failed (S1-S5, C1, C2), `EXPLAIN` output (D1), or a query log (D2, D3).

| Priority | ID | Real cause | Impact on the project |
|---|---|---|---|
| 1 | S1, S2 | "Admin or owner" treated as equal; no check on the target account or the assigned role | An administrator can take over the company owner |
| 2 | S3, S4 | Columns listed in `rawColumns` without escaping | Script runs in another user's session |
| 3 | S5 | Permission middleware covered only `index` and `show` | Financial data readable by any employee |
| 4 | C1 | Method removed in a newer Symfony version | Task creation with attachments fails |
| 5 | C3 | Drivers configured without their tables | Fresh install does not run |
| 6 | D2, D3 | Queries inside loops and permission checks | Up to 84 queries for one page |
| 7 | D1 | Lookup column never indexed | Cost grows with table size |
| 8 | C2 | `null` not handled | 500 on bad input |

False positives are listed in each report.

## Fixes (Task 5): one commit per fix

`git log --oneline 2199c1e..HEAD` shows the history. No new features were added.

| Fix | Findings | Verification |
|---|---|---|
| Owner-only protection (`AssignableRole` rule, `User::isOwner`) | S1, S2 | tests |
| Escape DataTable output | S3, S4 | tests |
| Invoice permission on two more actions | S5 | test (payments) |
| `getSize()` for uploads | C1 | test |
| Reject unknown assignee | C2 | test |
| Eager load departments | D2 | query count |
| Load roles/permissions once per instance | D3 | query count, full suite |
| Index `external_id` (migration with `down()`) | D1 | `EXPLAIN` |
| `.env.example` session/queue drivers | C3 | pages return 200 with these values |

## Re-audit after fixing

The same checks were repeated on the fixed code: proof tests, full suite, benchmark and `EXPLAIN`. Results are in the performance and testing reports.

## Trade-off to know

After D3, a role or permission change made directly through the relation (`$user->roles()->sync()`) is seen by that same model object only after `unsetRelation('roles')`. The helper methods and `UserUpdateService` already do this; new requests always load fresh data.

## Recommended next

1. Update vulnerable dependencies (103 composer advisories, 24 npm packages).
2. Move authorization to Policies and decide who may see which records.
3. Add security headers and remove the CSRF exception.
