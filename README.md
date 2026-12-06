# PowerWatch — EWIA Frontend Prototype

A frontend-only PHP/CSS/JavaScript prototype for the PowerWatch Web Technologies project.

## Included
- Login and sign-up screens (presentation and client-side validation only)
- Dashboard with sample household consumption data
- Appliance analytics with simulated readings
- Electricity tracker for meter readings, top-ups and budgets
- Profile and settings screens
- Light/dark theme switch (preference stored in localStorage)
- Original EWIA / PowerWatch SVG logo and default avatar
- Frontend-to-backend integration notes in `docs/API_CONTRACT.md`

## Run locally
1. Install XAMPP (or use your school's PHP-enabled web server).
2. Copy the `PowerWatch_EWIA_Frontend` folder into `htdocs`.
3. Start Apache in XAMPP.
4. Open `http://localhost/PowerWatch_EWIA_Frontend_Connected_Pages/PowerWatch_EWIA_Frontend/`.

No database connection or real authentication is included yet. Forms use demonstration behaviour only. Do not use real passwords or personal data in this prototype.

## Important integration notes
- Replace the demo form handlers with backend PHP endpoints.
- The backend must enforce authentication, ownership and access permissions on the server.
- `localStorage` is used only for the user's theme preference and temporary demo interactions; it is not an authentication or secure data store.
- Keep the agreed API field names in `docs/API_CONTRACT.md` consistent across the team.
