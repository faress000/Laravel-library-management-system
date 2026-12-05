# Audit findings (Task 3) and validation (Task 4)

**Project:** Laravel Library Management System (fork of `tauseedzaman/Laravel-library-management-system`, Laravel 8.83, PHP 8.4 runtime)
**Student:** Mohammed Noor Saqer – 120230176
**Agent:** Claude Code with the 8 skills in `.claude/skills/` (list and sources in `skills/README.md`)
**Audited commit:** `b54b28b` (original upstream code). The audit was **read-only**: the agent did not change application code. The only commits made before this report are the skills and a test suite.

---

## Part 1 – Raw audit output (Task 3)

This is what the skills reported **before** any validation. "Severity (reported)" is the severity the skill or agent gave at audit time. Several of these turn out to be false positives in Part 2.

| ID | Issue | File & Line (original code) | Severity (reported) | Suggested solution | Skill |
|----|-------|-----------------------------|---------------------|--------------------|-------|
| SEC-01 | Student details modal builds HTML by string concatenation of DB fields and passes it to `.html()` (DOM / stored XSS) | `resources/views/student/index.blade.php:79-80` | High | Build the rows with jQuery `.text()` / `textContent` | security-audit (DOM-XSS), laravel-owasp-security |
| SEC-02 | No rate limiting on login (brute force) | `app/Http/Controllers/auth/LoginController.php:12-24`, `routes/web.php:30` | High | `RateLimiter` per username + IP, or the `throttle` middleware | laravel-owasp-security (sec-authentication-rate-limiting) |
| SEC-03 | Session id is not regenerated after login (session fixation) | `LoginController.php:19-20` | High | `$request->session()->regenerate()` after `Auth::attempt` | security-audit (session fixation), laravel-owasp-security |
| SEC-04 | Weak password policy: the new password has no minimum length | `app/Http/Controllers/dashboardController.php:97-100`, `LoginController.php:46-49` | Medium | `min:8`, `different:c_password` | laravel-owasp-security (A07) |
| SEC-05 | Mass assignment: every model uses `$guarded = []` | `app/Models/*.php` (e.g. `book.php:13`) | High | Explicit `$fillable` | laravel-best-practices (sec-mass-assignment) |
| SEC-06 | Missing authorization: every FormRequest `authorize()` returns `true`, and there are no policies or gates | `app/Http/Requests/*.php:16`, `routes/web.php:35-102` | High | Policies or gates per resource | laravel-owasp-security (A01) |
| SEC-07 | `student/show/{id}` returns a raw model as JSON: the wrong record, and a 500 for an unknown id | `app/Http/Controllers/StudentController.php:54-55` | Medium | `findOrFail($id)`, explicit columns | laravel-owasp-security (A01), laravel-best-practices |
| SEC-08 | Vulnerable dependencies: `composer audit` reports **85 advisories in 16 packages**, including 1 critical (`laravel/framework`) and an RCE in `livewire/livewire` 2.12.6 | `composer.lock` | Critical | Upgrade, or remove unused packages | security-audit (`composer audit` step) |
| SEC-09 | Default credentials: the seeder creates the user `tauseedzaman` with password `password` | `database/factories/UserFactory.php:18-20`, `UserSeeder.php` | High | Seed only in local; force a password change | laravel-owasp-security (A07) |
| SEC-10 | `APP_DEBUG=true` in `.env.example` | `.env.example:4` | Medium | `APP_DEBUG=false` in production | security-audit (information disclosure) |
| SEC-11 | No security headers configuration (CSP, HSTS, X-Content-Type-Options) | whole app | Medium | Middleware or web-server headers | security-audit (headers check) |
| SEC-12 | `declare(strict_types=1)` used in 0/144 PHP files | whole app | Low | Add `strict_types` | security-audit |
| SEC-13 | SQL injection candidate: `LIKE '%' . $request->month . '%'` | `app/Http/Controllers/ReportsController.php:38` | High | Use bindings / a date range | security-audit (SQLi) |
| SEC-14 | CSRF on state-changing routes (deletes use POST) | `routes/web.php` | Medium | `@csrf` + `VerifyCsrfToken` | laravel-owasp-security (CSRF) |
| PERF-01 | N+1: books list lazy-loads category, author and publisher per row | `app/Http/Controllers/BookController.php:23` + `resources/views/book/index.blade.php:33-35` | High | `with(['category','auther','publisher'])` | performance-eager-loading |
| PERF-02 | N+1: issued-books list lazy-loads student and book per row | `BookIssueController.php:24` + `book/issueBooks.blade.php:32-35` | High | `with(['student','book'])` | performance-eager-loading |
| PERF-03 | "Not returned" report loads **all** loans with no filter and no limit, plus N+1 | `ReportsController.php:45` + `report/notReturned.blade.php:28-31` | Critical | Filter in SQL, eager-load, paginate | laravel-database-optimization (data-avoid-unbounded) |
| PERF-04 | Monthly report: N+1 and `LIKE '%..%'` on a timestamp (cannot use an index) | `ReportsController.php:38` + `report/monthWise.blade.php:37-40` | High | `whereBetween(month start, month end)` + `with()` | laravel-database-optimization |
| PERF-05 | Date report: exact `=` on a timestamp column with a date string, plus a latent N+1 | `ReportsController.php:25` + `report/dateWise.blade.php:42-45` | Medium | Day range + `with()` | laravel-database-optimization |
| PERF-06 | Dashboard runs 6 separate `COUNT(*)` queries | `dashboardController.php:19-26` | Low | One aggregate query, or cache | performance-caching, laravel-database-optimization |
| PERF-07 | No lazy-loading guard in development | `app/Providers/AppServiceProvider.php:24-27` | Medium | `Model::preventLazyLoading(!isProduction())` | performance-eager-loading |
| PERF-08 | Dashboard counters should be cached | `dashboardController.php:19` | Low | `Cache::remember` | performance-caching |
| DB-01 | No index on `book_issues.issue_status`, `book_issues.issue_date` or `books.status` (all used in WHERE) | `database/migrations/2021_12_28_032649_create_book_issues_table.php:20-22`, `..._create_books_table.php:22` | High | Add indexes | laravel-database-optimization (index-*) |
| DB-02 | Issuing a book: no availability check, no transaction or lock (the same copy can be issued twice), no `exists:` rules | `BookIssueController.php:47-62`, `app/Http/Requests/Storebook_issueRequest.php:27-28` | High | Transaction + `lockForUpdate` + `exists:` rules | laravel-database-optimization (lock-pessimistic-locking) |
| DB-03 | Deleting a book with loan history or a category with books violates an FK (HTTP 500); deleting an author or publisher silently cascades and deletes their books | `BookController.php:98`, `CategoryController.php:82`, migrations `books:19-21`, `book_issues:19` | High | Refuse deletion with a message (or soft deletes) | laravel-database-optimization, clean-code (fail-fast) |
| DB-04 | `settings.return_days` and `settings.fine` are `string` columns and are only validated as `required` | `..._create_settings_table.php:18-19`, `UpdatesettingsRequest.php:27-28` | Medium | Integer validation (column type change later) | laravel-best-practices |
| DB-05 | `where('id',$id)->get()->first()` loads a collection to read one row | `BookIssueController.php:73` | Low | `findOrFail` | laravel-database-optimization |
| CR-01 | `find($id)` is used without a null check, so a missing record crashes with HTTP 500 | `BookController.php:81,98`, `BookIssueController.php:94,98,112`, `StudentController.php:79,100`, `AutherController.php:67`, `CategoryController.php:68,82`, `PublisherController.php:67,81` | Medium | `findOrFail` | clean-code-principles (core-fail-fast) |
| CR-02 | Broken unique rule `unique:authers,name,except,id` (ignores id = "except"), so a record cannot be saved without renaming it | `app/Http/Requests/Store/Update{auther,category,publisher}Request.php:27` | Medium | `Rule::unique(...)->ignore($id)` | laravel-best-practices (validation-*) |
| CR-03 | Fine = `|today − return_date| × fine`, so it is charged **before** the due date and miscounted after it | `BookIssueController.php:74-77` | High | `max(0, days overdue) × fine` | clean-code-principles |
| CR-04 | Validation too weak: no `exists:` on foreign keys; age, phone, gender and settings untyped | `StorebookRequest.php:27-30`, `Store/UpdatestudentRequest.php:27-33`, `UpdatesettingsRequest.php` | Medium | Typed rules | laravel-best-practices |
| CR-05 | `UpdatebookRequest` validates `author_id` while `StorebookRequest` uses `auther_id`, flagged as an inconsistent field so the update loses the author | `app/Http/Requests/UpdatebookRequest.php:29` | Medium | Use one name | laravel-best-practices |
| CR-06 | Duplicated `changePassword` logic in two controllers, one of them unrouted (DRY) | `LoginController.php:44-60`, `dashboardController.php:95-111` | Low | Keep one | clean-code-principles (core-dry) |
| CR-07 | AJAX URL hard-coded to `http://127.0.0.1:8000` | `student/index.blade.php:76` | Medium | `url()` / `route()` | laravel-best-practices |
| CR-08 | Stray `>` in `data-sid='{{ id }}>'` and in the Edit link `href` | `student/index.blade.php:36,40` | Low | Remove | code review |
| CR-09 | Overdue highlight compares a `'Y-m-d'` string with a `'d-m-Y'` string | `book/issueBooks.blade.php:30` | Low | Compare Carbon dates | clean-code-principles |
| CR-10 | The "Not returned" report shows returned loans too (no `issue_status` filter) | `ReportsController.php:45` | High | `where('issue_status','N')` | code review |
| CR-11 | Business logic (fine, stock status) lives in controllers (SRP) | `BookIssueController.php` | Low | Service / action class | clean-code-principles (solid-srp) |
| CR-12 | Naming: lowercase classes (`auther`, `book_issue`, `dashboardController`), typo "auther", dead code (`delete-student.php` AJAX, `TestController`, unused `use ...Dashboard` in `routes/web.php`) | various | Low | Rename / remove | laravel-best-practices, clean-code |
| TEST-01 | No real tests (only the two `ExampleTest`s) | `tests/` | High | Feature tests for every flow | laravel-testing |
| TEST-02 | `phpunit.xml` does not use an isolated test DB (sqlite lines commented out) | `phpunit.xml` | Medium | sqlite `:memory:` | laravel-testing (http-refresh-database) |
| TEST-03 | `BookIssueFactory` is empty; `bookFactory` uses random FK ids 1..10 (flaky) | `database/factories/BookIssueFactory.php`, `bookFactory.php:24-27` | Medium | Real definitions / explicit relations | laravel-testing (factory-*) |
| TEST-04 | No CI pipeline | repo | Low | GitHub Actions running `phpunit` | laravel-testing |

