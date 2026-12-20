<?php

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$username = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageTitle = 'Settings';
$activePage = 'settings';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings | PowerWatch</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="recovery.css">
</head>
<body>
    <div class="app-shell">
        <?php include __DIR__ . '/includes/ewia-sidebar.php'; ?>
        <main class="main">
            <?php include __DIR__ . '/includes/ewia-header.php'; ?>
            <p id="ewiaShellStatus" class="recovery-status" role="status"></p>
            <article class="card recovery-card">
                <div class="card-heading"><div><h3>Appearance</h3><p>Choose a comfortable viewing experience.</p></div></div>
                <button class="btn btn-ghost" id="themeToggleSettings" type="button">Switch theme</button>
            </article>
            <article class="card recovery-card">
                <div class="card-heading"><div><h3>Delete account</h3><p>This permanently deletes your account and its records.</p></div></div>
                <button class="btn btn-secondary" type="button" id="openDeleteAccount">Delete account</button>
            </article>
            <dialog class="card delete-account-dialog" id="deleteAccountDialog" aria-labelledby="deleteAccountTitle">
                <form id="deleteAccountForm">
                    <div class="card-heading">
                        <div>
                            <h3 id="deleteAccountTitle">Permanently delete your account?</h3>
                            <p>Enter your current password to confirm. This can’t be undone.</p>
                        </div>
                    </div>
                    <div class="field">
                        <label for="deletePassword">Current password</label>
                        <input id="deletePassword" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <p id="recoveryStatus" role="status" class="recovery-status"></p>
                    <div class="recovery-actions">
                        <button class="btn btn-secondary" id="cancelDeleteAccount" type="button">Cancel</button>
                        <button class="btn delete-confirmation" type="submit">Permanently delete account</button>
                    </div>
                </form>
            </dialog>
        </main>
    </div>
    <script type="module" src="assets/js/ewia-shell.js"></script>
    <script type="module" src="assets/js/recovery.js"></script>
</body>
</html>
