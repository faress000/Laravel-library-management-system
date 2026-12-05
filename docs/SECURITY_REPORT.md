# Security Report

**Skills used:** `security-audit` (lufox-digital: OWASP, CWE Top 25, scanner script plus `composer audit`) and `laravel-owasp-security` (AsyrafHussin: OWASP Top 10:2025 audit method with candidate gate, verdicts and prove-with-tests).
**Scope:** SQLi, XSS, CSRF, authentication, authorization, mass assignment, dependencies, configuration.
**Validation details** for every row: [`AUDIT_FINDINGS.md`](AUDIT_FINDINGS.md) §2.

The app has **one role** (librarian/admin) and no self-registration. Every finding was judged against that trust model, with guests as the only lower-trust actor.

## Findings

| ID | Issue | File & Line (original) | Severity | Suggested solution | Verdict | Status |
|----|-------|------------------------|----------|--------------------|---------|--------|
| SEC-01 | Stored DOM XSS: student fields concatenated into `.html()` in the "View" modal | `resources/views/student/index.blade.php:79-80` | **Medium** | Build the rows with `.text()` | Confirmed (test ✘→✔) | **Fixed** `933a618` |
| SEC-02 | No brute-force protection on login | `app/Http/Controllers/auth/LoginController.php:12-24` | **Medium** (High if default creds exist in prod) | `RateLimiter`: 5 tries per username+IP, then a 60 s lock-out | Confirmed (test ✘→✔) | **Fixed** `a4384d6` |
| SEC-04 | No password length rule on change-password | `app/Http/Controllers/dashboardController.php:97-100` | **Low** | `min:8`, `different:c_password`, `Hash::check` | Confirmed (test ✘→✔) | **Fixed** `a4384d6` |
| SEC-08 | Vulnerable dependencies: 85 advisories in 16 packages; `livewire/livewire` 2.12.6 (RCE advisory) installed but unused | `composer.lock` | **High** | Remove unused packages now; upgrade Laravel 8 → 11/12 | Confirmed | **Partly fixed** `579985c` (livewire removed → 84 advisories in 15 packages). Framework upgrade = recommendation |
| SEC-07 | `student/show/{id}` always returned the first student, and a 500 for unknown ids | `app/Http/Controllers/StudentController.php:54-55` | Medium (correctness, not a boundary) | `findOrFail($id)` + explicit columns | Confirmed (test ✘→✔) | **Fixed** `933a618` |
| SEC-05 | `$guarded = []` on every model | `app/Models/*.php` | – | Explicit `$fillable` | False positive as a vulnerability → Hardening | **Done** `1ea1c7d` |
| SEC-03 | Session not regenerated on login | `LoginController.php:19` | – | `session()->regenerate()` | **False positive**: Laravel's `SessionGuard` already migrates the session (test passed on the original code) | Explicit call kept as a convention |
| SEC-06 | No policies; `authorize()` returns true | `app/Http/Requests/*.php` | – | Policies when roles exist | **False positive** for a single-role app → Hardening | Recommendation |
| SEC-13 | `LIKE` with request input looked like SQLi | `ReportsController.php:38` | – | – | **False positive** (PDO binding) | Rewritten anyway for performance |
| SEC-14 | CSRF on state changes | `routes/web.php` | – | – | **Rejected**: `VerifyCsrfToken` is active and all forms have `@csrf` | – |
| SEC-09 | Default seeded user `tauseedzaman` / `password` | `database/factories/UserFactory.php:18-20` | – | Seed only locally; force a password change | **Needs validation** (was production seeded?) | Open |
| SEC-10 | `APP_DEBUG=true` | `.env.example:4` | – | `false` in production | **Needs validation** (real `.env`) | Open |
| SEC-11 | No security headers | app-wide | – | Headers middleware or web server | **Needs validation** (may be set by the web server) | Open |
| SEC-12 | 0% `strict_types` | app-wide | – | – | Rejected (style) | – |

### Notes on the confirmed issues

**SEC-01: XSS.** Blade `{{ }}` escapes the table correctly, which is why the grep scanner reported "no XSS". The bug was in the inline jQuery: `form = "<tr>…" + student['name'] + "…"` followed by `$("#modal-form table").html(form)`. A student called `<img src=x onerror=alert(document.cookie)>` runs script in the session of any librarian who opens the modal. The fix builds every cell with `$("<td>").text(...)`, so nothing from the DB is parsed as HTML.

**SEC-02: brute force.** Before the fix, five wrong passwords followed by the right one still logged in, so guessing was unlimited. After the fix, the same test is blocked with "Too many login attempts".

**SEC-08: dependencies.** Laravel 8 reached end-of-life, and most advisories (laravel/framework, symfony/*, guzzle) are fixed only in versions that need Laravel ≥ 10. That is a major upgrade and outside this task. The one **critical** advisory (TokenGuard authentication bypass) needs a `token` guard; `config/auth.php` only uses `session`, so it is **not reachable** here. `livewire/livewire` was never used: no component, no `@livewire`, no route usage. It was removed and all 28 tests still pass (`docs/audit-raw/phpunit_final.txt`).

## Security metrics (real)

| Metric | Before | After |
|--------|--------|-------|
| Confirmed security findings open | 4 (SEC-01, 02, 04, 08) | 1, partly (SEC-08: framework upgrade) |
| Security tests failing (`tests/Feature/Security`) | 6 of 9 | 0 of 9 |
| `composer audit` advisories / packages | 85 / 16 | 84 / 15 |
| `security-audit` scanner errors / warnings | 0 / 3 | 0 / 3 (strict_types, deps, headers: all explained above) |

Raw outputs: `docs/audit-raw/security_before.txt`, `security_after.txt`, `composer_audit_before.txt`, `composer_audit_after.txt`.

No security or stress test was run against any real server. Everything ran in the project's own GitHub Codespace on a local SQLite file.
