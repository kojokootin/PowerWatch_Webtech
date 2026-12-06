<?php
$pageTitle = 'Appliances';
$activePage = 'appliances';
?>
<!DOCTYPE html>
<html lang="en">
 <head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>
   Appliances | PowerWatch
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
       Appliance insights
      </h2>
      <p>
       Understand which devices contribute most to household energy use.
      </p>
     </div>
     <button class="btn" onclick="showToast('Simulation refreshed (demo).')">
      ↻ Refresh readings
     </button>
    </div>
    <section class="grid stats-grid">
     <article class="card stat-card">
      <div class="stat-top">
       Household power now
       <span class="stat-icon">
        ϟ
       </span>
      </div>
      <div class="stat-value">
       1,240 W
      </div>
      <div class="stat-foot">
       Instantaneous power draw
      </div>
     </article>
     <article class="card stat-card">
      <div class="stat-top">
       Energy today
       <span class="stat-icon">
        ▤
       </span>
      </div>
      <div class="stat-value">
       20.9 kWh
      </div>
      <div class="stat-foot">
       Accumulated simulated energy
      </div>
     </article>
     <article class="card stat-card">
      <div class="stat-top">
       Devices active
       <span class="stat-icon">
        ◉
       </span>
      </div>
      <div class="stat-value">
       3
       <small>
        of 5
       </small>
      </div>
      <div class="stat-foot">
       Currently switched on in simulation
      </div>
     </article>
     <article class="card stat-card">
      <div class="stat-top">
       Highest consumer
       <span class="stat-icon">
        ↑
       </span>
      </div>
      <div class="stat-value">
       AC
      </div>
      <div class="stat-foot">
       8.4 kWh used today
      </div>
     </article>
    </section>
    <article class="card">
     <div class="card-heading">
      <div>
       <h3>
        Appliance breakdown
       </h3>
       <p>
        Ranked by energy used today · current power shown separately
       </p>
      </div>
      <span class="demo-pill">
       Sample household
      </span>
     </div>
     <div class="table-wrap">
      <table>
       <thead>
        <tr>
         <th>
          APPLIANCE
         </th>
         <th>
          STATUS
         </th>
         <th>
          POWER NOW
         </th>
         <th>
          ENERGY TODAY
         </th>
         <th>
          SHARE
         </th>
        </tr>
       </thead>
       <tbody>
        <tr>
         <td>
          ❄   Air conditioner
         </td>
         <td>
          <span class="status">
           On
          </span>
         </td>
         <td>
          920 W
         </td>
         <td>
          8.4 kWh
         </td>
         <td>
          40%
         </td>
        </tr>
        <tr>
         <td>
          ▣   Refrigerator
         </td>
         <td>
          <span class="status">
           On
          </span>
         </td>
         <td>
          115 W
         </td>
         <td>
          5.2 kWh
         </td>
         <td>
          25%
         </td>
        </tr>
        <tr>
         <td>
          ♨   Water heater
         </td>
         <td>
          <span class="status off">
           Off
          </span>
         </td>
         <td>
          0 W
         </td>
         <td>
          3.8 kWh
         </td>
         <td>
          18%
         </td>
        </tr>
        <tr>
         <td>
          ▭   Television
         </td>
         <td>
          <span class="status">
           On
          </span>
         </td>
         <td>
          85 W
         </td>
         <td>
          2.1 kWh
         </td>
         <td>
          10%
         </td>
        </tr>
        <tr>
         <td>
          ☕   Electric kettle
         </td>
         <td>
          <span class="status off">
           Off
          </span>
         </td>
         <td>
          0 W
         </td>
         <td>
          1.4 kWh
         </td>
         <td>
          7%
         </td>
        </tr>
       </tbody>
      </table>
     </div>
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
