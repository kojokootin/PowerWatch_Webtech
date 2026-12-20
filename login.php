<?php

require_once __DIR__ . '/api/lib/login.php';

header('Cache-Control: no-store');

$email = '';
$errorMessage = '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $inputEmail = $_POST['email'] ?? null;
    $email = is_string($inputEmail) ? trim($inputEmail) : '';

    try {
        authenticate($inputEmail, $_POST['password'] ?? null);
        header('Location: dashboard.php', true, 303);
        exit;
    } catch (InvalidArgumentException $error) {
        http_response_code(400);
        $errorMessage = $error->getMessage();
    } catch (LoginThrottleException $error) {
        header('Retry-After: ' . $error->retryAfter);
        http_response_code(429);
        $errorMessage = $error->getMessage();
    } catch (DomainException $error) {
        http_response_code(401);
        $errorMessage = $error->getMessage();
    } catch (PDOException $error) {
        error_log('PowerWatch login: ' . $error->getMessage());
        http_response_code(500);
        $errorMessage = 'The PowerWatch database is unavailable.';
    } catch (RuntimeException $error) {
        http_response_code(500);
        $errorMessage = 'Could not start your sign-in session.';
    }
} elseif ($method !== 'GET') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Welcome back | PowerWatch</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <div class="auth-page">
        <section class="auth-visual">
            <a class="brand" href="login.php">
                <img src="assets/images/logo/powerwatch-mark.svg" alt="">
                <span>PowerWatch <small>BY EWIA</small></span>
            </a>
            <div class="auth-message">
                <h1>See your energy more clearly.</h1>
                <p>Track electricity use and understand your biggest energy consumers.</p>
            </div>
        </section>
        <section class="auth-form-side" aria-labelledby="loginHeading">
            <div class="auth-form">
                <div class="auth-form-tools">
                    <button class="icon-button" id="themeToggle" type="button" aria-label="Dark theme" aria-pressed="false">◐</button>
                </div>
                <h2 id="loginHeading">Welcome back</h2>
                <?php if (($_GET['account'] ?? '') === 'deleted'): ?>
                    <p role="status">Your account has been deleted.</p>
                <?php endif; ?>
                <form action="login.php" method="post">
                    <div class="field">
                        <label for="loginEmail">Email address</label>
                        <input id="loginEmail" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" type="email" autocomplete="username" required>
                    </div>
                    <div class="field">
                        <label for="loginPassword">Password</label>
                        <input id="loginPassword" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <?php if ($errorMessage !== ''): ?>
                        <p id="loginError" class="auth-error" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <button class="btn" type="submit">Sign in →</button>
                </form>
                <p class="auth-switch"><a href="forgot-password.php">Forgot password?</a></p>
                <div class="auth-switch">
                    New to PowerWatch? <a href="signup.php">Create an account</a>
                </div>
            </div>
        </section>
    </div>
    <script type="module" src="assets/js/ewia-theme.js"></script>
</body>
</html>
