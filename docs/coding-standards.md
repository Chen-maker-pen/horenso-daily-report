# Coding standards

These are the rules this project follows. Most of them are checked by a tool,
so a pull request cannot be merged while CI is red.

## 1. Tools that enforce the rules

| Tool | Command | What it checks |
| --- | --- | --- |
| PHP CodeSniffer | `vendor/bin/phpcs` (fix: `vendor/bin/phpcbf`) | CakePHP coding standard (PSR-12 based): formatting, naming, docblocks, type hints, `declare(strict_types=1)` |
| PHPStan | `vendor/bin/phpstan` | Static analysis at **level 8**: types, nullability, generics, dead code |
| PHPUnit | `vendor/bin/phpunit` | Behaviour: models, policies, services, middleware, controllers, translations |
| GitHub Actions | `.github/workflows/ci.yml` | Runs all of the above on every pull request, on SQLite and MySQL 8 |

## 2. Naming (CakePHP conventions)

| Thing | Convention | Example |
| --- | --- | --- |
| Database table | plural, snake_case | `daily_reports` |
| Foreign key | singular table + `_id` | `user_id`, `mentor_id`, `reviewed_by` (when the name says more) |
| Table class | plural, CamelCase + `Table` | `DailyReportsTable` |
| Entity | singular, CamelCase | `DailyReport` |
| Controller | plural + `Controller` | `DailyReportsController` |
| Template | `templates/{Controller}/{action}.php` | `templates/DailyReports/view.php` |
| Policy | `{Entity}Policy`, `{Table}TablePolicy` | `DailyReportPolicy`, `DailyReportsTablePolicy` |
| Custom finder | `find{Name}()`, called as `find('name')` | `findWaitingReview()` |
| Constants | UPPER_SNAKE_CASE on the class that owns them | `DailyReport::STATUS_SUBMITTED` |

Never hard-code a status or role string like `'submitted'` in a controller or
template; use the constant.

## 3. Where code goes (thin controllers)

| Layer | Responsibility | Must not |
| --- | --- | --- |
| Controller | Read the request, call `authorize()`, call a table or service, choose the view, set flash messages | Contain business rules or multi-step saves |
| Policy (`src/Policy`) | Answer "may this user do this?" | Change data |
| Service (`src/Service`) | A business action that touches more than one table or needs a transaction | Read the request or session |
| Table (`src/Model/Table`) | Validation, application rules, associations, finders | Know who is logged in |
| Entity (`src/Model/Entity`) | Field access rules, small state helpers (`isEditable()`), labels | Run queries |
| Template | Display only | Run queries or check permissions by role string |

## 4. Security rules

- **Every action is authorized.** Call `$this->Authorization->authorize()` or
  `applyScope()`, or explicitly `skipAuthorization()` with a reason. The
  Authorization middleware throws if an action forgets.
- **Mass assignment:** entities list allowed fields in `$_accessible`.
  Fields like `role`, `user_id`, `status` or `reviewed_by` are set in code,
  never from the form (`accessibleFields` is used only in admin forms).
- **Escape output:** use `h()` for every value printed in a template; the
  Form and Html helpers escape for you.
- **No raw SQL with user input:** use the ORM query builder.
- **State-changing actions are POST only** (`allowMethod(['post'])`) and are
  protected by the CSRF middleware. Use `postLink` / `postButton`.
- **No secrets in git:** `config/app_local.php` and `config/.env` are ignored;
  `config/app_local.example.php` holds placeholders only.

## 5. Validation in three layers

1. `validationDefault()` checks the shape of a field (required, length, range).
2. `buildRules()` checks rules that need other data (unique per day, the
   mentor really is a mentor, a consult needs a priority).
3. The database enforces the critical ones again (UNIQUE index, foreign keys).

## 6. Text and translations

- Every string a user can see goes through `__()`, with `{0}` placeholders
  instead of string concatenation.
- After adding a string, run `bin/cake i18n extract` and add the Japanese
  text (see README). `TranslationsTest` fails if one is missing.

## 7. Database changes

- Never edit a migration that has been merged. Add a new one.
- Every migration must be reversible: CI migrates, seeds and rolls back to
  zero on MySQL 8.
- Demo data goes in `config/Seeds/`, never in a migration.

## 8. Tests

- New behaviour comes with a test. Bug fixes start with a failing test.
- Policies and services are tested as plain unit tests (fast, no HTTP).
- Controllers are tested with `IntegrationTestTrait` and `LoginTrait`,
  including the "not allowed" cases (403 or redirect).
- Use fixtures with fixed dates; inject "today" into services so tests do not
  depend on the clock.
- Use `#[CoversClass(...)]` attributes.

## 9. Git and pull requests

- One branch and one pull request per feature (`step-5-review-comments`).
- Commit messages: imperative mood, short subject (`Add mentor review service`),
  body explains *why*.
- A pull request describes what changed, why, and how it was tested.
- CI must be green before merging. Do not disable or skip a test to make it pass.

## 10. Docblocks and types

- `declare(strict_types=1);` at the top of every PHP file.
- Native parameter and return types everywhere; docblocks add what native
  types cannot express (`array<string, mixed>`, `SelectQuery<User>`).
- Every public method has a one-line summary.