The grep-based scanner of the `security-audit` skill (`skills/run-security-skill.sh`, raw output in `docs/audit-raw/security_before.txt`) reported **0 errors and 3 warnings** (strict_types, vulnerable dependencies, security headers). It found **none** of the Laravel-specific issues above. Those came from the agent applying the Laravel skills' rules to the code, which is why both kinds of skill were used.

---

## Part 2 – Validation (Task 4)

Method: the rules `audit-candidate-gate`, `audit-verdicts-severity` and `audit-prove-with-tests` from the `laravel-owasp-security` skill.

- A candidate is **Confirmed** only when an actor, an input, a missing control, a crossed boundary and a concrete result can be named, **and** it is proven: a PHPUnit test written *before* the fix fails on the original code, or a real measurement shows it.
- Test run on the original code: `docs/audit-raw/phpunit_before.txt`, with **28 tests and 18 failures**.

An important fact for the security verdicts: the app has **one role**. Every logged-in user is a librarian or admin, and there is no self-registration (`routes/web.php` only has login).

### 2.1 Verdict for every finding

| ID | Verdict | Validated severity | Evidence (original code) | Real cause → impact |
|----|---------|-------------------|--------------------------|---------------------|
| SEC-01 | **Confirmed** | Medium | Source trace and test `StudentDataTest::test_student_modal_builds_dom_with_text_not_html` ✘ | Student fields are concatenated into an HTML string. A student named `<img src=x onerror=…>` runs script in the session of every librarian who clicks "View". Medium, not High: only staff can create students. |
| SEC-02 | **Confirmed** | Medium (High if SEC-09 applies in prod) | `AuthenticationTest::test_login_is_throttled_after_five_failed_attempts` ✘: the 6th try with the right password logged in | Unlimited password guessing by a guest against the login form. |
| SEC-03 | **False positive** | – | `AuthenticationTest::test_session_id_is_regenerated_on_login` ✔ **passed on the original code** | Laravel's `SessionGuard::login()` already calls `session()->migrate(true)`, so the id *is* rotated. The skill pattern-matched the missing explicit call. An explicit `regenerate()` was kept as a convention; it changes nothing security-wise. |
| SEC-04 | **Confirmed** | Low | `AuthenticationTest::test_new_password_must_be_at_least_8_characters` ✘ | A password like `1` was accepted. |
| SEC-05 | **False positive as a vulnerability → Hardening** | – | Every `create()` receives `$request->validated()`, and every update assigns fields one by one | No write path passes raw input, so nothing is exploitable today. Fixed anyway as hardening (`MassAssignmentTest` ✘ → ✔). |
| SEC-06 | **False positive (for this app) → Hardening** | – | Single role; every route is inside `auth`; no lower-trust actor exists | No boundary is crossed, which is what the candidate-gate rule calls "not a finding". It becomes a real issue only if roles such as student accounts are added. |
| SEC-07 | **Confirmed – functional bug, not a security boundary** | Medium (correctness) | `StudentDataTest::test_show_returns_the_requested_student` ✘ (returned "First Student"); `…_unknown_student_is_404_not_500` ✘ (500, "Call to a member function first() on null") | `find($id)->first()` runs a *new* query and returns row 1, so the modal always shows the wrong student. Every librarian may see every student, so this is not an IDOR. |
| SEC-08 | **Confirmed (supply chain), partly reachable** | High | `docs/audit-raw/composer_audit_before.txt` | Laravel 8 is end-of-life, so the fixes need Laravel ≥ 10. The **critical** advisory (TokenGuard bypass) is **not reachable**: `config/auth.php` uses only `session` guards. **livewire 2.12.6** (RCE advisory) is installed but **never used**, so it was removed. |
| SEC-09 | **Needs validation** | – | Missing fact: whether production was seeded with `db:seed` | If it was, `tauseedzaman/password` works for anyone. Check: try the login on the production host with permission, or check the deploy script. |
| SEC-10 | **Needs validation** | – | Missing fact: the production `.env` | `.env.example` is a template; only the real `.env` matters. |
| SEC-11 | **Needs validation / Hardening** | – | Headers may be set by Nginx or Apache | Check the response headers of the deployed site. |
| SEC-12 | **Rejected** | – | – | A coding-style item, not a vulnerability. |
| SEC-13 | **False positive** | – | Eloquent binds the value as a PDO parameter; the `month` input is validated | No SQL injection. The real problem is performance (PERF-04). |
| SEC-14 | **Rejected (control present)** | – | `VerifyCsrfToken` is in the `web` group, `$except = []`, and all 25 forms have `@csrf` | Covered. |
| PERF-01 | **Confirmed** | High | `QueryCountTest` ✘ ("books: 11 queries with few rows, 17 with more rows"); measured 17 queries per page | One extra query per relation per row. |
| PERF-02 | **Confirmed** | High | Measured 12 queries on a 5-row page | Same cause. |
| PERF-03 | **Confirmed** | **Critical** | Measurement: **the page crashed with "Allowed memory size of 134217728 bytes exhausted"** with 3,000 loans; `BookIssueTest::test_not_returned_report_excludes_returned_books` ✘ | Loads every loan ever made plus 2 lazy queries per row. The report is unusable on a real library, and it is also wrong (CR-10). |
| PERF-04 | **Confirmed** | High | Measured **1,027 queries / 330 ms / 74 MB** for one month | N+1 over ~510 rows, plus a full scan from `LIKE`. |
| PERF-05 | **Confirmed – functional** | Medium | On SQLite the original query returned **0 rows** for a day that has loans (`'2026-06-15 00:00:00' = '2026-06-15'` is false in SQLite; MySQL happens to coerce it) | The result depends on the DB engine. The N+1 is latent: it was hidden because 0 rows were returned. |
| PERF-06 | **Confirmed** | Low | Measured 6 queries / 3.18 ms | Six round-trips. |
| PERF-07 | **Confirmed (hardening)** | Low | – | Prevents N+1 from coming back. |
| PERF-08 | **Rejected (YAGNI)** | – | After PERF-06 the dashboard is 1 query in about 2 ms | A cache adds invalidation on every CRUD action for no measurable gain. |
| DB-01 | **Confirmed** | Medium | `IndexesTest` ✘ ("array does not contain 'issue_status'") | Report filters do a full table scan. |
| DB-02 | **Confirmed** | High | `BookIssueTest::test_an_already_issued_book_cannot_be_issued_again` ✘ (the second issue succeeded); `…unknown_student_or_book…` ✘ | One physical copy is lent to two students and the stock status becomes inconsistent; an unknown id gives an FK 500. |
| DB-03 | **Confirmed** | High | `RobustnessTest::test_deleting_a_book_with_history_is_refused_gracefully` ✘ ("FOREIGN KEY constraint failed", HTTP 500) | A crash; or, for authors and publishers, silent loss of their books through cascade. |
| DB-04 | **Confirmed** | Low | `RobustnessTest::test_settings_must_be_positive_integers` ✘ | `return_days=abc` is stored, and later `strtotime("+abc days")` breaks every issue. |
| DB-05 | **Confirmed** | Low | Source | Minor inefficiency; also a 500 when the id is missing. |
| CR-01 | **Confirmed** | Medium | `RobustnessTest::test_actions_on_missing_records_return_404` ✘ ("Attempt to assign property "name" on null", 500) | Any stale link or double-click on delete shows an error page. |
| CR-02 | **Confirmed** | Medium | `RobustnessTest::test_author_can_be_saved_without_changing_its_name` ✘ | Editing an author, category or publisher fails with "name has already been taken". |
| CR-03 | **Confirmed** | High (money) | `test_no_fine_when_book_is_not_overdue` ✘ (**fine 50 instead of 0**); `test_fine_is_days_overdue_times_daily_fine` ✘ (15 instead of 20) | Students are charged a fine before the due date. |
| CR-04 | **Confirmed** | Medium | `RobustnessTest::test_book_requires_existing_foreign_keys` ✘ | Invalid ids reach the DB and cause 500s. |
| CR-05 | **False positive** | – | `book/edit.blade.php:46` posts `name="author_id"` and `BookController@update` reads `$request->author_id` | Consistent end-to-end; the author is saved. Only the `@error('auther_id')` label in the edit view is mismatched (cosmetic). |
| CR-06 | **Confirmed** | Low | Source | Two copies drift apart (the unrouted one had no `different:` rule). |
| CR-07 | **Confirmed** | Medium | Source | The "View student" button does nothing on any host other than `127.0.0.1:8000`, including Codespaces. |
| CR-08 | **Confirmed** | Low | Source | The URL becomes `/student/edit/5>`; it only works on MySQL because of loose casting. |
| CR-09 | **Confirmed** | Low | Source | Overdue rows are not highlighted correctly. |
| CR-10 | **Confirmed** | High | `test_not_returned_report_excludes_returned_books` ✘ | The report lists returned books as "not returned". |
| CR-11 | **Confirmed – deferred** | Low | – | Recommendation only (KISS for an app of this size). |
| CR-12 | **Confirmed – deferred** | Low | – | Renaming classes touches every file; left out to avoid unrelated churn. |
| TEST-01..03 | **Confirmed** | High / Medium | Only Example tests existed; the factory was empty | Fixed by commit `test:` (28 tests). |
| TEST-04 | **Confirmed – deferred** | Low | – | Recommendation. |

