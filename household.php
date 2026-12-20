<?php

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$username = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageTitle = 'Household';
$activePage = 'household';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Household | PowerWatch</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="household.css">
</head>
<body>
    <div class="app-shell">
        <?php include __DIR__ . '/includes/ewia-sidebar.php'; ?>
        <main class="main">
            <?php include __DIR__ . '/includes/ewia-header.php'; ?>
            <p id="ewiaShellStatus" class="household-message" role="status"></p>
            <div class="page-intro">
                <div><h2 id="householdName">Your household</h2><p id="myRole" hidden></p></div>
            </div>
            <p id="householdStatus" class="household-message" role="status">Loading household…</p>

            <div class="grid household-grid" id="householdContent" hidden>
                <section class="card" aria-labelledby="members-title">
                    <div class="card-heading"><div><h3 id="members-title">Members</h3></div></div>
                    <ul class="household-list" id="memberList"></ul>
                </section>

                <section class="card" aria-labelledby="invites-title">
                    <div class="card-heading"><div><h3 id="invites-title">Invitations received</h3></div></div>
                    <p id="noInvites" class="household-muted" hidden>No pending invitations.</p>
                    <ul class="household-list" id="inviteList"></ul>
                </section>

                <form class="card" id="inviteForm" hidden>
                    <div class="card-heading"><div><h3>Invite a member</h3><p>They can respond from their PowerWatch account.</p></div></div>
                    <div class="field">
                        <label for="invite-email">Email address</label>
                        <input id="invite-email" name="email" type="email" maxlength="100" required>
                    </div>
                    <p id="inviteError" class="household-message error" role="alert"></p>
                    <button class="btn household-submit" type="submit">Send invitation</button>
                </form>
            </div>
            <noscript><p>Enable JavaScript to use household sharing.</p></noscript>
        </main>
    </div>
    <script type="module" src="assets/js/ewia-shell.js"></script>
    <script type="module" src="assets/js/household.js"></script>
</body>
</html>
