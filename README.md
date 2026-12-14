# Ho-Ren-So Daily Report System (報連相 日報システム)

[![CI](https://github.com/Chen-maker-pen/horenso-daily-report/actions/workflows/ci.yml/badge.svg)](https://github.com/Chen-maker-pen/horenso-daily-report/actions/workflows/ci.yml)

A CakePHP 5 web app where interns and developers post a daily **Ho-Ren-So** entry
and mentors review it and comment.

| Type | Japanese | Meaning |
| --- | --- | --- |
| Report | 報告 (Hōkoku) | What I did today, results, progress |
| Update | 連絡 (Renraku) | Facts the team needs to know |
| Consult | 相談 (Sōdan) | A problem I need advice on |

Roles: **Admin** (manages users), **Mentor** (reviews their interns' reports),
**Intern** (writes reports). UI in English and Japanese.

> A portfolio project built step by step in 8 pull requests. See the roadmap at the end.

**Live demo:** https://horenso-daily-report.onrender.com (free plan: the first visit can take about a minute while the server wakes up). Log in with any demo account below, password `password123`.

## Tech stack

- PHP 8.2+ / CakePHP 5.4
- MySQL 8 (SQLite works for quick local runs and tests)
- CakePHP Migrations for schema and seed data
- PHPUnit, PHPCS (CakePHP coding standard), PHPStan level 8
- GitHub Actions CI (SQLite + MySQL 8)
- Bootstrap 5 for the UI

## Architecture

```mermaid
flowchart LR
    B([Browser]) --> MW

    subgraph MW[Middleware stack]
        direction TB
        M1[Routing / Body parser / CSRF] --> M2[Authentication<br/>who are you?]
        M2 --> M3[LocaleMiddleware<br/>EN or JA]
        M3 --> M4[Authorization<br/>policy check required]
    end

    MW --> C[Controllers<br/>thin: request in, view out]
    C -->|authorize| P[Policies<br/>src/Policy]
    C -->|business actions| S[Services<br/>ReportReviewService<br/>DashboardService]
    C -->|simple CRUD| T
    S --> T[Tables<br/>validation, rules, finders]
    T --> E[Entities<br/>field access, state helpers]
    T --> DB[(MySQL 8 / SQLite)]
    C --> V["Templates + Bootstrap 5<br/>all text via __()"]
    V --> B
```

| Layer | Folder | Responsibility |
| --- | --- | --- |
| Middleware | `src/Application.php`, `src/Middleware` | Login check, language choice, forces every action to be authorized |
| Controllers | `src/Controller` | Read the request, call `authorize()`, call a table or a service, pick the view |
| Policies | `src/Policy` | One class per resource answers "may this user do this?" |
| Services | `src/Service` | Business actions that span tables or need a transaction; injected by the DI container |
| Tables / Entities | `src/Model` | Validation, application rules, associations, custom finders, mass-assignment protection |
| Templates | `templates` | Display only; all text through `__()` |

### Request flow: a mentor approves a report

```mermaid
sequenceDiagram
    actor Mentor
    participant MW as Middleware
    participant C as DailyReportsController::review
    participant P as DailyReportPolicy
    participant S as ReportReviewService
    participant DB as Database

    Mentor->>MW: POST /daily-reports/review/12 (CSRF token)
    MW->>MW: Session login OK, locale = ja
    MW->>C: request + identity
    C->>DB: get report 12
    C->>P: canReview(mentor, report)?
    P-->>C: yes (own intern, status submitted)
    C->>S: approve(report, mentor, comment)
    S->>DB: BEGIN
    S->>DB: UPDATE status = reviewed, reviewed_by, reviewed_at
    opt mentor wrote a comment
        S->>DB: INSERT comment
    end
    S->>DB: COMMIT
    S-->>C: true
    C-->>Mentor: redirect + flash message
```

### Report status flow

```mermaid
stateDiagram-v2
    [*] --> draft: intern saves draft
    [*] --> submitted: intern submits
    draft --> submitted: Submit to mentor
    submitted --> reviewed: mentor approves
    submitted --> needs_revision: mentor sends back (comment required)
    needs_revision --> submitted: intern edits and resubmits
    reviewed --> [*]
```

- Only `draft` reports can be deleted, and only by their author.
- A `reviewed` report is locked: nobody can edit it.
- A 相談 consult has its own flag: the mentor marks it resolved separately from the review.

## Database

```mermaid
erDiagram
    users ||--o{ users : "mentors (mentor_id)"
    users ||--o{ daily_reports : writes
    users ||--o{ daily_reports : "reviews (reviewed_by)"
    users ||--o{ comments : writes
    daily_reports ||--o{ comments : has

    users {
        int id PK
        string name
        string email UK
        string password "bcrypt hash"
        string role "admin / mentor / intern"
        int mentor_id FK "nullable"
        string locale "en / ja"
        bool active
    }
    daily_reports {
        int id PK
        int user_id FK
        date report_date "UNIQUE with user_id"
        text report_body "報告"
        text update_body "連絡"
        text consult_body "相談"
        string consult_priority "low / normal / urgent"
        bool consult_resolved
        decimal work_hours "0-24"
        int condition_score "1-5"
        text tomorrow_plan
        string status
        datetime submitted_at
        int reviewed_by FK
        datetime reviewed_at
    }
    comments {
        int id PK
        int daily_report_id FK
        int user_id FK
        text body
    }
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

## Online demo (Render, free plan)

The app runs as a Docker container on [Render](https://render.com)'s free plan.

| File | Purpose |
| --- | --- |
| `Dockerfile` | Ubuntu 24.04 + PHP 8.3 + Apache; installs Composer packages without dev tools |
| `docker/apache.conf` | Serves `webroot/`, listens on Render's `PORT`, passes settings to PHP |
| `docker/start.sh` | Runs migrations, seeds demo data on the first start, then starts Apache |
| `render.yaml` | Render Blueprint: free web service, generated `SECURITY_SALT`, `DEBUG=false` |

Design choices for a free demo:

- **SQLite instead of MySQL.** Render's free plan has no MySQL and no persistent
  disk, so each start creates a fresh SQLite database with the demo data. That
  is a feature for a demo: whatever visitors change is gone after the next
  restart. CI still tests every change on MySQL 8, so the real deployment
  target stays MySQL.
- **Production settings:** debug off, a random security salt, and
  `HostHeaderMiddleware` checks the host against Render's public URL.
- **Cold start:** a free service sleeps after 15 minutes without visitors, so
  the first request can take about a minute.

Deploy your own copy: in Render choose **New → Blueprint**, pick this
repository, and confirm. Run it locally with Docker:

```bash
docker build -t horenso-demo .
docker run --rm -p 8080:8080 -e SECURITY_SALT=$(openssl rand -hex 32) horenso-demo
# open http://localhost:8080
```

## Testing and quality checks

```bash
vendor/bin/phpunit     # 110 tests
vendor/bin/phpcs       # CakePHP coding standard
vendor/bin/phpstan     # static analysis, level 8
```

Tests use SQLite by default. To run them on MySQL, create an empty database
and point `DATABASE_TEST_URL` at it:

```bash
export DATABASE_TEST_URL="mysql://user:pass@127.0.0.1/test_horenso?encoding=utf8mb4"
vendor/bin/phpunit
```

| Test folder | What it covers |
| --- | --- |
| `tests/TestCase/Model` | Validation, application rules, custom finders |
| `tests/TestCase/Policy` | Every permission rule, for every role, as plain unit tests |
| `tests/TestCase/Service` | Review workflow (status + comment together) and dashboard numbers with a fixed "today" |
| `tests/TestCase/Controller` | Full HTTP requests: login, CRUD, review, 403 and redirect cases |
| `tests/TestCase/Middleware` | Language selection order |
| `tests/TestCase/I18n` | Every message has a Japanese translation with the same placeholders |

### Continuous integration

`.github/workflows/ci.yml` runs on every pull request and on `main`:

| Job | What it does |
| --- | --- |
| Tests (SQLite) | PHPUnit on PHP 8.2 with the lowest dependency versions and PHP 8.5 with the highest |
| Tests + migrations (MySQL 8) | Runs all migrations and seeds on a real MySQL 8 server, rolls everything back to check the migrations are reversible, then runs PHPUnit on MySQL |
| Coding Standard & Static Analysis | PHPCS and PHPStan level 8 |

The team rules are written down in [docs/coding-standards.md](docs/coding-standards.md).

## AI usage

I built this project with an AI coding assistant (Claude), and I want to be
clear about how, because responsible use matters more than speed.

**How I used it**

- Planning: discussing features, roles and the database design before writing code.
- Pair programming: the assistant drafted code for each step; I read it, asked
  why it was written that way, and ran it before merging. Each step is a
  separate pull request so it can be reviewed on its own.
- Explaining concepts I had not used before (authorization policies, DI
  container, transactions, i18n), so that I can explain them myself.
- Drafting the Japanese translations.

**How I checked the output**

- Nothing was merged without passing the tests, PHPCS and PHPStan level 8 in CI.
- I ran every feature by hand in the browser with the demo accounts.
- Permission rules have their own tests for every role, including the
  "not allowed" cases, because a wrong permission is easy to miss by reading.
- When the assistant made mistakes (for example a validation rule that did not
  run when a field was missing, and an identity that lost its authorization
  service), the failing tests caught them and the fix is in the git history.

**Limits I am aware of**

- The Japanese translations were drafted by AI and have **not** been checked
  by a native speaker yet. For a real client project they would need review.
- Demo data and accounts are fictional. No real client or personal data was
  given to the AI tool.
- I am responsible for this code: if I cannot explain a line, it should not
  be in the project.

## Roadmap

- [x] 1. Plan: features, roles, database design
- [x] 2. Project setup: CakePHP 5 app, migrations, seed data
- [x] 3. Authentication and role-based authorization
- [x] 4. Daily reports CRUD with validation, search and pagination
- [x] 5. Mentor review and comments
- [x] 6. Dashboard
- [x] 7. English / Japanese i18n
- [x] 8. Tests, CI, architecture diagram and AI usage notes
