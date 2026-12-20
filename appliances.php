<?php

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$username = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageTitle = 'Appliances';
$activePage = 'appliances';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Appliances | PowerWatch</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="appliances.css">
</head>
<body>
    <div class="app-shell">
        <?php include __DIR__ . '/includes/ewia-sidebar.php'; ?>
        <main class="main">
            <?php include __DIR__ . '/includes/ewia-header.php'; ?>
            <p id="ewiaShellStatus" class="form-status" role="status"></p>
            <div class="page-intro"><div><h2>Appliance insights</h2><p>See each device’s estimated energy use and monthly cost.</p></div></div>
            <p class="notice appliance-banner">Estimates from the watts and hours you entered. Your meter only measures the total.</p>
            <div class="appliance-layout">
                <form class="card tracker-form" id="manage-appliance" aria-labelledby="appliance-editor-title">
                    <h3 id="appliance-editor-title">Add an appliance</h3>
                    <div class="field">
                        <label for="managed-name">Appliance name</label>
                        <input id="managed-name" name="name" maxlength="60" required>
                    </div>
                    <div class="field">
                        <label for="managed-category">Category</label>
                        <select id="managed-category" name="category">
                            <option value="other">Other</option>
                            <option value="cooling">Cooling</option>
                            <option value="cooking">Cooking</option>
                            <option value="lighting">Lighting</option>
                            <option value="entertainment">Entertainment</option>
                            <option value="charging">Charging</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="managed-power">Power rating (W)</label>
                        <input id="managed-power" name="ratedPowerW" type="number" min="1" max="10000" step="1" required>
                    </div>
                    <div class="field">
                        <label for="managed-hours">Hours used per day</label>
                        <input id="managed-hours" name="hoursPerDay" type="number" min="0" max="24" step="0.1" required>
                    </div>
                    <div class="field">
                        <label for="managed-quantity">Quantity</label>
                        <input id="managed-quantity" name="quantity" type="number" min="1" max="50" step="1" value="1" required>
                    </div>
                    <div class="appliance-actions">
                        <button class="btn" id="save-appliance" type="submit" disabled>Add appliance</button>
                        <button id="cancel-appliance-edit" type="button" class="btn btn-secondary" hidden>Cancel edit</button>
                    </div>
                    <p id="appliance-editor-status" class="form-status" role="status"></p>
                </form>

                <section aria-labelledby="appliance-estimates-title">
                    <div class="card appliance-total">
                        <h3 id="appliance-estimates-title">Estimated total</h3>
                        <p id="appliance-total" class="stat-value" hidden></p>
                        <p id="appliance-total-detail" class="muted"></p>
                        <p id="appliance-manage-status" class="form-status" role="status">Loading appliances…</p>
                    </div>
                    <div id="managed-appliances" class="appliance-cards"></div>
                </section>
            </div>
            <noscript><p>Enable JavaScript to manage appliances.</p></noscript>
        </main>
    </div>
    <script type="module" src="assets/js/ewia-shell.js"></script>
    <script type="module" src="assets/js/manage-appliances.js"></script>
</body>
</html>
