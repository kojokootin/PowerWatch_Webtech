<?php
$pageTitle = 'Electricity tracker';
$activePage = 'tracker';
?>
<!DOCTYPE html>
<html lang="en">
 <head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>
   Electricity tracker | PowerWatch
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
       Track your electricity
      </h2>
      <p>
       Record meter readings and prepaid top-ups to understand your spending.
      </p>
     </div>
    </div>
    <div class="notice">
     A top-up records money paid. Consumption is calculated from the difference between cumulative meter readings.
    </div>
    <section class="grid content-grid">
     <article class="card">
      <div class="card-heading">
       <div>
        <h3>
         Log a meter reading
        </h3>
        <p>
         Enter the cumulative value shown on your meter.
        </p>
       </div>
      </div>
      <form data-demo-form="" data-success="Meter reading saved in this frontend demo.">
       <div class="form-grid">
        <div class="field full">
         <label>
          Meter reading (kWh)
         </label>
         <input min="0" placeholder="e.g. 1289.50" required="" step="0.01" type="number"/>
        </div>
        <div class="field">
         <label>
          Date
         </label>
         <input required="" type="date"/>
        </div>
        <div class="field">
         <label>
          Note (optional)
         </label>
         <input placeholder="e.g. Evening reading" type="text"/>
        </div>
        <div class="field full">
         <button class="btn" type="submit">
          Save meter reading
         </button>
        </div>
       </div>
      </form>
     </article>
     <article class="card">
      <div class="card-heading">
       <div>
        <h3>
         Record a top-up
        </h3>
        <p>
         Track how much you spend on prepaid electricity.
        </p>
       </div>
      </div>
      <form data-demo-form="" data-success="Top-up saved in this frontend demo.">
       <div class="form-grid">
        <div class="field full">
         <label>
          Amount (GH₵)
         </label>
         <input min="0.01" placeholder="e.g. 50.00" required="" step="0.01" type="number"/>
        </div>
        <div class="field">
         <label>
          Date
         </label>
         <input required="" type="date"/>
        </div>
        <div class="field">
         <label>
          Reference (optional)
         </label>
         <input placeholder="Transaction reference" type="text"/>
        </div>
        <div class="field full">
         <button class="btn" type="submit">
          Record top-up
         </button>
        </div>
       </div>
      </form>
     </article>
    </section>
    <article class="card">
     <div class="card-heading">
      <div>
       <h3>
        Budget settings
       </h3>
       <p>
        Set a monthly spending target.
       </p>
      </div>
     </div>
     <form data-demo-form="" data-success="Budget saved in this frontend demo.">
      <div class="form-grid">
       <div class="field">
        <label>
         Monthly budget (GH₵)
        </label>
        <input min="1" placeholder="250.00" required="" step="0.01" type="number"/>
       </div>
       <div class="field">
        <label>
         Electricity tariff (GH₵ per kWh)
        </label>
        <input min="0" placeholder="Enter your tariff" required="" step="0.0001" type="number"/>
       </div>
       <div class="field full">
        <button class="btn" type="submit">
         Save budget
        </button>
       </div>
      </div>
     </form>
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
