<aside class="sidebar" id="sidebar">
  <a class="brand" href="dashboard.php"><img src="../assets/images/logo/powerwatch-mark.svg" alt=""><span>PowerWatch<small>BY EWIA</small></span></a>
  <div class="side-label">WORKSPACE</div>
  <nav class="nav-links">
    <a class="<?= $activePage==='dashboard'?'active':'' ?>" href="dashboard.php"><span>⌂</span> Overview</a>
    <a class="<?= $activePage==='appliances'?'active':'' ?>" href="appliances.php"><span>▦</span> Appliances</a>
    <a class="<?= $activePage==='tracker'?'active':'' ?>" href="tracker.php"><span>◷</span> Electricity tracker</a>
    <a class="<?= $activePage==='history'?'active':'' ?>" href="history.php"><span>▤</span> History</a>
  </nav>
  <div class="side-label side-label-bottom">ACCOUNT</div>
  <nav class="nav-links">
    <a class="<?= $activePage==='profile'?'active':'' ?>" href="profile.php"><span>◎</span> My profile</a>
    <a class="<?= $activePage==='settings'?'active':'' ?>" href="settings.php"><span>⚙</span> Settings</a>
  </nav>
  <div class="sidebar-bottom">
    <div class="help-card"><strong>Power smarter.</strong><p>Small insights can make a big difference.</p></div>
    <a class="logout-link" href="login.php" id="logoutLink"><span>↪</span> Log out <small>Demo</small></a>
    <div class="sidebar-credit">POWERWATCH · EWIA</div>
  </div>
</aside>
