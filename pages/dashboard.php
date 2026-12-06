<?php
$pageTitle = 'Overview';
$activePage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
 <head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>
   Overview | PowerWatch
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
       Good morning, Alex
      </h2>
      <p>
       Here's what's happening with your household energy.
      </p>
     </div>
     <span class="date-label">
      Saturday, 5 December 2026
     </span>
    </div>

    <section class="grid stats-grid">
     <article class="card stat-card">
      <div class="stat-top">
       Current power
       <span class="stat-icon">
        ϟ
       </span>
      </div>
      <div class="stat-value">
       1,240
       <small>
        W
       </small>
      </div>
      <div class="stat-foot">
       <span class="positive">
        ● Live simulation
       </span>
       · Updated just now
      </div>
     </article>
     <article class="card stat-card">
      <div class="stat-top">
       Energy used today
       <span class="stat-icon">
        ▤
       </span>
      </div>
      <div class="stat-value">
       5.8
       <small>
        kWh
       </small>
      </div>
      <div class="stat-foot">
       <span class="positive">
        ↓ 8%
       </span>
       compared with yesterday
      </div>
     </article>
     <article class="card stat-card">
      <div class="stat-top">
       Estimated credit
       <span class="stat-icon">
        ₵
       </span>
      </div>
      <div class="stat-value">
       ₵42.50
      </div>
      <div class="stat-foot">
      Last updated today
      </div>
     </article>
     <article class="card stat-card">
      <div class="stat-top">
       Estimated days left
       <span class="stat-icon">
        ◷
       </span>
      </div>
      <div class="stat-value">
       6
       <small>
        days
       </small>
      </div>
      <div class="stat-foot">
       Based on recent average usage
      </div>
     </article>
    </section>
    <section class="grid content-grid">
     <article class="card">
      <div class="card-heading">
       <div>
        <h3>
         Energy consumption
        </h3>
        <p>
         Daily household usage · kWh
        </p>
       </div>
       <select class="select-mini">
        <option>
         This week
        </option>
        <option>
         This month
        </option>
       </select>
      </div>
      <div class="chart-wrap">
       <canvas id="usageChart">
       </canvas>
      </div>
      <div class="chart-legend">
       <span>
        <i class="legend-dot">
        </i>
        This week
       </span>
       <span>
        <i class="legend-dot yellow">
        </i>
        Previous week
       </span>
      </div>
     </article>
     <article class="card">
      <div class="card-heading">
       <div>
        <h3>
         Monthly budget
        </h3>
        <p>
         Top-up spending against your target
        </p>
       </div>
       <span class="status">
        On track
       </span>
      </div>
      <div class="usage-ring">
       <div class="ring">
        <div class="ring-inner">
         <strong>
          60%
         </strong>
         <span>
          of budget used
         </span>
        </div>
       </div>
      </div>
      <div class="ring-key">
       <div class="ring-row">
        <span>
         Top-ups recorded
        </span>
        <strong>
         ₵150.00
        </strong>
       </div>
       <div class="ring-row">
        <span>
         Monthly budget
        </span>
        <strong>
         ₵250.00
        </strong>
       </div>
       <div class="ring-row">
        <span>
         Remaining budget
        </span>
        <strong>
         ₵100.00
        </strong>
       </div>
      </div>
     </article>
    </section>
    <section class="grid content-grid">
     <article class="card">
      <div class="card-heading">
       <div>
        <h3>
         Top energy consumers
        </h3>
        <p>
         Appliance-level simulated energy use today
        </p>
       </div>
       <a class="text-link" href="appliances.php">
        View all →
       </a>
      </div>
      <div class="appliance-list" id="applianceList">
      </div>
     </article>
     <article class="card">
      <div class="card-heading">
       <div>
        <h3>
         Recent activity
        </h3>
        <p>
         Your latest tracker entries
        </p>
       </div>
       <a class="text-link" href="history.php">
        View history →
       </a>
      </div>
      <div class="activity-list">
       <div class="activity-item">
        <div class="activity-left">
         <div class="activity-bullet">
          ₵
         </div>
         <div>
          <strong>
           Prepaid top-up
          </strong>
          <small>
           Today · 9:15 AM
          </small>
         </div>
        </div>
        <div class="activity-amount">
         +₵50.00
        </div>
       </div>
       <div class="activity-item">
        <div class="activity-left">
         <div class="activity-bullet">
          ▤
         </div>
         <div>
          <strong>
           Meter reading
          </strong>
          <small>
           Yesterday · 6:30 PM
          </small>
         </div>
        </div>
        <div class="activity-amount">
         1,284 kWh
        </div>
       </div>
       <div class="activity-item">
        <div class="activity-left">
         <div class="activity-bullet">
          ₵
         </div>
         <div>
          <strong>
           Prepaid top-up
          </strong>
          <small>
           Nov 28 · 2:10 PM
          </small>
         </div>
        </div>
        <div class="activity-amount">
         +₵100.00
        </div>
       </div>
      </div>
     </article>
    </section>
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
