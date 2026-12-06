# Suggested split for the two frontend developers

## Frontend developer 1 — Dashboard and analytics
- `pages/dashboard.php`
- `pages/appliances.php`
- `assets/js/dashboard.js`
- Dashboard charts, appliance cards, simulated values and responsive layout.

## Frontend developer 2 — Account and tracker
- `pages/login.php`
- `pages/signup.php`
- `pages/profile.php`
- `pages/tracker.php`
- `pages/history.php`
- `pages/settings.php`
- Form layouts, validation, profile screens and tracker interactions.

## Shared ownership
- `assets/css/style.css`
- `includes/header.php`
- `includes/sidebar.php`
- `assets/js/main.js`
- `docs/API_CONTRACT.md`

Agree on shared CSS classes and API field names before both developers edit shared files. Use Git branches or separate feature branches to avoid overwriting each other's work.
