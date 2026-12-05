# Agent Skills used in this audit

The skills themselves live in `.claude/skills/` (the folder Claude Code loads).
All of them are **ready-made, third-party, open-source skills** downloaded from
GitHub — none were written for this project. Each `SKILL.md` and every script
was read before use (see "Review notes").

| # | Skill (folder) | Area | Source repo @ commit | License |
|---|----------------|------|----------------------|---------|
| 1 | `security-audit` | Security (OWASP, CWE, SQLi/XSS/CSRF, deps) – has a grep-based scanner script | [lufox-digital/security-audit-skill](https://github.com/lufox-digital/security-audit-skill) @ `2381d06` | MIT + CC-BY-SA-4.0 |
| 2 | `laravel-owasp-security` | Security – Laravel OWASP Top 10:2025 audit method (candidate gate, verdicts, prove-with-tests) | [AsyrafHussin/agent-skills](https://github.com/AsyrafHussin/agent-skills) @ `dfb77aa` | MIT |
| 3 | `laravel-database-optimization` | Database – N+1, indexing, Eloquent queries, transactions/locks | AsyrafHussin/agent-skills @ `dfb77aa` | MIT |
| 4 | `performance-eager-loading` | Performance – N+1 prevention, `preventLazyLoading` | [jpcaparas/superpowers-laravel](https://github.com/jpcaparas/superpowers-laravel) @ `c5198b1` | MIT |
| 5 | `performance-caching` | Performance – caching / resources | jpcaparas/superpowers-laravel @ `c5198b1` | MIT |
| 6 | `laravel-best-practices` | Code review – Laravel conventions, Form Requests, mass assignment | AsyrafHussin/agent-skills @ `dfb77aa` | MIT |
| 7 | `clean-code-principles` | Architecture – SOLID, DRY, KISS, fail-fast | AsyrafHussin/agent-skills @ `dfb77aa` | MIT |
| 8 | `laravel-testing` | Testing & QA – feature tests, factories, DB assertions | AsyrafHussin/agent-skills @ `dfb77aa` | MIT |

## How they were run

* **Claude Code (agent with Skills support)** loaded the skills from `.claude/skills/`
  and followed each skill's checklist/rules over `app/`, `routes/`, `resources/views/`
  and `database/` in **read-only audit mode** (no code edits during the audit).
* The `security-audit` skill ships an executable scanner. Its upstream script only
  scans `src/` or `Classes/`, so `skills/run-security-skill.sh` stages a *copy* of the
  Laravel source into a temp `src/` and runs the unmodified upstream script.
  Raw output: `docs/audit-raw/security-skill_BEFORE.txt` and `..._AFTER.txt`.
* Performance numbers come from `scripts/perf/measure.php` (real runs, see
  `docs/IMPROVEMENTS.md`).

## Review notes (done before running anything)

* `security-audit/scripts/*.sh` – pure `grep`/`find`/`composer audit`; no network calls
  except `composer audit` (Packagist advisories), no writes to the project, no `eval`.
  Reviewed lines matching `curl|wget|rm|eval|ssh|base64` – all are search *patterns*, not commands.
* Skills 2–8 contain only Markdown (`SKILL.md`, `AGENTS.md`, `rules/*.md`) – no executable code.
* Skills written for Laravel 13 / Pest were applied with judgement to this Laravel 8 /
  PHPUnit 9 project (e.g. tests are PHPUnit classes, `PreventRequestForgery` ==
  `VerifyCsrfToken` here).
