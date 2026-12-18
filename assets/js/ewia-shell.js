import { request } from './api.js';

const root = document.documentElement;
const theme = document.getElementById('themeToggle');
const menu = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');
const logout = document.getElementById('ewiaLogout');
const message = document.getElementById('ewiaShellStatus');
const mobile = window.matchMedia('(max-width: 760px)');

function setTheme(value) {
    root.dataset.theme = value;
    theme.setAttribute('aria-pressed', String(value === 'dark'));
}

try {
    setTheme(localStorage.getItem('pw-theme') === 'dark' ? 'dark' : 'light');
} catch {
    setTheme('light');
}

theme.addEventListener('click', () => {
    const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
    setTheme(next);
    try {
        localStorage.setItem('pw-theme', next);
    } catch {
        // The theme still applies to the current page.
    }
});

function setMenu(open) {
    sidebar.classList.toggle('open', open);
    sidebar.inert = mobile.matches && !open;
    menu.setAttribute('aria-expanded', String(open));
}

setMenu(false);
mobile.addEventListener('change', () => setMenu(false));
menu.addEventListener('click', () => {
    const open = !sidebar.classList.contains('open');
    setMenu(open);
    if (open) sidebar.querySelector('a').focus();
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && sidebar.classList.contains('open')) {
        setMenu(false);
        menu.focus();
    }
});

document.addEventListener('click', (event) => {
    if (sidebar.classList.contains('open') && !sidebar.contains(event.target) && !menu.contains(event.target)) {
        setMenu(false);
    }
});

logout.addEventListener('click', async () => {
    logout.disabled = true;
    try {
        const { response, result } = await request('api/auth/logout.php', {});
        if (!response.ok || !result.ok) throw new Error();
        window.location.replace('login.php');
    } catch {
        logout.disabled = false;
        message.classList.add('error');
        message.textContent = 'Could not sign out. Please try again.';
    }
});
