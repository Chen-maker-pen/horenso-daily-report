# Ho-Ren-So Daily Report System (報連相 日報システム)

A CakePHP 5 web app where interns and developers post a daily **Ho-Ren-So** entry
and mentors review it and comment.

| Type | Japanese | Meaning |
| --- | --- | --- |
| Report | 報告 (Hōkoku) | What I did today, results, progress |
| Update | 連絡 (Renraku) | Facts the team needs to know |
| Consult | 相談 (Sōdan) | A problem I need advice on |

Roles: **Admin** (manages users), **Mentor** (reviews their interns' reports),
**Intern** (writes reports). UI in English and Japanese.

> Status: work in progress, built step by step. See the roadmap below.

## Tech stack

- PHP 8.2+ / CakePHP 5.4
- MySQL 8 (SQLite works for quick local runs and tests)
- CakePHP Migrations for schema and seed data
- PHPUnit, PHPCS (CakePHP coding standard), PHPStan

## Database

```
users 1 ──< daily_reports 1 ──< comments
  │  └─ mentor_id → users (an intern's mentor)
  └──────────────< comments (author)
```

| Table | Purpose |
| --- | --- |
| `users` | All accounts. `role` = admin / mentor / intern, `mentor_id` links an intern to a mentor |
| `daily_reports` | One row per intern per day (UNIQUE `user_id` + `report_date`). Holds report / update / consult text and a `status` (draft → submitted → reviewed, or needs_revision) |
| `comments` | Discussion between mentor and intern under a report |

Schema lives in `config/Migrations/`, demo data in `config/Seeds/`.

## Authentication and authorization

- **Login**: `cakephp/authentication` with a Session + Form authenticator. Passwords are bcrypt-hashed in `User::_setPassword()`. Inactive users cannot log in (`UsersTable::findActive()`).
- **Permissions**: `cakephp/authorization` with one policy class per resource in `src/Policy/`. Every controller action must call `$this->Authorization->authorize()`, so a forgotten check fails loudly.
- **Mass-assignment protection**: `role`, `mentor_id` and `active` are not mass assignable; only the admin form opens them.

| Action | Admin | Mentor | Intern |
| --- | --- | --- | --- |
| Manage users | Yes | No | No |
| See user list | Everyone | Own interns | No |
| View a profile | Everyone | Own interns + self | Self |

## Daily reports

- An intern writes one report per day: 報告 report (required), 連絡 update, 相談 consult (needs a priority), hours, condition 1 to 5, plan for tomorrow.
- **Save draft** keeps it private; **Submit to mentor** sends it. Drafts are visible only to their author.
- The author can edit until the report is reviewed, and can delete only drafts.
- List filters: date range, status, intern, keyword, open consults only; sortable and paginated.

## Mentor review and comments

- The intern's own mentor can **Approve** a submitted report or **Send back for revision** (a comment explaining why is required).
- The mentor can mark a 相談 consult as **resolved**.
- Author, own mentor and admins can comment once the report is submitted. Authors can delete their own comment within 15 minutes.
- The review logic lives in `src/Service/ReportReviewService.php`: status change and comment are saved in one database transaction, and the service is injected into the controller by CakePHP's DI container.

## Dashboard

The home page (`/`) shows a different dashboard per role, built by `src/Service/DashboardService.php` with custom finders (`waitingReview`, `openConsults`, `forMentor`, `between`):

| Role | Shows |
| --- | --- |
| Intern | Today's report status, reports this week, reports sent back, open consults, 7-day average condition, recent reports |
| Mentor | Which interns submitted today, reports waiting for review, open consults (urgent first), interns with low condition in the last 3 days |
| Admin | Submitted today vs. active interns, waiting for review, open consults, active users by role, per-mentor workload |

## English / 日本語

- Every UI text, flash message and validation message goes through `__()`.
- `src/Middleware/LocaleMiddleware.php` picks the language: the user's saved setting → the session (language chosen on the login page) → the browser's `Accept-Language` → English.
- The **EN / 日本語** switch in the navbar saves the choice to the session and, when logged in, to `users.locale`.
- Translations: `resources/locales/default.pot` (template) and `resources/locales/ja/default.po` (Japanese).
- `TranslationsTest` fails if any message has no Japanese translation or a translation drops a `{0}` placeholder.

Adding a new text:

```bash
bin/cake i18n extract --paths src,templates --output resources/locales/ --extract-core no --merge no --overwrite --no-location
# add the Japanese text to tools/ja_translations.py, then:
python3 tools/ja_translations.py
bin/cake cache clear _cake_translations_
```

## Getting started

```bash
git clone https://github.com/Chen-maker-pen/horenso-daily-report.git
cd horenso-daily-report
composer install
cp config/app_local.example.php config/app_local.php   # if composer did not create it
```

### Option A: MySQL

```sql
CREATE DATABASE horenso CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'horenso'@'localhost' IDENTIFIED BY 'secret';
GRANT ALL ON horenso.* TO 'horenso'@'localhost';
```

Then set the credentials in `config/app_local.php` (`Datasources.default`).

### Option B: SQLite (no database server needed)

```bash
export DATABASE_URL="sqlite://127.0.0.1/tmp/dev.sqlite"
```

### Create tables and demo data

```bash
bin/cake migrations migrate
bin/cake seeds run --yes
bin/cake server            # http://localhost:8765
```

### Demo accounts

All demo accounts use the password `password123` (demo data only).

| Email | Role | Mentor |
| --- | --- | --- |
| admin@example.com | Admin | |
| tanaka@example.com | Mentor | |
| suzuki@example.com | Mentor | |
| aung@example.com | Intern | Tanaka |
| mya@example.com | Intern | Tanaka |
| yamada@example.com | Intern | Suzuki |
| lin@example.com | Intern | Suzuki |

## Quality checks

```bash
vendor/bin/phpunit     # tests
vendor/bin/phpcs       # CakePHP coding standard
vendor/bin/phpstan     # static analysis
```

## Roadmap

- [x] 1. Plan: features, roles, database design
- [x] 2. Project setup: CakePHP 5 app, migrations, seed data
- [x] 3. Authentication and role-based authorization
- [x] 4. Daily reports CRUD with validation, search and pagination
- [x] 5. Mentor review and comments
- [x] 6. Dashboard
- [x] 7. English / Japanese i18n
- [ ] 8. Tests, CI, architecture diagram and AI usage notes