**Summary of validation:** 43 candidates were checked:

- **32 confirmed.** Of these, 4 are security issues (SEC-01, SEC-02, SEC-04, SEC-08); the rest are performance, database, correctness and testing issues.
- **5 false positives:** SEC-03, SEC-05 (vulnerability claim), SEC-06, SEC-13, CR-05.
- **3 rejected:** SEC-12, SEC-14, PERF-08.
- **3 need validation**, because the deciding fact is outside the repository: SEC-09, SEC-10, SEC-11.

### 2.2 Priority (what to fix first)

Order: impact on users or data × how easy it is to reach × cost to fix.

1. **PERF-03 + CR-10**: the not-returned report crashes and is wrong. Core feature, any librarian, cheap fix.
2. **CR-03**: wrong fines (money).
3. **DB-02**: double-issue of the same copy (data integrity).
4. **SEC-01**: stored XSS in the student modal.
5. **SEC-02 (+ SEC-04)**: brute force on the only login.
6. **SEC-08**: remove the unused vulnerable package now; plan the Laravel 8 → 11/12 upgrade.
7. **PERF-01/02/04 + DB-01**: N+1 and indexes on every list and report.
8. **CR-01, CR-02, DB-03, CR-04, DB-04**: 500 errors and validation.
9. **SEC-07, CR-07, CR-08, CR-09**: student modal and UI correctness.
10. Hardening: SEC-05, PERF-06, PERF-07. Deferred: CR-11, CR-12, TEST-04, and the "needs validation" items.

The fixes and the before/after measurements are in [`IMPROVEMENTS.md`](IMPROVEMENTS.md).
