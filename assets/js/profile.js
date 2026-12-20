import { request } from './api.js';

const since = document.getElementById('profile-since');
const role = document.getElementById('profile-role');
const readings = document.getElementById('profile-readings');
const topups = document.getElementById('profile-topups');

const profileForm = document.getElementById('profile-form');
const profileStatus = document.getElementById('profile-status');
const saveProfile = document.getElementById('save-profile');

const passwordForm = document.getElementById('password-form');
const passwordStatus = document.getElementById('password-status');
const savePassword = document.getElementById('save-password');

const ROLES = { student: 'Student account', household_manager: 'Household manager' };

async function userApi(path, input) {
    const { response, result } = await request(`api/user/${path}`, input);
    if (response.status === 401) {
        window.location.replace('login.php');
    }
    if (!response.ok || !result.ok) {
        throw Object.assign(new Error(result.error || 'Could not reach your profile.'), { field: result.field });
    }

    return result.data;
}

function clearError(form, status) {
    const field = form.querySelector('[aria-invalid]');
    field?.removeAttribute('aria-invalid');
    status.classList.remove('error');
}

function showError(form, status, error) {
    status.classList.add('error');
    status.textContent = error.message;
    const field = error.field && form.elements.namedItem(error.field);
    if (field) {
        field.setAttribute('aria-invalid', 'true');
        field.focus();
    }
}

function plural(count, word) {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}

async function load(message) {
    const data = await userApi('profile.php');

    since.textContent = data.memberSince;
    role.textContent = ROLES[data.role] ?? data.role;
    readings.textContent = plural(data.readingCount, 'reading');
    topups.textContent = `${plural(data.topUpCount, 'top-up')} recorded`;

    profileForm.elements.namedItem('username').value = data.username;
    profileForm.elements.namedItem('email').value = data.email;
    profileStatus.textContent = message || '';
}

profileForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearError(profileForm, profileStatus);
    saveProfile.disabled = true;
    profileStatus.textContent = 'Saving…';

    let saved = false;
    try {
        await userApi('profile-update.php', Object.fromEntries(new FormData(profileForm)));
        saved = true;
        await load('Details saved.');
    } catch (error) {
        if (saved) {
            profileStatus.textContent = 'Details saved. Refresh to see them.';
        } else {
            showError(profileForm, profileStatus, error);
        }
    } finally {
        saveProfile.disabled = false;
    }
});

passwordForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearError(passwordForm, passwordStatus);
    savePassword.disabled = true;
    passwordStatus.textContent = 'Changing…';

    try {
        await userApi('change-password.php', Object.fromEntries(new FormData(passwordForm)));
        passwordForm.reset();
        passwordStatus.textContent = 'Password changed. Use it next time you sign in.';
    } catch (error) {
        showError(passwordForm, passwordStatus, error);
    } finally {
        savePassword.disabled = false;
    }
});

try {
    await load();
    saveProfile.disabled = false;
} catch (error) {
    profileStatus.classList.add('error');
    profileStatus.textContent = error.message;
}
