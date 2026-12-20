<?php
/**
 * Task 12.4 - profile page.
 *
 * Shows the account details from api/user/profile.php, and carries the two
 * forms that change them: profile-update.php and change-password.php.
 */

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$username = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My profile | PowerWatch</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="account.css">
</head>
<body>
    <header class="topbar">
        <div class="wrap">
            <span class="wordmark">PowerWatch</span>
            <nav aria-label="Account navigation" class="account">
                <a href="dashboard.php">Dashboard</a>
                <a href="appliances.php">Appliances</a>
                <a href="reader.php">Smart reader</a>
                <a href="household.php">Household</a>
                <a href="history.php">History</a>
                <a href="settings.php">Settings</a>
                <span><?= $username ?></span>
            </nav>
        </div>
    </header>

    <main class="wrap">
        <div class="overview"><h1>My profile</h1></div>

        <div class="figures">
            <div class="card">
                <h2>Member since</h2>
                <p class="value" id="profile-since">—</p>
                <p class="muted" id="profile-role"></p>
            </div>
            <div class="card">
                <h2>What you have recorded</h2>
                <p class="value" id="profile-readings">—</p>
                <p class="muted" id="profile-topups"></p>
            </div>
        </div>

        <div class="account-layout">
            <form class="card tracker-form" id="profile-form" aria-labelledby="profile-form-title">
                <h2 id="profile-form-title">Account details</h2>
                <label for="profile-username">Username</label>
                <input id="profile-username" name="username" maxlength="50" required>
                <label for="profile-email">Email address</label>
                <input id="profile-email" name="email" type="email" maxlength="100" required>
                <div class="form-actions">
                    <button id="save-profile" type="submit" disabled>Save details</button>
                </div>
                <p id="profile-status" class="form-status" role="status">Loading your profile…</p>
            </form>

            <form class="card tracker-form" id="password-form" aria-labelledby="password-form-title">
                <h2 id="password-form-title">Change password</h2>
                <label for="current-password">Current password</label>
                <input id="current-password" name="currentPassword" type="password" autocomplete="current-password" required>
                <label for="new-password">New password</label>
                <input id="new-password" name="newPassword" type="password" minlength="8" autocomplete="new-password" required>
                <label for="confirm-password">Confirm new password</label>
                <input id="confirm-password" name="confirmPassword" type="password" minlength="8" autocomplete="new-password" required>
                <div class="form-actions">
                    <button id="save-password" type="submit">Change password</button>
                </div>
                <p id="password-status" class="form-status" role="status">At least 8 characters.</p>
            </form>
        </div>

        <noscript><p>Enable JavaScript to view your profile.</p></noscript>
    </main>
    <script type="module" src="assets/js/profile.js"></script>
</body>
</html>
