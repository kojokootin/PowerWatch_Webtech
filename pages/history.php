<?php
$pageTitle = 'History';
$activePage = 'history';
?>
<!DOCTYPE html>
<html lang="en">
 <head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>
   History | PowerWatch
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
       Activity history
      </h2>
      <p>
       Review the meter readings and top-ups recorded for this household.
      </p>
     </div>
     <button class="btn btn-secondary" onclick="showToast('Your history is ready to review.')">
      ↓ Export history
     </button>
    </div>
    <article class="card">
     <div class="card-heading">
      <div>
       <h3>
        Recent entries
       </h3>
       <p>
        Illustrative sample records
       </p>
      </div>
      <select class="select-mini">
       <option>
        All activity
       </option>
       <option>
        Meter readings
       </option>
       <option>
        Top-ups
       </option>
      </select>
     </div>
     <div class="table-wrap">
      <table>
       <thead>
        <tr>
         <th>
          DATE
         </th>
         <th>
          TYPE
         </th>
         <th>
          DETAIL
         </th>
         <th>
          VALUE
         </th>
         <th>
          STATUS
         </th>
        </tr>
       </thead>
       <tbody>
        <tr>
         <td>
          Dec 5, 2026
         </td>
         <td>
          Top-up
         </td>
         <td>
          Prepaid electricity
         </td>
         <td>
          GH₵50.00
         </td>
         <td>
          <span class="status">
           Recorded
          </span>
         </td>
        </tr>
        <tr>
         <td>
          Dec 4, 2026
         </td>
         <td>
          Meter reading
         </td>
         <td>
          Cumulative meter value
         </td>
         <td>
          1,284 kWh
         </td>
         <td>
          <span class="status">
           Recorded
          </span>
         </td>
        </tr>
        <tr>
         <td>
          Nov 28, 2026
         </td>
         <td>
          Top-up
         </td>
         <td>
          Prepaid electricity
         </td>
         <td>
          GH₵100.00
         </td>
         <td>
          <span class="status">
           Recorded
          </span>
         </td>
        </tr>
        <tr>
         <td>
          Nov 25, 2026
         </td>
         <td>
          Meter reading
         </td>
         <td>
          Cumulative meter value
         </td>
         <td>
          1,260 kWh
         </td>
         <td>
          <span class="status">
           Recorded
          </span>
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
