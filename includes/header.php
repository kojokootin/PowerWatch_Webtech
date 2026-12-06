<?php
$pageTitle = $pageTitle ?? 'PowerWatch';
$activePage = $activePage ?? '';
?>
<header class="topbar">
  <div class="topbar-left">
    <button class="icon-button mobile-menu" id="menuToggle" aria-label="Toggle navigation">☰</button>
    <span class="eyebrow">EWIA / ENERGY INSIGHTS</span>
    <h1><?= htmlspecialchars($pageTitle) ?></h1>
  </div>
  <div class="topbar-actions">
    <span class="demo-pill"><span class="pulse-dot"></span> Demo data</span>
    <button class="icon-button" id="themeToggle" aria-label="Switch colour theme" title="Switch theme">◐</button>
    <a class="user-chip" href="profile.php"><img src="../assets/images/profiles/default-avatar.svg" alt=""><span>Alex Morgan</span></a>
  </div>
</header>
