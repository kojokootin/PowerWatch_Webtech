# The front end

One design, the EWIA one, across every page. The earlier top-bar look
(`dashboard.css`, `includes/topnav.php`, `assets/js/signout.js`) has been
removed, so there is only one set of shell files to edit.

This file replaces the original task split, which listed a `pages/` folder and
shared files that no longer exist.

## The shell

Every signed-in page is built the same way:

```php
$username   = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageTitle  = 'Settings';   // printed by the header
$activePage = 'settings';   // marks the sidebar link
```

```html
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/ewia-bridge.css">
<link rel="stylesheet" href="account.css">          <!-- the page's own, if any -->
...
<div class="app-shell">
    <?php include __DIR__ . '/includes/ewia-sidebar.php'; ?>
    <main class="main">
        <?php include __DIR__ . '/includes/ewia-header.php'; ?>
        <p id="ewiaShellStatus" class="form-status" role="status"></p>
        <!-- the page -->
    </main>
</div>
<script type="module" src="assets/js/ewia-shell.js"></script>
```

`ewia-shell.js` owns the theme toggle, the mobile menu and logging out. A page
must not add its own sign-out handler.

## Shared files

| File | What it is |
| --- | --- |
| `assets/css/style.css` | The EWIA design: tokens, dark theme, cards, buttons, fields |
| `assets/css/ewia-bridge.css` | Classes the older pages use that EWIA has no rule for, restated in EWIA tokens. Also the `[hidden]` guard every page depends on |
| `includes/ewia-sidebar.php` | Sidebar nav. Add a page here, in `$workspacePages` or `$accountPages` |
| `includes/ewia-header.php` | Page header: eyebrow, `$pageTitle`, theme toggle, user chip |
| `includes/require-login.php` | Redirects to `login.php` and sets `$currentUsername` |
| `assets/js/ewia-shell.js` | Theme, menu, logout |
| `assets/js/api.js` | `api()`, `request()`, form helpers, field errors, `cedi()`, `kwh()` |

Agree on class names and API field names before editing a shared file.

## The pages

| Page | Own stylesheet | Own script |
| --- | --- | --- |
| `dashboard.php` | — | `reader-status.js`, `live-demo.js`, `appliances.js`, inline |
| `tracker.php` | `tracker.css` | inline |
| `history.php` | `account.css` | `history.js` |
| `appliances.php` | `appliances.css` | `manage-appliances.js` |
| `reader.php` | `reader.css` | `reader.js` |
| `household.php` | `household.css` | `household.js` |
| `profile.php` | `account.css` | `profile.js` |
| `settings.php` | `account.css` | `settings.js` |

Signed-out pages stand on their own and do not use the shell:
`login.php` (`login.css`), `signup.php` (`signup.css`, `signup.js`).
`index.php` just redirects to one or the other.

## Adding a page

1. Copy the shell above; set `$pageTitle` and `$activePage`.
2. Add the entry to `includes/ewia-sidebar.php`.
3. Use the EWIA classes — `card`, `grid`, `field`, `btn`, `page-intro` — before
   writing new CSS. If you do add CSS, use the tokens (`var(--green)`,
   `var(--line)`, `var(--muted)`) so the dark theme keeps working.
4. Anything that starts closed needs the `hidden` attribute, which the bridge
   enforces.
