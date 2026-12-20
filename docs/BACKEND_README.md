# PowerWatch back end

PowerWatch tracks prepaid electricity. You record meter readings and top-ups;
the server works out usage, cost, estimated credit, days left and budget used.

PHP 8 + MySQL/MariaDB on XAMPP. All endpoints reply in JSON. The browser never
calculates anything and never sees a user id.

## Run it

1. **Put the project in XAMPP.** The folder must sit in `htdocs`, e.g.
   `/Applications/XAMPP/xamppfiles/htdocs/PowerWatch_Webtech`
   (Windows: `C:\xampp\htdocs\PowerWatch_Webtech`).
2. **Start Apache and MySQL** in the XAMPP control panel.
3. **Create the database.** In phpMyAdmin (`http://localhost/phpmyadmin`), make a
   database called `powerwatch` with collation `utf8mb4_general_ci`.
4. **Import, in this order:**
   - `database/PowerWatch__final_database.sql` — the tables
   - `database/seed.sql` — the two demo accounts and their sample data
5. **Check it.** `http://localhost/PowerWatch_Webtech/api/health.php` should show
   `{"ok":true,"db":"connected"}`.
6. **Sign in.** `http://localhost/PowerWatch_Webtech/login.php`

### Demo accounts

| Username | Email | Password | Role |
| --- | --- | --- | --- |
| `ama` | `demo@powerwatch.test` | `Demo1234!` | household_manager |
| `kofi` | `test2@powerwatch.test` | `Demo1234!` | student |

Signed in as `ama` the dashboard shows **145 kWh · GH₵174.00 · credit GH₵42.00 ·
6 days left · 69.6%**. Anything else means the import did not run or ran out of
order.

### Reset the demo

Import **both** files again, in the same order as step 4:

```
database/PowerWatch__final_database.sql
database/seed.sql
```

The schema file drops and recreates the tables; `seed.sql` only inserts, so
importing it on its own fails with `Duplicate entry '1' for key 'PRIMARY'`. Do
this before any demo, so the figures start fresh.

Quicker, from the project root:

```bash
mysql -uroot powerwatch < database/PowerWatch__final_database.sql
mysql -uroot powerwatch < database/seed.sql
```

Or just run any of the test scripts below — each one reseeds and leaves the
database clean.

> **If sign-in fails with "Email or password is incorrect."** the usual cause is
> the database name not matching. Check `dbname=` in `api/config/db.php`.

## Layout

| Path | What it holds |
| --- | --- |
| `api/config/db.php` | The PDO connection (`db()`) |
| `api/lib/response.php` | `ok()`, `fail()`, `body()` — the shared JSON shape |
| `api/lib/auth.php` | Sessions, `requireLogin()`, `signIn()` |
| `api/lib/validate.php` | Input checks: `num`, `text`, `email`, `dateNotFuture`, `twoDecimals` |
| `api/lib/calc.php` | `dailyUsage()` and `figures()` — all the arithmetic |
| `api/lib/alerts.php` | `checkAlerts()` — the alert rules (task 13.1) |
| `api/auth/`, `api/tracker/`, `api/dashboard/`, `api/history/`, `api/user/`, `api/settings/`, `api/alerts/`, `api/appliances/` | The endpoints |
| `includes/require-login.php` | Sends signed-out visitors to `login.php` |
| `includes/ewia-sidebar.php` | EWIA sidebar nav, included by every signed-in page |
| `includes/ewia-header.php` | EWIA page header bar (title, theme toggle, user chip) |
| `assets/css/ewia-bridge.css` | Dashboard-only classes restated in the EWIA palette |
| `assets/js/api.js` | The `api()` helper every page uses |
| `assets/js/ewia-shell.js` | Theme, mobile menu and sign-out, on every signed-in page |
| `dashboard.php`, `tracker.php`, `history.php`, `appliances.php`, `reader.php`, `household.php`, `profile.php`, `settings.php` | The signed-in pages |
| `login.php`, `signup.php`, `index.php` | Signed out: the two forms and the redirect |
| `tools/` | Test scripts (below) |
| `database/` | Schema and sample data |

