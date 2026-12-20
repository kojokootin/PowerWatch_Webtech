/**
 * assets/js/api.js - task 8.1
 *
 * One helper every page uses to talk to the back end, so errors are handled
 * the same way everywhere.
 *
 *   GET:  const res = await api('dashboard/summary.php');
 *   POST: const res = await api('tracker/top-up.php', { amountGhs: 50 });
 *
 * Always returns an object shaped like the API's own replies:
 *   { ok: true,  data: {...} }
 *   { ok: false, error: 'message', field: 'fieldName' }
 * so a page never has to handle fetch() throwing.
 */

/** Pages where a 401 is normal and must not cause a redirect loop. */
const PUBLIC_PAGES = ['login.php', 'signup.php'];

async function api(path, data) {
    const options = {
        method: data === undefined ? 'GET' : 'POST',
        credentials: 'same-origin',
        headers: {}
    };

    if (data !== undefined) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(data);
    }

    let response;

    try {
        response = await fetch('api/' + path, options);
    } catch {
        return { ok: false, error: 'Could not reach the server. Is XAMPP running?' };
    }

    // The session ended. Send the user back to sign in, unless they are
    // already on a page where being signed out is expected.
    const page = window.location.pathname.split('/').pop();

    if (response.status === 401 && !PUBLIC_PAGES.includes(page)) {
        window.location.replace('login.php');
        return { ok: false, error: 'Please sign in.' };
    }

    try {
        return await response.json();
    } catch {
        return { ok: false, error: 'The server sent a reply the page could not read.' };
    }
}

/** Read a form's inputs into a plain object, keyed by each input's name. */
function formValues(form) {
    return Object.fromEntries(new FormData(form));
}

/** Copy a form's values, converting the named fields to numbers for the API. */
function withNumbers(values, fields) {
    const copy = { ...values };

    fields.forEach((field) => {
        copy[field] = copy[field] === '' || copy[field] === undefined ? null : Number(copy[field]);
    });

    return copy;
}

/** Show an error under the input with name="field", or at the end of the form. */
function showFieldError(form, field, message) {
    clearFieldErrors(form);

    const input = field ? form.querySelector('[name="' + field + '"]') : null;
    const paragraph = document.createElement('p');

    paragraph.className = 'field-error';
    paragraph.setAttribute('role', 'alert');
    paragraph.textContent = message || 'Something went wrong. Please try again.';

    (input ? input.closest('.field') || form : form).appendChild(paragraph);

    if (input) {
        input.setAttribute('aria-invalid', 'true');
        input.focus();
    }
}

function clearFieldErrors(form) {
    form.querySelectorAll('.field-error').forEach((element) => element.remove());
    form.querySelectorAll('[aria-invalid]').forEach((element) => element.removeAttribute('aria-invalid'));
}

/* ------------------------------------------------------------- formatting */

const cediFormat = new Intl.NumberFormat('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const unitFormat = new Intl.NumberFormat('en-GH', { maximumFractionDigits: 2 });

function cedi(value) {
    return 'GH₵' + cediFormat.format(Number(value));
}

function kwh(value) {
    return unitFormat.format(Number(value)) + ' kWh';
}

/** Today in the YYYY-MM-DD form the date inputs and the API both expect. */
function today() {
    const now = new Date();
    const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);

    return local.toISOString().slice(0, 10);
}

/** Brief confirmation message. Needs <p id="toast"> on the page. */
function showToast(message) {
    const toast = document.getElementById('toast');

    if (!toast) {
        return;
    }

    toast.textContent = message;
    toast.hidden = false;

    clearTimeout(window.powerwatchToastTimer);
    window.powerwatchToastTimer = setTimeout(() => { toast.hidden = true; }, 4000);
}

/** Wire the "Log out" link on any signed-in page. */
function connectLogout() {
    const link = document.getElementById('logoutLink');

    if (!link) {
        return;
    }

    link.addEventListener('click', async (event) => {
        event.preventDefault();
        await api('auth/logout.php', {});
        window.location.replace('login.php');
    });
}

document.addEventListener('DOMContentLoaded', connectLogout);

/* ------------------------------------------------- shared module exports */

/**
 * Lower-level helper used by the EWIA pages, which want the raw Response
 * alongside the decoded body. api() above is the friendlier wrapper.
 */
export async function request(url, data) {
    const options = { credentials: 'same-origin' };

    if (data !== undefined) {
        options.method = 'POST';
        options.headers = { 'Content-Type': 'application/json' };
        options.body = JSON.stringify(data);
    }

    const response = await fetch(url, options);
    const result = await response.json();
    return { response, result };
}

export {
    api,
    formValues,
    withNumbers,
    showFieldError,
    clearFieldErrors,
    cedi,
    kwh,
    today,
    showToast,
    connectLogout
};
