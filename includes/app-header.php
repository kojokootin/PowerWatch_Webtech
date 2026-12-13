<?php
/**
 * Top bar for signed-in pages (task 8.6).
 *
 * Expects require-login.php to have run first, which sets $currentUsername.
 * Set $currentPage to 'dashboard' or 'tracker' before including this, so the
 * current link can be marked for screen readers as well as by colour.
 */

$currentPage = $currentPage ?? '';
$safeUsername = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<header class="topbar">
    <div class="wrap">
        <span class="wordmark">PowerWatch</span>
        <nav class="mainnav" aria-label="Main">
            <a href="dashboard.php"<?= $currentPage === 'dashboard' ? ' aria-current="page"' : '' ?>>Dashboard</a>
            <a href="tracker.php"<?= $currentPage === 'tracker' ? ' aria-current="page"' : '' ?>>Record</a>
            <a href="login.php" id="logoutLink">Log out</a>
        </nav>
        <span class="account">Signed in as <?= $safeUsername ?></span>
    </div>
</header>
