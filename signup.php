<?php
// A visitor who is already signed in has no reason to see this page.
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create your account | PowerWatch</title>
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="signup.css">
</head>
<body>
    <div class="auth-page">
        <section class="auth-visual">
            <a class="brand" href="login.php">
                <span>PowerWatch <small>BY EWIA</small></span>
            </a>
            <div class="auth-message">
                <h1>Know before the lights go off.</h1>
                <p>Record your meter and your top-ups, and PowerWatch works out how long your credit will last.</p>
            </div>
        </section>
        <section class="auth-form-side" aria-labelledby="signupHeading">
            <div class="auth-form">
                <h2 id="signupHeading">Create your account</h2>
                <form id="signupForm" action="api/auth/register.php" method="post" novalidate>
                    <div class="field">
                        <label for="su-username">Username</label>
                        <input id="su-username" name="username" type="text" autocomplete="username"
                               minlength="3" maxlength="50" placeholder="e.g. ama_m" required>
                        <p class="hint">Letters, numbers and underscores only.</p>
                    </div>
                    <div class="field">
                        <label for="su-email">Email address</label>
                        <input id="su-email" name="email" type="email" autocomplete="email"
                               placeholder="you@example.com" required>
                    </div>
                    <div class="field">
                        <label for="su-password">Password</label>
                        <input id="su-password" name="password" type="password" autocomplete="new-password"
                               minlength="8" placeholder="At least 8 characters" required>
                    </div>
                    <div class="field">
                        <label for="su-confirm">Confirm password</label>
                        <input id="su-confirm" name="confirmPassword" type="password" autocomplete="new-password"
                               minlength="8" placeholder="Repeat your password" required>
                    </div>

                    <div class="field">
                        <label for="su-role">Who is this account for?</label>
                        <select id="su-role" name="role" required>
                            <option value="student">Student</option>
                            <option value="household_manager">Household manager</option>
                        </select>
                    </div>

                    <h3 class="group-heading">Your meter right now</h3>
                    <p class="hint group-hint">These four answers let PowerWatch estimate your credit from day one.</p>

                    <div class="field">
                        <label for="su-meter">Current meter reading (kWh)</label>
                        <input id="su-meter" name="meterKwh" type="number" min="0" max="999999" step="0.01"
                               placeholder="e.g. 18843" required>
                        <p class="hint">The running total on your meter, not the credit.</p>
                    </div>
                    <div class="field">
                        <label for="su-credit">Credit on your meter now (GH&#8373;)</label>
                        <input id="su-credit" name="openingCreditGhs" type="number" min="0" max="5000" step="0.01"
                               placeholder="e.g. 36.00" required>
                    </div>
                    <div class="field">
                        <label for="su-topup">Usual top-up (GH&#8373;)</label>
                        <input id="su-topup" name="usualTopUpGhs" type="number" min="1" max="5000" step="0.01"
                               placeholder="e.g. 100" required>
                    </div>
                    <div class="field">
                        <label for="su-days">It usually lasts (days)</label>
                        <input id="su-days" name="usualTopUpDays" type="number" min="1" max="90" step="1"
                               placeholder="e.g. 14" required>
                    </div>

                    <button class="btn" type="submit">Create account &rarr;</button>
                </form>
                <noscript><p>Enable JavaScript to create an account.</p></noscript>
                <div class="auth-switch">
                    Already have an account? <a href="login.php">Sign in</a>
                </div>
            </div>
        </section>
    </div>
    <script src="assets/js/api.js"></script>
    <script>
        const signupForm = document.getElementById('signupForm');
        const signupButton = signupForm.querySelector('button[type="submit"]');

        // The API wants these as numbers, not the strings a form always gives.
        const NUMBER_FIELDS = ['meterKwh', 'openingCreditGhs', 'usualTopUpGhs', 'usualTopUpDays'];

        signupForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFieldErrors(signupForm);
            signupButton.disabled = true;

            const result = await api(
                'auth/register.php',
                withNumbers(formValues(signupForm), NUMBER_FIELDS)
            );

            if (result.ok === true) {
                // register.php signs the new account in, so go straight to the dashboard.
                window.location.assign('dashboard.php');
                return;
            }

            showFieldError(signupForm, result.field, result.error);
            signupButton.disabled = false;
        });
    </script>
</body>
</html>
