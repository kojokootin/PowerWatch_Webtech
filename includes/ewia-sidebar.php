<?php
$workspacePages = [
    'dashboard' => ['Overview', '⌂', 'dashboard.php'],
    'tracker' => ['Record', '◷', 'tracker.php'],
    'history' => ['History', '◴', 'history.php'],
    'appliances' => ['Appliances', '▦', 'appliances.php'],
    'reader' => ['Smart reader', '◉', 'reader.php'],
    'household' => ['Household', '⌂', 'household.php']
];

$accountPages = [
    'profile' => ['Profile', '◍', 'profile.php'],
    'settings' => ['Settings', '⚙', 'settings.php']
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
    <div class="side-label">ACCOUNT</div>
    <nav class="nav-links" aria-label="Account">
        <?php foreach ($accountPages as $key => [$label, $symbol, $url]): ?>
            <a href="<?= $url ?>" <?= $activePage === $key ? 'class="active" aria-current="page"' : '' ?>><span aria-hidden="true"><?= $symbol ?></span> <?= $label ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <button class="logout-link" id="ewiaLogout" type="button"><span aria-hidden="true">↪</span> Log out</button>
        <div class="sidebar-credit">POWERWATCH · EWIA</div>
    </div>
</aside>
