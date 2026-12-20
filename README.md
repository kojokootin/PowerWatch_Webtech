# PowerWatch

PowerWatch tracks prepaid electricity usage, estimated credit, and monthly spending. Enter the cumulative total shown on your meter. PowerWatch subtracts consecutive readings to calculate usage.

## Run in XAMPP

1. Start Apache and MySQL, and put this folder under XAMPP's `htdocs`.
2. For a fresh setup, create the `powerwatch` database in phpMyAdmin and import `database/PowerWatch__final_database.sql`. This SQL script drops and recreates the tables. Skip the import for an existing PowerWatch database.
3. For a local demo, import `database/seed.sql` after the schema. Use seed data only in a disposable database.
4. Import `database/appliances.sql`, `database/smart_reader.sql`, `database/households.sql`, `database/password_resets.sql`, `database/login_attempts.sql`, `database/account_preferences_alerts.sql`, and `database/simulated_meter.sql` in that order. For sample appliances, also import `database/seed_appliances.sql` into the disposable demo database.
5. Open the app's folder URL, such as `http://localhost/WebTechFinalProject/PowerWatch_Webtech/`. The folder route directs you to the dashboard if signed in or to the login page otherwise. Append `api/health.php` to check the database connection.

Use PHP 8.0 or later with `pdo_mysql` and `mbstring`. The app defaults to `localhost`, database `powerwatch`, user `root`, and an empty password for local XAMPP. For a hosted instance, configure `POWERWATCH_DB_DSN`, `POWERWATCH_DB_USER`, and `POWERWATCH_DB_PASSWORD` in the PHP process environment. A DSN has the form `mysql:host=localhost;dbname=your_database;charset=utf8mb4`. Keep SQL and test tools out of the web root when deploying. The repository includes Apache access rules for both directories.

## Run the demo

Sign in with `demo@powerwatch.test` and `Demo1234!` on a freshly seeded local instance.

| Action | Expected result |
| --- | --- |
| Sign in | 145 kWh, GH₵174.00 estimated cost, GH₵42.00 credit, 6 days left |
| Record 18,995 kWh for 26 November 2026 | 152 kWh, GH₵33.60 credit, 4 days left |
| Record a GH₵100 top-up for 26 November 2026 | GH₵133.60 credit, 19 days left |
| Change the tariff to GH₵1.50 per kWh | GH₵228.00 cost, GH₵88.00 credit, 91.2% of the GH₵250 budget |
| Sign out and create an account with GH₵50 credit and a GH₵100 top-up lasting 14 days | 7 days left, based on the sign-up estimate |

The dashboard uses the month of the latest meter reading. A tariff change recalculates usage costs at the new rate.

## Run the live simulation

Apply `database/simulated_meter.sql` before updating an existing installation. Sign in to a demo household and select **Overview → Live demo → Start simulation**. The simulator records one minute of power per step and saves the resulting household meter reading. It uses all configured appliances and a background load from `database/live_demo_samples.csv`. An empty household uses the CSV's three appliance profiles and background load.

The household meter drives usage, estimated credit, and the time until the next top-up. The demo's forecast extrapolates power from the recorded simulated duration. Use a demo household so the simulated consumption is kept with its own meter history.

The **Meter power and reader coverage** graph breaks the latest intervals into power measured by appliance readers and usage without a reader. The **Energy consumption** graph compares the last seven days or the current month against the previous period. Select **Household meter** or a device with recorded reader data. Days without records remain blank.

## Save a meter ID

For an existing installation, import `database/meter_id.sql` once before running the updated app. A fresh database created from the full schema already includes the field.

Enter the meter ID during sign-up or open **Meter settings** on the dashboard to add, update, or clear it. PowerWatch stores the ID as text so leading zeroes are preserved. This field identifies the meter in your account. Meter readings are still entered manually.

## Track appliances

On a fresh installation, import `database/appliances.sql`. If you already imported the older appliances table, import `database/appliance_categories.sql` once to add the category field. Existing appliances keep their values and start in the Other category.

Open **Appliances** from the dashboard to add, edit, or delete entries. Daily energy is wattage × hours per day × quantity ÷ 1,000. Monthly cost uses 30 days at your saved tariff. Each appliance's share compares its estimated monthly cost with the total for the appliances you entered.

## Add appliance readers

Add appliances on the **Appliances** page. A household manager can then use **Smart reader → Add reader** beside any appliance. Each reader records only its appliance's usage. Adding or removing a reader changes the available device breakdown and leaves the same loads in the household meter total. Removing a reader preserves its previous readings in the graph.

Run **Start simulation** or **Simulate one hour** from Smart reader to collect readings. The Overview and Smart reader pages run the same simulation and share results across a household.

## Share a household

On an existing XAMPP installation, back up the database, then import `database/households.sql` once after the appliance and smart reader schemas. If you are setting up a fresh demo, import `database/seed.sql` before `database/households.sql` so the migration can assign the seeded accounts and their records. It creates one home household for each existing user and assigns existing meter readings, top-ups, settings, appliances, and paired readers to it.

Open **Household** from the dashboard. The manager can invite an email address. The recipient signs in and accepts from their own **Household** page. Invitations appear in PowerWatch. Members share the meter totals, top-ups, appliance list, and reader status. Managers control budget, tariff, meter ID, membership, and reader pairing.

