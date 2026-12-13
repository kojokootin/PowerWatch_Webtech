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
    <title>Welcome back | PowerWatch</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <div class="auth-page">
        <section class="auth-visual">
            <a class="brand" href="login.php">
                <span>PowerWatch <small>BY EWIA</small></span>
            </a>
            <div class="auth-message">
                <h1>See your energy more clearly.</h1>
                <p>Track electricity use and understand your biggest energy consumers.</p>
            </div>
        </section>
        <section class="auth-form-side" aria-labelledby="loginHeading">
            <div class="auth-form">
                <h2 id="loginHeading">Welcome back</h2>
                <form id="loginForm" action="api/auth/login.php" method="post">
                    <div class="field">
                        <label for="loginEmail">Email address</label>
                        <input id="loginEmail" name="email" type="email" autocomplete="username" required>
                    </div>
                    <div class="field">
                        <label for="loginPassword">Password</label>
                        <input id="loginPassword" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <button class="btn" type="submit">Sign in →</button>
                </form>
                <noscript><p>Enable JavaScript to sign in.</p></noscript>
                <div class="auth-switch">
                    New to PowerWatch? <a href="signup.php">Create an account</a>
                </div>
            </div>
        </section>
    </div>
    <script src="assets/js/api.js"></script>
    <script>
        const signInForm = document.getElementById('loginForm');
        const submitButton = signInForm.querySelector('button[type="submit"]');

        signInForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFieldErrors(signInForm);
            submitButton.disabled = true;

            const result = await api('auth/login.php', formValues(signInForm));

            if (result.ok === true) {
                window.location.assign('dashboard.php');
                return;
            }

            showFieldError(signInForm, result.field, result.error);
            submitButton.disabled = false;
        });
    </script>
</body>
</html>
