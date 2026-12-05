# Testing Report

**Skill used:** `laravel-testing` (AsyrafHussin): feature tests, factories, `RefreshDatabase`, `actingAs`, DB assertions. Also the `audit-prove-with-tests` rule from `laravel-owasp-security`: every confirmed issue gets a test that fails *before* the fix.

The skill targets Pest and Laravel 13. This project is Laravel 8 with PHPUnit 9, so the same patterns were written as PHPUnit classes.

## Findings

| ID | Issue | File & Line (original) | Severity | Suggested solution | Status |
|----|-------|------------------------|----------|--------------------|--------|
| TEST-01 | No real tests: only `tests/Feature/ExampleTest.php` and `tests/Unit/ExampleTest.php` | `tests/` | High | Feature tests for auth, CRUD, loans, reports, N+1, indexes | **Fixed** `44afbf0`: 26 new tests |
| TEST-02 | Tests would hit the dev MySQL DB (sqlite lines commented out) | `phpunit.xml` | Medium | `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` | **Fixed** `44afbf0` |
| TEST-03 | `BookIssueFactory::definition()` empty; `bookFactory` uses random FK ids 1..10 | `database/factories/BookIssueFactory.php`, `bookFactory.php:24-27` | Medium | Factory definition + helpers that create real parents (`tests/TestCase.php`) | **Fixed** `44afbf0` |
| TEST-04 | No CI | – | Low | GitHub Actions running `php vendor/bin/phpunit` | Recommendation |

## Test suite (28 tests, 123 assertions)

| Folder | What it proves |
|--------|----------------|
| `tests/Feature/Security/AuthenticationTest.php` | Login and logout, session rotation, throttling, password policy |
| `tests/Feature/Security/StudentDataTest.php` | Right student returned, 404 for unknown ids, no `.html()` injection in the modal |
| `tests/Feature/Security/MassAssignmentTest.php` | `$fillable` on every model, `id` not fillable |
| `tests/Feature/Functional/BookIssueTest.php` | Issue, double-issue, unknown ids, fine before and after the due date, return, not-returned report |
| `tests/Feature/Functional/RobustnessTest.php` | 404 not 500, unique-ignore on update, FK `exists:`, typed settings, safe delete |
| `tests/Feature/Functional/PagesSmokeTest.php` | Every screen (21 GET + 2 report POSTs) renders; guests are redirected |
| `tests/Feature/Database/QueryCountTest.php` | Query count of 4 list and report pages does **not grow** with the number of rows (N+1 guard) |
| `tests/Feature/Database/IndexesTest.php` | Report filter columns are indexed (`PRAGMA index_list`) |

## Real results: same tests, original code vs fixed code

Run in the GitHub Codespace (PHP 8.4.27, PHPUnit 9.6.16, SQLite in-memory). Full logs:

- `docs/audit-raw/phpunit_before.txt`: original code, commit `44afbf0` → **28 tests, 18 failures**
- `docs/audit-raw/phpunit_after.txt`: fixed code → **OK (28 tests, 123 assertions)**
- `docs/audit-raw/phpunit_final.txt`: after removing livewire → **OK (28 tests, 123 assertions)**

| Test | Before | After |
|------|:------:|:-----:|
| `IndexesTest::test_report_filter_columns_are_indexed` | ✘ | ✔ |
| `QueryCountTest::test_list_pages_use_a_constant_number_of_queries` | ✘ | ✔ |
| `BookIssueTest::test_issuing_an_available_book_marks_it_unavailable` | ✔ | ✔ |
| `BookIssueTest::test_an_already_issued_book_cannot_be_issued_again` | ✘ | ✔ |
| `BookIssueTest::test_issue_with_unknown_student_or_book_is_a_validation_error` | ✘ | ✔ |
| `BookIssueTest::test_no_fine_when_book_is_not_overdue` | ✘ | ✔ |
| `BookIssueTest::test_fine_is_days_overdue_times_daily_fine` | ✘ | ✔ |
| `BookIssueTest::test_returning_a_book_makes_it_available_again` | ✔ | ✔ |
| `BookIssueTest::test_not_returned_report_excludes_returned_books` | ✘ | ✔ |
| `PagesSmokeTest::test_guest_is_redirected_away_from_protected_pages` | ✔ | ✔ |
| `PagesSmokeTest::test_all_screens_render_for_librarian` | ✔ | ✔ |
| `RobustnessTest::test_actions_on_missing_records_return_404` | ✘ | ✔ |
| `RobustnessTest::test_author_can_be_saved_without_changing_its_name` | ✘ | ✔ |
| `RobustnessTest::test_duplicate_author_name_is_rejected_on_create` | ✔ | ✔ |
| `RobustnessTest::test_book_requires_existing_foreign_keys` | ✘ | ✔ |
| `RobustnessTest::test_settings_must_be_positive_integers` | ✘ | ✔ |
| `RobustnessTest::test_deleting_a_book_with_history_is_refused_gracefully` | ✘ | ✔ |
| `AuthenticationTest::test_valid_credentials_log_in` | ✔ | ✔ |
| `AuthenticationTest::test_invalid_credentials_are_rejected` | ✔ | ✔ |
| `AuthenticationTest::test_session_id_is_regenerated_on_login` | ✔ | ✔ |
| `AuthenticationTest::test_login_is_throttled_after_five_failed_attempts` | ✘ | ✔ |
| `AuthenticationTest::test_new_password_must_be_at_least_8_characters` | ✘ | ✔ |
| `MassAssignmentTest::test_models_use_explicit_fillable` | ✘ | ✔ |
| `StudentDataTest::test_show_returns_the_requested_student` | ✘ | ✔ |
| `StudentDataTest::test_show_unknown_student_is_404_not_500` | ✘ | ✔ |
| `StudentDataTest::test_student_modal_builds_dom_with_text_not_html` | ✘ | ✔ |
| `Unit\ExampleTest` / `Feature\ExampleTest` | ✔ | ✔ |

Tests that **passed before** are useful too:

- `test_session_id_is_regenerated_on_login` passing on the original code is what **disproved** the session-fixation finding (SEC-03, a false positive).
- The smoke and CRUD tests that passed show the fixes did not break working features (regression guard).

## How to run

```bash
composer install            # on PHP 8.4 add: --ignore-platform-req=php
cp .env.example .env && php artisan key:generate
php vendor/bin/phpunit --testdox
```

## Limits (honest)

- The XSS test checks the generated page source: it asserts that no field concatenation reaches `.html()`. It does not run a browser. A Dusk or Playwright test would execute the JS.
- Concurrency of the issue transaction is enforced by `lockForUpdate`; it is not stress-tested with parallel requests.
- The PHP 8.4 runtime prints deprecation notices from Laravel 8 and PHPUnit 9 vendor code. They do not affect results.
