# Performance Report

**Skills used:** `performance-eager-loading` and `performance-caching` (jpcaparas/superpowers-laravel), plus `laravel-database-optimization` (AsyrafHussin).
**Scope:** response time, number of queries, memory, caching.

## How it was measured (real runs)

- Script: `scripts/perf/measure.php`. It runs in the project's GitHub Codespace on PHP 8.4.27 with SQLite, **never against a real server**.
- Deterministic dataset (`mt_srand(42)`): 50 authors, 20 categories, 20 publishers, **1,000 books, 500 students, 3,000 loans** (40% not returned).
- Each page runs in its **own PHP process**, through the real HTTP kernel and middleware, as a logged-in user. There is 1 warm-up request, then 15 timed requests. Reported values:
  - query count, via `DB::listen`
  - median and p90 time
  - peak memory, via `memory_get_peak_usage(true)`
  - HTML size
- "Before" = commit `44afbf0` (original app code). "After" = commit `586ba55`, which has the same application code as `1e626f1` (hashes changed when the audit-docs commit was placed before the fixes).
- Raw JSON: `docs/perf/before.json`, `docs/perf/after.json`.

## Findings

| ID | Issue | File & Line (original) | Severity | Suggested solution | Status |
|----|-------|------------------------|----------|--------------------|--------|
| PERF-03 | "Not returned" report loads **every** loan, with no filter or limit, plus N+1 | `app/Http/Controllers/ReportsController.php:45`, `resources/views/report/notReturned.blade.php:28-31` | **Critical** | SQL filter `issue_status='N'` + `with()` | **Fixed** `862fd24` |
| PERF-04 | Monthly report: N+1 + `LIKE '%..%'` on a timestamp | `ReportsController.php:38`, `report/monthWise.blade.php:37-40` | High | `with()` + `whereBetween` on the month | **Fixed** `862fd24`, `607af64` |
| PERF-01 | N+1 on books list | `BookController.php:23`, `book/index.blade.php:33-35` | High | `with(['category','auther','publisher'])` | **Fixed** `862fd24` |
| PERF-02 | N+1 on issued books list | `BookIssueController.php:24`, `book/issueBooks.blade.php:32-35` | High | `with(['student','book'])` | **Fixed** `862fd24` |
| PERF-05 | Date report: `=` between a timestamp and a date (0 rows on SQLite), latent N+1 | `ReportsController.php:25` | Medium | Day range + `with()` | **Fixed** `862fd24`, `607af64` |
| PERF-06 | Dashboard: 6 separate COUNT queries | `dashboardController.php:19-26` | Low | One query with sub-selects | **Fixed** `1e626f1` |
| PERF-07 | No guard against new N+1 | `AppServiceProvider.php:24` | Low | `Model::preventLazyLoading(!production)` | **Fixed** `862fd24` |
| PERF-08 | Cache dashboard counters (`performance-caching` suggestion) | `dashboardController.php` | – | – | **Rejected**: after PERF-06 it costs 1 query in ~2 ms; a cache would add invalidation to every CRUD action |

## Results

![before vs after](images/before_after.png)

| Page | Queries before → after | Median ms before → after | p90 ms before → after | Peak memory MB before → after |
|------|------------------------|--------------------------|-----------------------|-------------------------------|
| `GET /dashboard` | 6 → **1** | 3.18 → **2.18** | 6.75 → 2.38 | 22 → 22 |
| `GET /books` (5 per page) | 17 → **5** | 8.06 → **5.50** | 8.40 → 5.72 | 22 → 22 |
| `GET /book_issue` (5 per page) | 12 → **4** | 7.64 → **5.93** | 14.68 → 6.32 | 22 → 22 |
| `GET /students` (control, unchanged) | 2 → 2 | 4.01 → 4.04 | 4.23 → 4.30 | 22 → 22 |
| `GET /reports/not-returned` | **crashed**: "Allowed memory size of 134217728 bytes exhausted" → **3** | – → 290.24 | – → 351.14 | > 128 (fatal) → 96 |
| `POST /reports/monthly-Wise` (June 2026, ~510 loans) | **1027 → 3** | **330.22 → 96.09** (−71%) | 374.32 → 104.44 | 74 → 58 |
| `POST /reports/Date-Wise` | 1 → 3 | 2.84 → 7.25 | 3.07 → 7.84 | 22 → 24 |

How to read it:

- **Students** is a control page that was not changed (2 → 2 queries, about 4 ms both times). This shows the measurement is stable.
- **Date-Wise looks slower, but that is a correctness fix, not a regression.** The original query returned **0 rows** on SQLite: HTML 5.3 KB before, 13.9 KB after with the real loans of that day. That is why it had 1 query. Now it returns the rows with a constant 3 queries.
- **Not-returned** now works, but it is still the heaviest page: about 1,200 open loans render a 719 KB HTML page in 290 ms and 96 MB. The next step (not done, because it changes the report's UX) is pagination or `chunk()` streaming, following the `data-avoid-unbounded` rule.

## Remaining recommendations

1. Paginate the not-returned and monthly reports, or export them as CSV.
2. Select only the columns the views use, following the `performance-select-columns` idea.
3. After a framework upgrade, enable `Model::shouldBeStrict()`.
