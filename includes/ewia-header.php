<header class="topbar">
    <div class="topbar-left">
        <button class="icon-button mobile-menu" id="menuToggle" type="button" aria-label="Toggle navigation" aria-controls="sidebar" aria-expanded="false">☰</button>
        <span class="eyebrow">EWIA / ENERGY INSIGHTS</span>
        <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
    </div>
    <div class="topbar-actions">
        <button class="icon-button" id="themeToggle" type="button" aria-label="Dark theme" aria-pressed="false">◐</button>
        <span class="user-chip"><img src="assets/images/profiles/default-avatar.svg" alt=""><span><?= $username ?></span></span>
    </div>
</header>
