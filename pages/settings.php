<?php
$pageTitle = 'Settings';
$activePage = 'settings';
?>
<!DOCTYPE html>
<html lang="en">
 <head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>
   Settings | PowerWatch
  </title>
  <link href="../assets/css/style.css" rel="stylesheet"/>
 </head>
 <body>
  <div class="app-shell">
   <?php include '../includes/sidebar.php'; ?>
   <main class="main">
    <?php include '../includes/header.php'; ?>
    <div class="page-intro">
     <div>
      <h2>
       Preferences
      </h2>
      <p>
       Manage how PowerWatch looks and communicates with you.
      </p>
     </div>
    </div>
    <article class="card">
     <div class="card-heading">
      <div>
       <h3>
        Appearance
       </h3>
       <p>
        Choose a comfortable viewing experience.
       </p>
      </div>
     </div>
     <div class="settings-row">
      <div>
       <strong>
        Colour theme
       </strong>
       <small>
        Switch between light and dark appearance.
       </small>
      </div>
      <button class="btn btn-ghost" id="themeToggleSettings" onclick="document.getElementById('themeToggle').click()">
       Switch theme ◐
      </button>
     </div>
     <div class="settings-row">
      <div>
       <strong>
        Energy usage alerts
       </strong>
       <small>
        Notify me when usage is unusually high.
       </small>
      </div>
      <button aria-label="Toggle alerts" class="switch" onclick="this.classList.toggle('off');showToast('Preference updated for this demo.')">
      </button>
     </div>
     <div class="settings-row">
      <div>
       <strong>
        Weekly summary
       </strong>
       <small>
        Receive a weekly household usage summary.
       </small>
      </div>
      <button aria-label="Toggle weekly summary" class="switch" onclick="this.classList.toggle('off');showToast('Preference updated for this demo.')">
      </button>
     </div>
    </article>
    <article class="card" style="margin-top:17px">
     <div class="card-heading">
      <div>
       <h3>
        About PowerWatch
       </h3>
       <p>
        Project prototype developed by EWIA.
       </p>
      </div>
     </div>
     <p style="color:var(--muted);font-size:12px">
      PowerWatch helps households understand electricity consumption, track prepaid spending, and identify energy-intensive appliances. Appliance readings in this prototype are simulated.
     </p>
    </article>
   </main>
  </div>
  <div class="toast" id="toast">
  </div>
  <script src="../assets/js/main.js">
  </script>
  <script src="../assets/js/dashboard.js">
  </script>
 </body>
</html>
