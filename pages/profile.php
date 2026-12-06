<?php
$pageTitle = 'My profile';
$activePage = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>My profile | PowerWatch</title>
    <link href="../assets/css/style.css" rel="stylesheet"/>
</head>
<body>
    <div class="app-shell">
        <?php include '../includes/sidebar.php'; ?>

        <main class="main">
            <?php include '../includes/header.php'; ?>

            <div class="page-intro">
                <div>
                    <h2>Your account</h2>
                    <p>View and update your personal information.</p>
                </div>
            </div>

            <article class="card">

                <!-- Profile picture section -->
                <div class="profile-head">
                    <div class="profile-photo-container">
                        <img
                            id="profilePhoto"
                            class="profile-photo"
                            alt="Your profile picture"
                            src="../assets/images/profiles/default-avatar.svg"
                        />

                        <div class="profile-photo-actions">
                            <label for="profilePhotoInput" class="btn">
                                Change photo
                            </label>

                            <input
                                type="file"
                                id="profilePhotoInput"
                                accept="image/*"
                                hidden
                            />

                            <button
                                type="button"
                                id="removeProfilePhoto"
                                class="btn btn-secondary"
                            >
                                Remove photo
                            </button>
                        </div>
                    </div>

                    <div>
                        <h2>Alex Morgan</h2>
                        <p>alex.morgan@example.com · Household owner</p>
                        <span class="status">Household owner</span>
                    </div>
                </div>

                <!-- Personal information form -->
                <form data-demo-form="" data-success="Your profile changes have been received.">
                    <div class="form-grid">

                        <div class="field">
                            <label for="firstName">First name</label>
                            <input id="firstName" value="Alex"/>
                        </div>

                        <div class="field">
                            <label for="lastName">Last name</label>
                            <input id="lastName" value="Morgan"/>
                        </div>

                        <div class="field">
                            <label for="email">Email address</label>
                            <input
                                id="email"
                                type="email"
                                value="alex.morgan@example.com"
                            />
                        </div>

                        <div class="field">
                            <label for="phone">Phone number</label>
                            <input
                                id="phone"
                                placeholder="+233 ..."
                                type="tel"
                            />
                        </div>

                        <div class="field full">
                            <label for="householdName">Household name</label>
                            <input id="householdName" value="My household"/>
                        </div>

                        <div class="field full">
                            <button class="btn" type="submit">
                                Save profile changes
                            </button>
                        </div>

                    </div>
                </form>
            </article>
        </main>
    </div>

    <div class="toast" id="toast"></div>

    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/dashboard.js"></script>
</body>
</html>
