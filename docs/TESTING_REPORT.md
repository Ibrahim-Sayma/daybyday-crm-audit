# Testing & Quality Assurance Report

**Skill:** `.claude/skills/laravel-testing` (PHPUnit syntax, as the project uses PHPUnit).

## Results

| | Before (`2199c1e`) | After |
|---|---|---|
| Existing suite | 904 tests, 902 passed, 2 errors | 911 tests (904 + 7 new), 909 passed, the same 2 errors, 0 failures |
| New proof tests (`tests/Feature/Audit`) | 0 / 7 pass | 7 / 7 pass |

The 2 errors before any change are environmental: the local PHP has no JPEG support in GD (`imagejpeg function is not defined`, `UsersControllerTest`).
The baseline also reports 8 incomplete and 2 risky tests.

## Proof tests

| Test | Finding |
|---|---|
| `an_administrator_cannot_change_an_owners_password` | S1 |
| `an_administrator_cannot_grant_the_owner_role` | S2 |
| `client_names_are_escaped_in_the_user_clients_table` | S3 |
| `project_titles_are_escaped_in_the_projects_table` | S4 |
| `payments_of_an_invoice_need_the_invoice_permission` | S5 |
| `a_task_can_be_created_with_an_attached_image` | C1 |
| `assigning_a_client_to_an_unknown_user_is_not_a_server_error` | C2 |

## Quality gaps found

- The test user is made **owner with every permission** in `AbstractTestCase`, so missing authorization checks are rarely exercised. This explains how S1, S2 and S5 passed a suite of about 900 tests.
- No test attached a file while creating a task, so C1 (a certain 500) went unnoticed.
- Browser tests (Dusk, Playwright) were not run.

## Run

```
php vendor/bin/phpunit
php vendor/bin/phpunit tests/Feature/Audit
```
