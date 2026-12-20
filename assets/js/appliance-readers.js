import { request } from './api.js';

const list = document.getElementById('reader-list');
const status = document.getElementById('reader-list-message');
const endpoint = 'api/reader/appliances.php';

async function readerRequest(input) {
    const { response, result } = await request(endpoint, input);
    if (response.status === 401) location.replace('login.php');
    if (!response.ok || !result.ok) throw new Error(result.error || 'Could not update appliance readers.');
    return result.data;
}

function showError(error) {
    status.classList.add('error');
    status.textContent = error.message;
}

async function updateReader(button, appliance) {
    for (const control of list.querySelectorAll('button')) control.disabled = true;
    try {
        const action = appliance.hasReader ? 'remove' : 'add';
        await readerRequest({ applianceId: appliance.id, action });
        await showReaders(`${action === 'add' ? 'Reader added to' : 'Reader removed from'} ${appliance.name}.`);
        list.querySelector(`[data-appliance="${appliance.id}"]`)?.focus();
    } catch (error) {
        showError(error);
    } finally {
        for (const control of list.querySelectorAll('button')) control.disabled = false;
    }
}

async function showReaders(message = '') {
    const { appliances, canManage } = await readerRequest();
    status.classList.remove('error');
    status.textContent = message || (appliances.length ? '' : 'Add an appliance before attaching a reader.');
    list.replaceChildren(...appliances.map((appliance) => {
        const item = document.createElement('li');
        const name = document.createElement('span');
        name.textContent = `${appliance.name} · ${appliance.hasReader ? 'Reader attached' : 'No reader'}`;
        item.append(name);
        if (canManage) {
            const action = document.createElement('button');
            action.type = 'button';
            action.className = 'btn btn-secondary';
            action.dataset.appliance = appliance.id;
            action.textContent = appliance.hasReader ? 'Remove reader' : 'Add reader';
            action.setAttribute('aria-label', `${action.textContent} for ${appliance.name}`);
            action.addEventListener('click', () => updateReader(action, appliance));
            item.append(action);
        }
        return item;
    }));
}

showReaders().catch(showError);
