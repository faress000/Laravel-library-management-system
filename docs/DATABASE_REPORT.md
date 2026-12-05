# Database Report

**Skills used:** `laravel-database-optimization` (AsyrafHussin): N+1, indexing, Eloquent queries, transactions and locks. Also `performance-eager-loading` (jpcaparas).

## Schema overview (original)

The tables are `authers`, `categories`, `publishers`, `books`, `students`, `book_issues`, `settings` and `users`.

- `books` has three foreign keys: `category_id` (RESTRICT), `auther_id` (CASCADE) and `publisher_id` (CASCADE).
- `book_issues` has two: `student_id` (CASCADE) and `book_id` (RESTRICT).
- No secondary indexes existed apart from the FK and primary keys.

## Findings

| ID | Issue | File & Line (original) | Severity | Suggested solution | Verdict / evidence | Status |
|----|-------|------------------------|----------|--------------------|--------------------|--------|
| DB-02 | Issuing a book has no availability check, no transaction and no lock, so the same copy can be issued twice; no `exists:` rules on `student_id` / `book_id` | `app/Http/Controllers/BookIssueController.php:47-62`, `app/Http/Requests/Storebook_issueRequest.php:27-28` | **High** | `exists:` rules + `DB::transaction` + `lockForUpdate()` + status check | Confirmed: `test_an_already_issued_book_cannot_be_issued_again` ✘ (second issue succeeded) | **Fixed** `e76defa` |
| DB-03 | Deleting a book with loan history, or a category with books, gives an FK violation (HTTP 500). Deleting an author or publisher **cascades and silently deletes their books** | `BookController.php:98`, `CategoryController.php:82`, `AutherController.php:81`, `PublisherController.php:81`; migrations `..._create_books_table.php:19-21`, `..._create_book_issues_table.php:19` | **High** | Check for dependants and refuse with a message | Confirmed: `test_deleting_a_book_with_history_is_refused_gracefully` ✘ ("FOREIGN KEY constraint failed") | **Fixed** `df4b75a` |
| DB-01 | No index on `book_issues.issue_status`, `book_issues.issue_date` or `books.status`, which are the report and issue-form filters | `..._create_book_issues_table.php:20-22`, `..._create_books_table.php:22` | Medium | New migration: `(issue_status, created_at)`, `(issue_date)`, `books(status)` | Confirmed: `IndexesTest` ✘ | **Fixed** `607af64` |
| PERF-04 / PERF-05 | `LIKE '%2026-06%'` on a timestamp (non-sargable), and `=` between a timestamp and a date string (0 rows on SQLite) | `ReportsController.php:25,38` | Medium | Half-open ranges with `whereBetween` | Confirmed (measurements) | **Fixed** `607af64` |
| PERF-01..03 | N+1 on lists and reports | see PERFORMANCE_REPORT | High | `with()` | Confirmed: `QueryCountTest` ✘ | **Fixed** `862fd24` |
| CR-10 | Not-returned report has no `issue_status` filter, so returned loans are shown | `ReportsController.php:45` | High | `where('issue_status','N')` | Confirmed: test ✘ | **Fixed** `862fd24` |
| DB-04 | `settings.return_days` and `settings.fine` are `string` columns, only `required` | `..._create_settings_table.php:18-19` | Low | Integer validation now; integer column later | Confirmed: test ✘ | **Validation fixed** `df4b75a`; column type change = recommendation |
| DB-05 | `where('id',$id)->get()->first()` | `BookIssueController.php:73` | Low | `findOrFail` | Confirmed | **Fixed** `e76defa` |

## Evidence: query counts (real, from `QueryCountTest` and `scripts/perf/measure.php`)

| Query pattern | Before | After |
|---------------|--------|-------|
| Books list, 5 rows → 15 rows in the DB (test) | 11 → 17 queries (grows with rows) | constant |
| Books list (perf dataset) | 17 | 5 |
| Monthly report (~510 rows) | 1,027 | 3 |
| Not-returned report (3,000 loans) | out of memory | 3 |

## Index migration

`database/migrations/2026_12_05_000001_add_indexes_to_books_and_book_issues.php`, reversible with `down()`:

```php
$table->index(['issue_status', 'created_at'], 'book_issues_status_created_idx'); // not-returned report: WHERE issue_status ORDER BY created_at
$table->index('issue_date', 'book_issues_issue_date_idx');                       // date & month reports (range)
$table->index('status', 'books_status_idx');                                      // issue form: available books
```

The reports were rewritten as ranges (`issue_date BETWEEN start AND end`) so the `issue_date` index can be used. The old `LIKE '%…%'` and string equality could not use it.

## Transaction for issuing a book

```php
DB::transaction(function () use ($request, $returnDays) {
    $book = book::whereKey($request->book_id)->lockForUpdate()->firstOrFail();
    if ($book->status !== 'Y') {
        throw ValidationException::withMessages(['book_id' => 'This book is already issued.']);
    }
    book_issue::create([...]);
    $book->update(['status' => 'N']);
});
```

`lockForUpdate` uses `SELECT … FOR UPDATE` on MySQL; SQLite locks the database for the transaction. Return and delete of a loan are also wrapped in transactions, and deleting an open loan sets the book back to available.

## Recommendations (not done)

- Change `settings.return_days` and `settings.fine` to `unsignedInteger`. This needs `doctrine/dbal` on Laravel 8.
- Use soft deletes for books, students and authors so history is kept, instead of refusing the delete.
- Use a real `copies` / `available_copies` count instead of the single `status` flag on a book.