Joining switches the active household without combining meter histories. If a manager removes a member, that member returns to their original household. A manager with other active members must remove those members before joining another household.

## Recover or delete an account

Import `database/password_resets.sql` once after the household migration. Password resets expire after one hour, can only be used once, and sign the account out of other sessions.

- **Hosted mail** — Set `POWERWATCH_APP_URL` to the application's HTTPS base URL and `POWERWATCH_RESET_MAIL_FROM` to the approved sender. Configure PHP's mail transport on the host. The reset link uses the URL fragment to keep the token out of ordinary web access logs.
- **Local XAMPP** — In Apache's local config, use `SetEnv POWERWATCH_APP_URL http://localhost/WebTechFinalProject/PowerWatch_Webtech` and `SetEnv POWERWATCH_RESET_OUTBOX /absolute/path/to/private/outbox`, then restart Apache. The directory must be writable by Apache and outside its document root. The outbox only works for requests from the same machine. Open **Forgot password?** and read the newest message file there.

**Settings → Delete account** requires the current password. A household manager must first remove any other members. Deletion removes the account, its original household, its entries, and its reset tokens. If the account was a member of another household, the other accounts and their records remain.

## Deploy to the school server

Use a school-provided Apache/PHP and MariaDB account with HTTPS. Choose a separate database from your XAMPP database. Record its base URL, deployment folder, PHP version, and the approved mail sender before uploading.

1. Copy the PHP, CSS, JavaScript, and image files into the application’s public directory. Keep the Git checkout, reset outbox, SQL, and test tools outside the document root. Keep `config.example.php` with the application and enable its Apache access rules. Copy `database/live_demo_samples.csv` to a private directory and configure its absolute path for playback.
2. In the PHP process, set `POWERWATCH_ENV=production` and the `POWERWATCH_DB_DSN`, `POWERWATCH_DB_USER`, `POWERWATCH_DB_PASSWORD`, `POWERWATCH_APP_URL`, `POWERWATCH_RESET_MAIL_FROM`, and `POWERWATCH_DEMO_SAMPLES_FILE` settings. You can instead copy `config.example.php` to a private path and point `POWERWATCH_CONFIG_FILE` at it. Environment variables override that file. Use a database user restricted to this database. Use a separate migration account if the host supports it.
3. On an empty database, apply the SQL files in the fresh-install order above, excluding the known classroom user and reader seeds. To rehearse with seeded accounts, use an access-controlled staging database with independent passwords and reader keys. For an existing installation, back it up and apply only its outstanding migrations. Group 18 adds `database/login_attempts.sql`. The team backend integration adds `database/account_preferences_alerts.sql` for existing installations. Then apply `database/simulated_meter.sql` for the meter-driven graph update.
4. Configure an HTTP-to-HTTPS redirect and disable PHP error display on the host. If HTTPS terminates upstream, have the host map the trusted TLS state to PHP's `HTTPS` server variable. Run `php tools/check-release.php --production` with the same settings as the web process. Then open the HTTPS app URL, check `api/health.php`, and verify the session cookie has `Secure`, `HttpOnly`, and `SameSite=Lax`.
5. Rehearse on a phone with two disposable accounts. Run sign-up, a reading and top-up, appliance add/edit/delete, appliance reader assignment and simulated meter readings, household invite and join, password reset, and sign-out. Repeat on fresh staging data. Open History and Profile from the sidebar, then verify that budget, tariff, and alert preferences save from Settings.

### Security check results

| Check | Result |
| --- | --- |
| Session and role checks | Protected routes use shared sign-in guards. Budget, tariff, meter ID, pairing, and membership management require a household manager. Public entry points are health and the sign-in, sign-up, sign-out, and recovery routes. Device reporting uses a paired device key. |
| Records belonging to another household | Appliance updates/deletes filter by household and ID. Invitation replies are scoped to the signed-in recipient, and member removal is scoped to the manager's household. Covered in isolated endpoint checks. Repeat with two staging accounts after deployment. |
| Repeated incorrect sign-ins | The HTML login and login API share a stored limit of five failures in ten minutes per normalized email. Attempts are blocked for ten minutes after the fifth failure. The limit also covers unknown addresses. |
| Untrusted values in the frontend | User text is escaped in PHP or inserted via DOM text/value APIs. The first-party JavaScript contains no `innerHTML`, `insertAdjacentHTML`, or `document.write` calls. |
| Live deployment | Pending on the selected host: HTTPS, secure cookies, real reset mail, denied access to private files, and phone rehearsal. |

## Run the test harness

Use an isolated local instance whose app and test runner both connect to an empty database named `powerwatch_test`. The harness drops and reseeds its tables. Set the same `POWERWATCH_DB_DSN`, `POWERWATCH_DB_USER`, and `POWERWATCH_DB_PASSWORD` for the app and CLI. For the CLI, also set `POWERWATCH_TEST_API_URL` to the test instance's API URL, such as `http://localhost:8080/api`, and `POWERWATCH_TEST_RESET=1`. Then run:

```sh
php tools/test-calc.php
php tools/test-endpoints.php
```

The test runner also requires PHP's cURL extension.
