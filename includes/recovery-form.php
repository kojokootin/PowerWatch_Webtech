<?php $title = $isReset ? 'Reset password' : 'Forgot password'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?> | PowerWatch</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="recovery.css">
</head>
<body>
    <main class="auth-page">
        <section class="auth-visual">
            <a class="brand" href="login.php"><img src="assets/images/logo/powerwatch-mark.svg" alt=""><span>PowerWatch <small>BY EWIA</small></span></a>
            <div class="auth-message"><h1>Get back into PowerWatch.</h1></div>
        </section>
        <section class="auth-form-side" aria-labelledby="recoveryHeading">
            <div class="auth-form">
                <div class="auth-form-tools">
                    <button class="icon-button" id="themeToggle" type="button" aria-label="Dark theme" aria-pressed="false">◐</button>
                </div>
                <h2 id="recoveryHeading"><?= $title ?></h2>
                <?php if ($isReset): ?>
                    <form id="resetForm">
                        <div class="field">
                            <label for="newPassword">New password</label>
                            <input id="newPassword" name="newPassword" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                        </div>
                        <div class="field">
                            <label for="confirmPassword">Confirm new password</label>
                            <input id="confirmPassword" name="confirmPassword" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                        </div>
                        <button class="btn" type="submit">Save new password</button>
                    </form>
                    <p class="auth-switch"><a href="forgot-password.php">Request another reset link</a></p>
                <?php else: ?>
                    <form id="forgotForm">
                        <div class="field">
                            <label for="recoveryEmail">Email address</label>
                            <input id="recoveryEmail" name="email" type="email" autocomplete="email" maxlength="100" required>
                        </div>
                        <button class="btn" type="submit">Send reset link</button>
                    </form>
                <?php endif; ?>
                <p id="recoveryStatus" role="status" class="recovery-status"></p>
                <p class="auth-switch"><a href="login.php">Back to sign in</a></p>
                <noscript><p>Enable JavaScript to reset your password.</p></noscript>
            </div>
        </section>
    </main>
    <script type="module" src="assets/js/recovery.js"></script>
    <script type="module" src="assets/js/ewia-theme.js"></script>
</body>
</html>