## Reply shape

Every endpoint replies the same way, so pages handle them identically.

```json
{"ok": true,  "data": { ... }}
{"ok": false, "error": "Message to show the user", "field": "meterKwh"}
```

`field` appears only when one input is at fault; the page shows the message
under the input with that `name`. A signed-out request to a protected endpoint
gets **401** `Please sign in.`

## Endpoints

All paths start at `api/`.

| Method | Path | Sign-in | Sends | Replies with |
| --- | --- | --- | --- | --- |
| GET | `health.php` | No | – | `{ok, db}` — setup check only |
| POST | `auth/register.php` | No | `username`, `email`, `password`, `confirmPassword`, `role`, `meterKwh`, `openingCreditGhs`, `usualTopUpGhs`, `usualTopUpDays` | `{userId, username}`, and signs the new account in |
| POST | `auth/login.php` | No | `email`, `password` | `{userId, username}` |
| POST | `auth/logout.php` | No | – | `null`; ends the session |
| GET | `dashboard/summary.php` | Yes | – | the figures below |
| POST | `tracker/meter-reading.php` | Yes | `meterKwh`, `readingDate`, `note` | `{readingId, kwh, readingDate, usedSinceLastKwh, days}` |
| POST | `tracker/top-up.php` | Yes | `amountGhs`, `topupDate`, `note` | `{topUpId, amountGhs, topupDate}` |
| POST | `tracker/budget.php` | Yes | `monthlyBudgetGhs`, `tariffGhsPerKwh` | `{monthlyBudgetGhs, tariffGhsPerKwh}` |
| GET | `history/entries.php` | Yes | `month=YYYY-MM`, `limit` (both optional) | `{month, totals {usedKwh, costGhs, toppedUpGhs}, entries[]}` |
| POST | `history/update-entry.php` | Yes | `type` (`reading`/`topup`), `id`, that form's fields | the saved entry |
| POST | `history/delete-entry.php` | Yes | `type`, `id` | `{deleted: true}` |
| GET | `dashboard/usage-chart.php` | Yes | `days` 7-90 (default 30) | `{days: [{day, kwh, costGhs}], tariffGhsPerKwh}` |
| GET | `user/profile.php` | Yes | – | `{userId, username, email, role, memberSince, readingCount, topUpCount}` |
| POST | `user/profile-update.php` | Yes | `username`, `email` | `{username, email, message}` |
| POST | `user/change-password.php` | Yes | `currentPassword`, `newPassword`, `confirmPassword` | `{message}`; new session id |
| GET | `settings/get.php` | Yes | – | tariff, budget, usual top-up and the three alert levels |
| POST | `settings/save.php` | Yes | `usualTopUpGhs`, `usualTopUpDays`, `lowCreditDays`, `budgetWarnPct`, `readingReminderDays` | the saved settings |
| GET | `alerts/list.php` | Yes | `unread=1`, `limit` 1-100 (both optional) | `{unreadCount, alerts[]}` |
| POST | `alerts/mark-read.php` | Yes | `id`, or `all: true` | `{marked, unreadCount}` |
| GET | `appliances/list.php` | Yes | – | `{appliances[], totalKwhPerDay, totalPerDayGhs, totalPerMonthGhs, tariffGhsPerKwh}` |
| POST | `appliances/save.php` | Yes | `name`, `category`, `ratedPowerW`, `hoursPerDay`, `quantity`, and `id` to edit | the saved appliance with its estimated cost |
| POST | `appliances/delete.php` | Yes | `id` | `{id, message}` |

Number fields must be sent as numbers, not strings.

**The tariff and the monthly budget are saved by `tracker/budget.php`, not by
`settings/save.php`.** `settings/get.php` returns them so the settings page can
show them, but only one endpoint writes those two columns.

### `dashboard/summary.php`

