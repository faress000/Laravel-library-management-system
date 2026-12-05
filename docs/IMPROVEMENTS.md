# Improvements (Task 5): fixes and real before/after measurements

Every fix was made by the AI agent (Claude Code) **after** the read-only audit, as **one commit per fix**, following the rules of the skill named in each commit message. After the fixes, the same skills, tests and measurements were run again.

## 1. Fixes (10 commits, all on `main`)

| # | Commit | Fix | Findings closed | Skill(s) followed |
|---|--------|-----|-----------------|-------------------|
| 1 | `862fd24` | Eager loading on every list and report; not-returned report filtered in SQL; `preventLazyLoading` | PERF-01/02/03/07, CR-10 | performance-eager-loading, laravel-database-optimization |
| 2 | `607af64` | Index migration; month and date reports as index-friendly ranges | DB-01, PERF-04/05 | laravel-database-optimization |
| 3 | `a4384d6` | Login throttling (5 tries per username+IP); explicit session regenerate; password `min:8`; removed duplicate method | SEC-02, SEC-04, CR-06 (SEC-03 false positive) | laravel-owasp-security, clean-code-principles |
| 4 | `933a618` | Student "View": correct record, 404, XSS-safe `.text()` rendering, no hard-coded host, stray `>` | SEC-01, SEC-07, CR-07, CR-08 | laravel-owasp-security, security-audit |
| 5 | `e76defa` | Issue a book atomically (transaction + `lockForUpdate`), refuse issued copies, `exists:` rules, correct fine, overdue highlight | DB-02, CR-03, CR-09, DB-05 | laravel-database-optimization, laravel-best-practices |
| 6 | `df4b75a` | `findOrFail` everywhere, fixed unique rules, typed validation, safe deletes with a message | CR-01, CR-02, CR-04, DB-03, DB-04 | laravel-best-practices, clean-code-principles |
| 7 | `1ea1c7d` | `$fillable` instead of `$guarded = []` | SEC-05 (hardening) | laravel-best-practices |
| 8 | `1e626f1` | Dashboard: 1 query instead of 6 | PERF-06 | performance-caching / laravel-database-optimization |
| 9 | `579985c` | Removed unused `livewire/livewire` 2.12.6 (RCE advisory) | SEC-08 (part) | security-audit (`composer audit`) |
| – | `44afbf0` | Test suite (written *before* the fixes) + perf script | TEST-01/02/03 | laravel-testing |

**26 confirmed findings are fixed in the application code** (plus 3 testing findings and part of SEC-08), well above the required 5. Every fix is covered by a test that failed before the fix and passes after it.

## 2. Re-running the skills after the fixes

| Skill / tool | Before (original code) | After (fixed code) | Raw output |
|--------------|------------------------|--------------------|------------|
| `laravel-testing` suite (28 tests) | **18 failures** | **0 failures** (123 assertions) | `docs/audit-raw/phpunit_before.txt` / `phpunit_after.txt`, `phpunit_final.txt` |
| `security-audit` scanner | 0 errors, 3 warnings | 0 errors, 3 warnings (same: strict_types, deps, headers) | `security_before.txt` / `security_after.txt` |
| `composer audit` (inside security-audit) | 85 advisories, 16 packages | 84 advisories, 15 packages | `composer_audit_before.txt` / `composer_audit_after.txt` |
| Confirmed security findings open (`laravel-owasp-security` verdicts) | 4 | 1, partly (framework upgrade) | `SECURITY_REPORT.md` |
| N+1 guard (`QueryCountTest`) | ✘ (11 → 17 queries as rows grow) | ✔ constant | junit XMLs |
| Index check (`IndexesTest`) | ✘ | ✔ | junit XMLs |

## 3. Performance: real measurements

Setup: GitHub Codespace, PHP 8.4.27, SQLite, deterministic dataset of 1,000 books, 500 students and 3,000 loans. Each page runs in its own process, with 1 warm-up and 15 timed requests through the full HTTP kernel. Script: `scripts/perf/measure.php`. Raw JSON: `docs/perf/before.json` and `docs/perf/after.json`.

![before vs after](images/before_after.png)

| Page | Queries | Median response (ms) | Peak memory (MB) |
|------|---------|----------------------|------------------|
| Dashboard | 6 → **1** (−83%) | 3.18 → **2.18** (−31%) | 22 → 22 |
| Books list | 17 → **5** (−71%) | 8.06 → **5.50** (−32%) | 22 → 22 |
| Issued books list | 12 → **4** (−67%) | 7.64 → **5.93** (−22%) | 22 → 22 |
| Not-returned report | **crash: memory exhausted (>128 MB)** → **3** | – → 290 | >128 → **96** |
| Monthly report | **1027 → 3** (−99.7%) | **330 → 96** (−71%) | 74 → **58** (−22%) |
| Students list (unchanged control) | 2 → 2 | 4.01 → 4.04 | 22 → 22 |
| Date report | 1 → 3* | 2.84 → 7.25* | 22 → 24 |

\* **Date report:** the original query returned **0 rows** on SQLite because it compared a timestamp with a date string. The higher numbers after the fix are the cost of actually returning that day's loans, with a constant 3 queries. It is a correctness fix, not a slowdown.

## 4. Functional bugs fixed (found while validating, proven by tests)

- Fines were charged **before** the due date: 50 instead of 0 in the test.
- The same book could be issued to two students.
- "Not returned" listed returned books, and crashed on a realistic data size.
- Editing an author, category or publisher without renaming it failed validation.
- "View student" showed the first student for every row, and was broken on any host other than `127.0.0.1:8000`.
- Stale links and double deletes gave HTTP 500 instead of 404.

## 5. What is still open (honest list)

| Item | Why not done |
|------|--------------|
| Laravel 8 → 11/12 upgrade (84 advisories) | A major upgrade outside the scope of the audit task. The critical one is not reachable (no token guard). |
| Paginating the not-returned and monthly reports | Changes the report UX; the page now works (3 queries) but renders about 1,200 rows. |
| Roles and policies | Only needed when a second role exists (SEC-06 was a false positive). |
| Default seeded credentials, `APP_DEBUG`, security headers | Need the production environment to validate. |
| Renaming lowercase classes, removing dead code, service class for loans | Large, unrelated churn; recommended in CODE_REVIEW_REPORT. |
| CI workflow | Recommended in TESTING_REPORT. |
