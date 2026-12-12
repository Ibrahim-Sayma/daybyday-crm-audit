# Security Audit Report

**Skill:** `.claude/skills/laravel-owasp-security` (OWASP Top 10:2025). **Agent:** Claude Code.
**Scope:** `Bottelet/DaybydayCRM` at commit `2199c1e`, local environment with demo data only.
**How it was run:** the agent read the skill's `SKILL.md` and applied its checklist by reading routes, controllers, requests, models and views. No application code was changed during the audit. Line numbers refer to `2199c1e`.

Stack check: no Inertia/React; the frontend is Blade + Vue 2, so the React/Inertia part of the checklist was not applied.

## Confirmed (reproduced by a failing test in `tests/Feature/Audit/`)

| # | Issue | File & Line | Severity | Suggested Solution | Status |
|---|---|---|---|---|---|
| S1 | An administrator can change the **owner's** password and email (account takeover) | `app/Models/User.php:138`, `app/Http/Requests/User/UpdateUserRequest.php` | Critical | Only an owner may update an owner account | Fixed |
| S2 | An administrator can grant themselves the **owner** role (privilege escalation) | `app/Services/User/UserUpdateService.php:88-95` | Critical | Only an owner may assign the owner role | Fixed |
| S3 | Stored XSS: client company name is printed raw in a DataTable column | `app/Http/Controllers/UsersController.php:212` | High | Escape with `e()` | Fixed |
| S4 | Stored XSS: project title breaks out of the `data-title` attribute | `app/Http/Controllers/ProjectsController.php` (`indexData`, `view` column) | High | Escape with `e()` | Fixed |
| S5 | Broken access control: any signed-in user can read an invoice's payments, and the overdue invoices list has the same missing check | `app/Http/Controllers/InvoicesController.php:40` | High | Require `invoice-see` for `paymentsDataTable` and `overdue` | Fixed (payments proven by test; overdue by reading) |

## Found by reading only (not reproduced, not fixed)

| Issue | File | Severity (estimate) | Note |
|---|---|---|---|
| No permission check on offer invoice lines JSON | `OffersController@getOfferInvoiceLinesJson` | Medium | Any signed-in user who knows the id |
| Global search and several `*/data` endpoints have no permission check | `SearchController`, `ClientsController@anyData`, `TasksController@anyData` | Needs validation | Depends on whether every employee is meant to see all records |
| Any signed-in user can comment on any task/lead/project | `CommentController`, `StoreCommentRequest` | Needs validation | Same business question |
| `notifications/markread` excluded from CSRF | `app/Http/Middleware/VerifyCsrfToken.php:15` | Low | Remove the exception |
| No security headers (CSP, X-Frame-Options, nosniff) | global | Hardening | Add middleware or set at web server |

## Dependencies (A03)

| Tool | Result at `2199c1e` |
|---|---|
| `composer audit` | 103 advisories in 18 packages |
| `npm audit` | 24 vulnerable packages: 12 high, 8 moderate, 4 low |

Not updated in this work: a bulk upgrade changes many unrelated behaviours and needs its own test cycle. **This is the biggest remaining production risk.** The advisories were not individually checked for reachability.

## False positives / exaggerated findings

| Candidate finding | Why it is not a vulnerability |
|---|---|
| XSS through `{!! !!}` for task/project/lead/department/comment descriptions | Input passes through `clean()` (HTMLPurifier) before storage in `TaskService`, `ProjectService`, `LeadService`, `DepartmentService`, `CommentService`. Data written outside these services would not be covered |
| SQL injection in `whereRaw` / `selectRaw` | Values are bound with `?` or the SQL is constant |
| SQL injection through search `LIKE '%$query%'` | Eloquent binds the value |
| Arbitrary class instantiation in `SearchController` | Fixed allowlist of types |
| Form requests returning `true` from `authorize()` | The check exists in the route middleware or the controller |
| Missing login rate limiting | `AuthenticatesUsers` includes login throttling |

## Limits

No penetration test against a running server, no independent second review, production configuration not assessed.