```json
{"ok": true, "data": {
  "periodLabel": "November 2026",
  "lastUpdated": "2026-11-25",
  "totalConsumptionKwh": 145,
  "monthCostGhs": 174,
  "dailyConsumptionKwh": 5.8,
  "dailySpendingGhs": 6.96,
  "estimatedCreditGhs": 42,
  "estimatedDaysRemaining": 6,
  "daysBasedOn": "your readings this month",
  "monthlyBudgetGhs": 250,
  "budgetUsedPct": 69.6,
  "projectedMonthCostGhs": 208.8,
  "tariffGhsPerKwh": 1.2,
  "lastReadingKwh": 18988,
  "tip": {"title": "...", "body": "..."}
}}
```

Cases a page must handle: `dailyConsumptionKwh` and `estimatedDaysRemaining` can
be `null` before there are two readings; `tip` can be `null`; `daysBasedOn` is
one of *your readings this month*, *your last 7 days* or *your sign-up
estimate*; a **404** `No readings yet. Add your first meter reading.` means a
brand-new account.

## How the figures are worked out

`readings.kwh` is the **cumulative meter total** on that date, not the units
used that day. Everything follows from that.

- **Usage between two readings** = later meter value − earlier value, shared
  equally across the days between them.
- **Used this month** = the usage of every day from the 1st to the latest reading.
- **Cost** = kWh × `tariff_per_kwh`.
- **Average per day** = this month's kWh ÷ days so far, or the last 7 days when
  the month is younger than 7 days.
- **Estimated credit** = `opening_credit` + top-ups recorded after
  `opening_credit_at` − the cost of everything used since then.
- **Days left** = credit ÷ daily spending, rounded down. Before there are two
  readings it falls back to the sign-up estimate
  (`usual_topup_amount ÷ usual_topup_days`).
- **Budget used** = this month's cost ÷ `monthly_budget` × 100.

Credit and days left are **estimates**. The meter is the truth, and every screen
that shows them says so.

## How alerts are raised (task 13.1)

There is no cron job and no email. `api/lib/alerts.php` holds the rules and is
called from `dashboard/summary.php`, because the dashboard is the only place
that works out the figures the rules read. So **an alert appears when the user
next opens their dashboard**, not at the moment the condition becomes true.

| Type | Fires when | Level set by |
| --- | --- | --- |
| `low_credit` | `estimatedDaysRemaining` ≤ the user's limit | `lowCreditDays` |
| `budget_80` | `budgetUsedPct` ≥ the user's limit, but under 100 | `budgetWarnPct` |
| `budget_100` | `budgetUsedPct` ≥ 100 | – |
| `no_reading` | No reading for that many days, counted from today | `readingReminderDays` |

Only the higher of the two budget alerts is raised, and each type is raised at
most once in 24 hours, read or not — these are standing conditions, so without
that rule every page load would add another row.

`checkAlerts()` swallows its own database errors: an alert is a nicety, and the
dashboard behind it must still load.

Two of the six types in the `alerts` table — `reader_offline` and `household` —
have no rule, because groups 15 and 16 are not being built. They are left in the
enum so adding those features later needs no migration.

## Input rules

The server checks everything, whatever the browser did. Ranges are inclusive.

| Field | Rule |
| --- | --- |
| `username` | 3–50 letters, numbers or `_`; must be new |
| `email` | Valid address; must be new at sign-up |
| `password` | 8 characters or more; `confirmPassword` must match |
| `role` | `student` or `household_manager` |
| `meterKwh` (sign-up) | 0 – 999,999 |
| `openingCreditGhs` | 0 – 5,000 |
| `usualTopUpGhs` | 1 – 5,000 |
| `usualTopUpDays` | Whole number, 1 – 90 |
| `meterKwh` (tracker) | Above the last reading; no more than 100 kWh a day since it |
| `readingDate` | Real date, not future, after the last reading |
| `amountGhs` | 0.01 – 2,000, at most 2 decimal places |
| `topupDate` | Not future, not before tracking started |
| `monthlyBudgetGhs` | 10 – 5,000 |
| `tariffGhsPerKwh` | 0.10 – 10 |
| `note` | 0 – 255 characters |
| `currentPassword` | Must match the account's real password |
| `newPassword` | 8 characters or more, and different from the current one |
| `lowCreditDays` | Whole number, 1 – 14 |
| `budgetWarnPct` | Whole number, 50 – 100 |
| `readingReminderDays` | Whole number, 1 – 30 |
| `name` (appliance) | 2 – 60 characters |
| `category` | `cooling`, `cooking`, `lighting`, `entertainment`, `charging` or `other` |
| `ratedPowerW` | Whole number, 1 – 10,000 |
| `hoursPerDay` | 0 – 24, at most 1 decimal place |
| `quantity` | Whole number, 1 – 50 (20 appliances per account) |

