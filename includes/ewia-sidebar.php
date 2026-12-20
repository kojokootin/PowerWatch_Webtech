<?php
$workspacePages = [
    'dashboard' => ['Overview', '⌂', 'dashboard.php'],
    'appliances' => ['Appliances', '▦', 'appliances.php'],
    'tracker' => ['Electricity tracker', '◷', 'tracker.php'],
    'history' => ['History', '◷', 'history.php'],
    'reader' => ['Smart reader', '◉', 'reader.php'],
    'household' => ['Household', '⌂', 'household.php']
];
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="dashboard.php"><img src="assets/images/logo/powerwatch-mark.svg" alt=""><span>PowerWatch<small>BY EWIA</small></span></a>
    <div class="side-label">WORKSPACE</div>
    <nav class="nav-links" aria-label="Workspace">
        <?php foreach ($workspacePages as $key => [$label, $symbol, $url]): ?>
            <a href="<?= $url ?>" <?= $activePage === $key ? 'class="active" aria-current="page"' : '' ?>><span aria-hidden="true"><?= $symbol ?></span> <?= $label ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="side-label side-label-bottom">ACCOUNT</div>
    <nav class="nav-links" aria-label="Account">
        <a href="profile.php" <?= $activePage === 'profile' ? 'class="active" aria-current="page"' : '' ?>><span aria-hidden="true">♙</span> Profile</a>
        <a href="settings.php" <?= $activePage === 'settings' ? 'class="active" aria-current="page"' : '' ?>><span aria-hidden="true">⚙</span> Settings</a>
    </nav>
    <div class="sidebar-bottom">
        <button class="logout-link" id="ewiaLogout" type="button"><span aria-hidden="true">↪</span> Log out</button>
        <div class="sidebar-credit">POWERWATCH · EWIA</div>
    </div>
</aside>
