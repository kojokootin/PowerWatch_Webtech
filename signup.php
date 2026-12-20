<?php require_once __DIR__ . '/api/config/app.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create an account | PowerWatch</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="signup.css">
</head>
<body>
    <main class="auth-page signup-page">
        <section class="auth-visual">
            <a class="brand" href="login.php"><img src="assets/images/logo/powerwatch-mark.svg" alt=""><span>PowerWatch <small>BY EWIA</small></span></a>
            <div class="auth-message">
                <h1>Understand your energy use.</h1>
                <p>Enter your current meter reading and track your household electricity and top-ups.</p>
            </div>
        </section>
        <section class="auth-form-side" aria-labelledby="signupHeading">
            <div class="auth-form">
                <div class="auth-form-tools">
                    <button class="icon-button" id="themeToggle" type="button" aria-label="Dark theme" aria-pressed="false">◐</button>
                </div>
                <h2 id="signupHeading">Create an account</h2>
                <form id="signup-form" action="api/auth/register.php" method="post">
                    <fieldset>
                        <legend>Account details</legend>
                        <div class="signup-fields">
                            <div class="field">
                                <label for="username">Username</label>
                                <input id="username" name="username" autocomplete="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9_]{3,50}" aria-describedby="usernameHint" required>
                                <small id="usernameHint">3–50 letters, numbers, or underscores.</small>
                            </div>
                            <div class="field">
                                <label for="email">Email address</label>
                                <input id="email" name="email" type="email" autocomplete="email" maxlength="100" required>
                            </div>
                            <div class="field">
                                <label for="password">Password</label>
                                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" aria-describedby="passwordHint" required>
                                <small id="passwordHint">At least 8 characters.</small>
                            </div>
                            <div class="field">
                                <label for="confirmPassword">Confirm password</label>
                                <input id="confirmPassword" name="confirmPassword" type="password" autocomplete="new-password" minlength="8" required>
                            </div>
                            <div class="field">
                                <label for="role">Who is this for?</label>
                                <select id="role" name="role" required>
                                    <option value="">Select an account type</option>
                                    <option value="student">Student</option>
                                    <option value="household_manager">Household manager</option>
                                </select>
                            </div>
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend>Meter and top-ups</legend>
                        <div class="signup-fields">
                            <div class="field">
                                <label for="meterId">Meter ID (optional)</label>
                                <input id="meterId" name="meterId" maxlength="32" pattern="[A-Za-z0-9][A-Za-z0-9\-]{0,31}" aria-describedby="meterIdHint">
                                <small id="meterIdHint">Use the ID printed on your meter. Letters, numbers, and hyphens are accepted.</small>
                            </div>
                            <div class="field">
                                <label for="meterKwh">Current meter reading (kWh)</label>
                                <input id="meterKwh" name="meterKwh" aria-describedby="meterHint" type="number" min="0" max="999999" step="0.01" required>
                                <small id="meterHint">Enter the running kWh total displayed on your meter.</small>
                            </div>
                            <div class="field">
                                <label for="openingCreditGhs">Credit on your meter now (GH₵)</label>
                                <input id="openingCreditGhs" name="openingCreditGhs" type="number" min="0" max="5000" step="0.01" required>
                            </div>
                            <div class="field">
                                <label for="usualTopUpGhs">Usual top-up (GH₵)</label>
                                <input id="usualTopUpGhs" name="usualTopUpGhs" type="number" min="1" max="5000" step="0.01" required>
                            </div>
                            <div class="field">
                                <label for="usualTopUpDays">It usually lasts (days)</label>
                                <input id="usualTopUpDays" name="usualTopUpDays" type="number" min="1" max="90" step="1" required>
                            </div>
                        </div>
                    </fieldset>
                    <p class="signup-error" id="signup-error" role="alert"></p>
                    <button class="btn" type="submit">Create account →</button>
                </form>
                <noscript><p>Enable JavaScript to create an account.</p></noscript>
                <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
            </div>
        </section>
    </main>
    <script type="module" src="assets/js/signup.js"></script>
    <script type="module" src="assets/js/ewia-theme.js"></script>
</body>
</html>