Every range here matches a `CHECK` constraint in the schema, so a value the
database would refuse is refused by the endpoint first, with a message naming
the field.

## Tests

Run from the project root with Apache and MySQL up. Each script re-imports the
database and leaves it reseeded, so run them **before** a demo, not during one.

```bash
php tools/test-calc.php        # task 7.4 - the 5 calculator cases
php tools/test-endpoints.php   # task 9.1 - every endpoint, good and bad input
php tools/test-security.php    # task 9.2 - the 5 security checks
php tools/test-history.php     # group 11 - history, edit/delete, usage chart
php tools/test-account.php     # groups 12-14 - profile, password, settings, alerts, appliances
```

Each prints a pass/fail table and exits non-zero if anything failed.

| Script | Task | Checks | Result |
| --- | --- | --- | --- |
| `test-calc.php` | 7.4 | 17 | all passing |
| `test-endpoints.php` | 9.1 | 98 | all passing |
| `test-security.php` | 9.2 | 46 | all passing |
| `test-history.php` | 11.1-11.3 | 56 | all passing |
| `test-account.php` | 12.1-14.1 | 159 | all passing |

`tools/test-lib.php` holds the shared helpers (reseed, HTTP client with a cookie
jar, the results table). It hardcodes
`http://localhost/PowerWatch_Webtech/api` and XAMPP's `mysql` path — change
those two constants if your setup differs.

### What task 9.2 proves

1. `kofi` sees only his own 30 kWh, never `ama`'s 145 kWh or GH₵42 credit.
2. No endpoint reads a user id from the request. Every API file is scanned
   for it, and a write sent with `user_id: 1` still lands on the signed-in user.
3. `' OR 1=1 --` is refused as a username and stored as plain text in a note.
   It changes no rows, and it cannot sign in. Every query uses a prepared
   statement.
4. Signed out, all four protected endpoints reply 401. `health`, `login` and
   `register` stay public.
5. Passwords are bcrypt hashes (`$2y$`). A freshly registered password is never
   stored as typed.

## Security notes

- Passwords are hashed with `password_hash()`; nothing stores or logs a
  plain password.
- Every query uses a prepared statement with bound parameters.
- The signed-in user comes from `$_SESSION`, never from the request.
- Session cookies are `HttpOnly` and `SameSite=Lax`; `login.php` sets `Secure`
  when the connection is HTTPS and calls `session_regenerate_id(true)` on
  sign-in.
- Pages set values with `textContent`, never `innerHTML`.
- Database errors are logged with `error_log()`; the user sees a short message,
  never the SQL.

Known gaps, deliberate for a prototype: no CSRF tokens (same-origin plus
`SameSite=Lax` only), no rate limit on sign-in attempts, and the database
credentials are in `api/config/db.php` rather than a config file kept out of
the repository.

## Conventions, if you add an endpoint

```php
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/validate.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Use POST.', 405);
}

$me = requireLogin();
$in = body();

$amount = num($in['amountGhs'] ?? null, 'amountGhs', 0.01, 2000, 'Amount');

$statement = db()->prepare('INSERT INTO topups (user_id, amount) VALUES (?, ?)');
$statement->execute([$me['user_id'], $amount]);

ok(['topUpId' => (int) db()->lastInsertId()]);
```

Rules: check the method first, then `requireLogin()`, then validate, then touch
the database. Always filter by `$me['user_id']`. Reply through `ok()` or
`fail()` so the shape stays the same.
