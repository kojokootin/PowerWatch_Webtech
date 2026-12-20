const root = document.documentElement;
const theme = document.getElementById('themeToggle');

function setTheme(value) {
    root.dataset.theme = value;
    theme?.setAttribute('aria-pressed', String(value === 'dark'));
}

try {
    setTheme(localStorage.getItem('pw-theme') === 'dark' ? 'dark' : 'light');
} catch {
    setTheme('light');
}

theme?.addEventListener('click', () => {
    const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
    setTheme(next);
    try {
        localStorage.setItem('pw-theme', next);
    } catch {
        // The theme still applies to the current page.
    }
});
