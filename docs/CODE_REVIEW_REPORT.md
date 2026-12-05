# Code Review Report

**Skills used:** `laravel-best-practices` (AsyrafHussin: controllers, Form Requests, Eloquent, mass assignment, validation) and `clean-code-principles` (AsyrafHussin: SOLID, DRY, KISS, YAGNI, fail-fast).

## Findings

| ID | Issue | File & Line (original) | Severity | Suggested solution | Verdict | Status |
|----|-------|------------------------|----------|--------------------|---------|--------|
| CR-03 | Fine computed from the **absolute** date difference, so a fine is charged before the due date | `app/Http/Controllers/BookIssueController.php:74-77` | **High** | `max(0, days overdue) × fine` | Confirmed: fine was **50 instead of 0**; 15 instead of 20 | **Fixed** `e76defa` |
| CR-10 | "Not returned" report lists returned loans | `ReportsController.php:45` | **High** | Filter `issue_status='N'` | Confirmed (test) | **Fixed** `862fd24` |
| CR-01 | `find()` without a null check, so a 500 for missing ids (13 places) | `BookController.php:81,98`; `BookIssueController.php:94,98,112`; `StudentController.php:54,79,100`; `AutherController.php:67`; `CategoryController.php:68,82`; `PublisherController.php:67,81` | Medium | `findOrFail` (fail fast → 404) | Confirmed ("Attempt to assign property on null") | **Fixed** `df4b75a`, `e76defa`, `933a618` |
| CR-02 | `unique:authers,name,except,id` ignores the row whose id is the string "except", so an unchanged name fails on update | `Store/Update{auther,category,publisher}Request.php:27` | Medium | `Rule::unique()->ignore($this->route('id'))` | Confirmed (test) | **Fixed** `df4b75a` |
| CR-04 | No `exists:` on FKs; age, gender and settings untyped | `StorebookRequest.php:27-30`, `Store/UpdatestudentRequest.php`, `UpdatesettingsRequest.php` | Medium | Typed rules | Confirmed (tests) | **Fixed** `df4b75a` |
| CR-07 | AJAX URL hard-coded to `http://127.0.0.1:8000/student/show/` | `resources/views/student/index.blade.php:76` | Medium | `{{ url('/student/show') }}` | Confirmed: the button is dead on any other host | **Fixed** `933a618` |
| CR-06 | `changePassword` duplicated in `LoginController` (unrouted) and `dashboardController` | `LoginController.php:44-60`, `dashboardController.php:95-111` | Low | Keep one (DRY) | Confirmed | **Fixed** `a4384d6` |
| CR-08 | Stray `>` in `data-sid` and in the Edit `href` | `student/index.blade.php:36,40` | Low | Remove | Confirmed | **Fixed** `933a618` |
| CR-09 | Overdue highlight compares `'2026-12-05'` with `'05-12-2026'` as strings | `book/issueBooks.blade.php:30` | Low | `$issue->return_date->lt(today())` | Confirmed | **Fixed** `e76defa` |
| CR-05 | `author_id` (update) vs `auther_id` (store) | `UpdatebookRequest.php:29` | – | – | **False positive**: the edit form, request and controller all use `author_id` consistently | Comment added |
| SEC-05 | `$guarded = []` | `app/Models/*.php` | Low | `$fillable` | Hardening | **Done** `1ea1c7d` |
| PERF-06 | Six COUNT round-trips | `dashboardController.php:19-26` | Low | One query | Confirmed | **Fixed** `1e626f1` |
| CR-11 | Business rules (fine, stock status) inside controllers (SRP) | `BookIssueController.php` | Low | `IssueBookAction` / `FineCalculator` service | Confirmed | **Deferred**: KISS at this size; the fine rule is now one clear block and covered by 2 tests |
| CR-12 | Naming and dead code: lowercase model and controller classes, "auther" typo, `TestController` + `test` model, `delete-student.php` AJAX (no such file), `use SebastianBergmann\…\Dashboard` in `routes/web.php` | various | Low | Rename / delete | Confirmed | **Deferred**: renaming touches almost every file and route; left out to keep the diff focused |

## Laravel best-practice checklist

| Rule (skill) | Original | Now |
|--------------|----------|-----|
| Form Requests for validation (`controller-form-requests`) | Present, but rules were weak or wrong | Typed, `exists:`, `Rule::unique()->ignore()` |
| Mass-assignment protection (`sec-mass-assignment`) | `$guarded = []` | `$fillable` on 7 models |
| Eager loading (`eloquent-eager-loading`) | None | All list pages and reports, plus `preventLazyLoading` in non-production |
| Fail fast (`core-fail-fast`) | `find()` then null dereference | `findOrFail` / `firstOrFail` |
| Transactions for multi-step writes | None | Issue, return and delete of loans |
| Hashing via the facade | `bcrypt()` / `password_verify()` | `Hash::make` / `Hash::check` |
| Resource controllers + route model binding (`controller-resource-controllers`) | Custom `POST /x/delete/{id}` routes | Unchanged (would change every URL); recommendation |

## SOLID / architecture summary

- **SRP:** controllers are thin except `BookIssueController`, which holds the loan rules. That is acceptable at this size and the first candidate for an action class.
- **DRY:** the duplicated password logic was removed. The fine formula previously lived in the controller and, differently, in `report/notReturned.blade.php:34-41`; extracting it is the next refactor.
- **KISS / YAGNI:** caching was deliberately *not* added (see PERF-08).
