# AI-Agent Audit of a Laravel Project – Library Management System

**Student:** Mohammed Noor Saqer – 120230176 · Islamic University of Gaza
**Original project:** [tauseedzaman/Laravel-library-management-system](https://github.com/tauseedzaman/Laravel-library-management-system), a Laravel 8 app with authentication, 8 Eloquent models with relationships, CRUD for authors, categories, publishers, books and students, book issuing and returning with fines, reports, and a Blade UI
**Agent:** Claude Code with **8 ready-made skills** (`.claude/skills/`, sources and review notes in [`skills/README.md`](skills/README.md))

## الملخص (Summary)

تم تشغيل المشروع، ثم تدقيقه بثمانية Skills جاهزة من GitHub تغطي ستة مجالات: الأمان، والأداء، وقاعدة البيانات، ومراجعة الكود، والمعمارية، والاختبارات. كان التدقيق للقراءة فقط، بدون تعديل الكود. بعده تم التحقق من 43 ملاحظة: 32 مؤكدة، و5 False Positives، و3 مرفوضة، و3 تحتاج بيئة الإنتاج. ثم أُصلحت 26 مشكلة مؤكدة، كل إصلاح في commit مستقل، مع قياسات حقيقية قبل وبعد.

## Results at a glance (real runs; see [`docs/IMPROVEMENTS.md`](docs/IMPROVEMENTS.md))

| | Before | After |
|---|---|---|
| Test suite (28 tests) | 18 failing | **0 failing** |
| Monthly report | 1,027 queries / 330 ms | **3 queries / 96 ms** |
| Not-returned report (3,000 loans) | **crashed (out of memory)** | 3 queries, works |
| Books list | 17 queries | 5 queries |
| Confirmed security findings open | 4 | 1 (partly: framework upgrade) |
| `composer audit` | 85 advisories / 16 packages | 84 / 15 |

![before vs after](docs/images/before_after.png)

## Repository layout (deliverables)

```
/app              fixed application code
/tests            28 feature tests (Security / Functional / Database)
/.claude/skills   the 8 ready-made skills used by the agent
/skills           README with sources + review notes, run-security-skill.sh wrapper
/scripts/perf     measure.php – reproducible before/after measurement
/docs
  AUDIT_FINDINGS.md       Task 3 table (Issue | File & Line | Severity | Solution) + Task 4 validation
  SECURITY_REPORT.md
  PERFORMANCE_REPORT.md
  DATABASE_REPORT.md
  CODE_REVIEW_REPORT.md
  TESTING_REPORT.md
  IMPROVEMENTS.md         Task 5 fixes + before/after numbers
  audit-raw/              raw outputs (phpunit, scanner, composer audit) before & after
  perf/                   before.json / after.json
```

## Commit history (one step per commit)

```
0382a5b chore(skills): add 8 ready-made agent skills
44afbf0 test: feature test suite + perf script (written before any fix)
9e7815f docs(audit): read-only audit results (Task 3) and validation (Task 4)
862fd24 perf(db): eager-load relations (N+1)
607af64 perf(db): indexes + index-friendly report queries
a4384d6 fix(security): login throttling, password policy
933a618 fix(security): student details wrong record + XSS
e76defa fix(data): atomic book issuing, correct fines
df4b75a fix(validation): 404 not 500, real rules, safe deletes
1ea1c7d refactor(security): $fillable
1e626f1 perf: dashboard counters in one query
579985c chore(deps): remove unused livewire
```

## Run it

```bash
composer install                      # PHP 8.4: add --ignore-platform-req=php
cp .env.example .env && php artisan key:generate
# configure DB in .env (MySQL) or use sqlite:  touch database/database.sqlite
php artisan migrate --seed
php artisan serve                     # login: tauseedzaman / password  (change it!)
php vendor/bin/phpunit --testdox      # tests (sqlite in-memory)
php scripts/perf/measure.php seed && php scripts/perf/measure.php run mylabel
bash skills/run-security-skill.sh     # security-audit skill scanner
```

All measurements and security checks were run locally in the project's own GitHub Codespace, never against a real server.

---

# Original README

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400"></a></p>

# Laravel Library Management System

## Quick Start 
clone the repo
```
    git clone https://github.com/tauseedzaman/Laravel-libraray-management-system
```

change current directory

```
cd Laravel-libraray-management-system
```
install dependencies
```
composer install
````
install js dependencies
```
npm install && npm run dev
````
create .env file
```
cp (unix) or copy (Windows) .env.example .env
```
generate env key
```
php artisan key:generate
```
migrate the migration and seed the database
```
php artisan migrate:fresh --seed
```
start server
```
php artisan serve
```
credentails
```
username: tauseedzaman
password: password
```
# That's all 🎊🎉 

## ScreenShots
<img src="Screenshots/lms (1).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (2).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (3).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (4).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (5).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (6).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (7).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (8).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (9).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (10).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (11).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (12).png" width="100%" /><br /> <br />
<img src="Screenshots/lms (13).png" width="100%" /><br /> <br />

Watch demo at tauseedzaman youtube channel https://youtube.com/channel/UCnJYN9jTfEnumvJUw4rhh9A

```
Make sure to leave a start ✨✨
```
