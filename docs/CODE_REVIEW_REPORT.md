# Code Review & Architecture Report

**Skill:** `.claude/skills/laravel-best-practices`. Applied by Claude Code by reading the controllers, services, requests and models; no application code changed during the audit.

| # | Issue | File & Line | Severity | Suggested Solution | Status |
|---|---|---|---|---|---|
| C1 | Creating a task with an image returns 500: `getClientSize()` no longer exists | `TasksController.php:391` | High | `getSize()` | Fixed |
| C2 | Assigning a client to an unknown user returns 500 (`null` passed to `updateAssignee(User)`) | `ClientsController.php:403-404` | Medium | Check and return 422 | Fixed |
| C3 | `.env.example` selects `database` session and queue drivers but no `sessions`/`jobs` migration exists, so a fresh install returns 500 | `.env.example` | High | Use `file` / `sync`, or add the migrations | Fixed |
| C4 | Unknown id or type in the upload modal dereferences `null` | `DocumentsController@uploadFilesModalView` | Medium | `firstOrFail()` and a type allowlist | Not fixed (by reading) |
| C5 | Upload logic duplicated in three controllers, with different size handling | `TasksController`, `ProjectsController`, `DocumentsController` | Medium | One upload service | Not fixed |
| C6 | Authorization is spread over constructor middleware, inline `can()` checks and form requests; only one file exists in `app/Policies` | app-wide | Medium | Move to Laravel Policies. This spread is what allowed S1, S2 and S5 | Not fixed |
| C7 | `updateFirstStep` has no form request and assigns defaults onto the request object | `SettingsController.php:73-123` | Low | Form request | Not fixed |
| C8 | Return value of the private `upload()` is ignored, so its permission redirect never happens | `TasksController@store` | Low | Throw or check before the loop | Not fixed |

## Positive observations

Service classes for create/update, form requests for most writes, `$fillable` on models, DB transactions for multi-step creation, and a large test suite.

## False positive / exaggerated

- "Mass assignment through `$request->all()`" in invoice lines: the data is validated and only named keys are passed on.
- "Rewrite to repositories/actions": style preference, not a defect. No change made.
