<?php
/**
 * The one header every signed-in page uses, so all ten look the same.
 *
 * Include it after includes/require-login.php, which provides
 * $currentUsername. Set $activePage first to mark the current link.
 */
$activePage = $activePage ?? '';
$navPages = [
    'dashboard'  => ['Dashboard', 'dashboard.php'],
    'tracker'    => ['Record', 'tracker.php'],
    'history'    => ['History', 'history.php'],
    'appliances' => ['Appliances', 'appliances.php'],
    'reader'     => ['Smart reader', 'reader.php'],
    'household'  => ['Household', 'household.php'],
    'profile'    => ['Profile', 'profile.php'],
    'settings'   => ['Settings', 'settings.php'],
];
?>
<header class="topbar">
    <div class="wrap">
        <span class="wordmark">PowerWatch</span>
        <nav class="account" aria-label="Main navigation">
            <?php foreach ($navPages as $key => [$label, $url]): ?>
                <a href="<?= $url ?>"<?= $activePage === $key ? ' class="here" aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
            <span><?= htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <button class="logout" id="sign-out" type="button">Sign out</button>
        </nav>
    </div>
</header>
