import { request } from './api.js';

const forgot = document.getElementById('forgotForm');
const reset = document.getElementById('resetForm');
const deletion = document.getElementById('deleteAccountForm');
const form = forgot ?? reset ?? deletion;
const status = document.getElementById('recoveryStatus');
const submit = form.querySelector('button[type="submit"]');
const cancel = document.getElementById('cancelDeleteAccount');

function showStatus(message, error = false) {
    status.textContent = message;
    status.classList.toggle('error', error);
}

let token = '';
if (reset) {
    token = new URLSearchParams(window.location.hash.slice(1)).get('token')
        ?? new URLSearchParams(window.location.search).get('token') ?? '';
    if (window.location.search || window.location.hash) {
        window.history.replaceState(null, '', window.location.pathname);
    }
    if (!/^[0-9a-f]{64}$/.test(token)) {
        form.hidden = true;
        showStatus('Open a reset link to choose a new password.', true);
    }
}

if (deletion) {
    const dialog = document.getElementById('deleteAccountDialog');
    document.getElementById('themeToggleSettings').addEventListener('click', () => {
        document.getElementById('themeToggle').click();
    });
    document.getElementById('openDeleteAccount').addEventListener('click', () => {
        showStatus('');
        dialog.showModal();
    });
    cancel.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => form.reset());
    dialog.addEventListener('cancel', (event) => {
        if (submit.disabled) event.preventDefault();
    });
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (submit.disabled) return;

    const previous = form.querySelector('[aria-invalid]');
    previous?.removeAttribute('aria-invalid');
    previous?.removeAttribute('aria-describedby');
    const input = Object.fromEntries(new FormData(form));
    if (reset) input.token = token;

    submit.disabled = true;
    if (cancel) cancel.disabled = true;
    showStatus('Working…');
    const endpoint = forgot ? 'auth/forgot-password' : reset ? 'auth/reset-password' : 'user/delete-account';

    try {
        const { response, result } = await request(`api/${endpoint}.php`, input);
        if (!response.ok || !result.ok) {
            if (deletion && response.status === 401) {
                window.location.replace('login.php');
                return;
            }
            const field = result.field && form.elements.namedItem(result.field);
            if (field) {
                field.setAttribute('aria-invalid', 'true');
                field.setAttribute('aria-describedby', status.id);
                field.focus();
            }
            showStatus(result.error || 'Could not complete your request.', true);
            return;
        }

        form.reset();
        if (forgot) {
            showStatus('If an account exists for that address, a reset link will be sent.');
        } else if (reset) {
            form.hidden = true;
            showStatus('Your password was updated. Sign in with your new password.');
        } else {
            window.location.replace('login.php?account=deleted');
        }
    } catch {
        showStatus('Could not reach PowerWatch. Please try again.', true);
    } finally {
        submit.disabled = false;
        if (cancel) cancel.disabled = false;
    }
});
