import { request } from './api.js';

const page = document.getElementById('householdContent');
const message = document.getElementById('householdStatus');
const members = document.getElementById('memberList');
const invites = document.getElementById('inviteList');
const inviteForm = document.getElementById('inviteForm');
const inviteError = document.getElementById('inviteError');
const email = document.getElementById('invite-email');
let busy = false;

async function householdRequest(endpoint, input) {
    const { response, result } = await request(`api/household/${endpoint}.php`, input);
    if (response.status === 401) window.location.replace('login.php');
    if (!response.ok || !result.ok) {
        throw Object.assign(new Error(result.error || 'Could not complete the household request.'), {
            field: result.field
        });
    }
    return result.data;
}

function row(text, actions) {
    const entry = document.createElement('li');
    const label = document.createElement('span');
    label.textContent = text;
    entry.append(label);
    if (actions.length === 0) return entry;
    const buttons = document.createElement('div');
    buttons.className = 'household-actions';
    for (const [title, action, description] of actions) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-secondary';
        button.textContent = title;
        button.setAttribute('aria-label', description);
        button.addEventListener('click', action);
        buttons.append(button);
    }
    entry.append(buttons);
    return entry;
}

async function loadHousehold() {
    const data = await householdRequest('members');
    const manager = data.myRole === 'manager';
    document.getElementById('householdName').textContent = data.householdName;
    const role = document.getElementById('myRole');
    role.textContent = manager ? 'You are the manager.' : 'You are a member.';
    role.hidden = false;
    members.replaceChildren(...data.members.map((member) => {
        const label = member.role === 'manager' ? 'Manager' : 'Member';
        const remove = () => {
            if (!busy && window.confirm(`Remove ${member.username} from this household?`)) {
                act('remove', { userId: member.userId }, 'Member removed.');
            }
        };
        const actions = manager && member.role !== 'manager'
            ? [['Remove', remove, `Remove ${member.username}`]] : [];
        return row(`${member.username} · ${label}`, actions);
    }));

    invites.replaceChildren(...data.invites.map((invite) => row(invite.householdName, [
        ['Join', () => act('respond', { inviteId: invite.inviteId, accept: true }, 'You joined the household.'),
            `Join ${invite.householdName}`],
        ['Decline', () => act('respond', { inviteId: invite.inviteId, accept: false }, 'Invitation declined.'),
            `Decline invitation from ${invite.householdName}`]
    ])));
    document.getElementById('noInvites').hidden = data.invites.length !== 0;
    inviteForm.hidden = !manager;
    page.hidden = false;
}

async function act(endpoint, input, success) {
    if (busy) return;
    busy = true;
    for (const button of page.querySelectorAll('button')) button.disabled = true;
    message.classList.remove('error');
    message.textContent = 'Working…';
    inviteError.textContent = '';
    email.removeAttribute('aria-invalid');
    email.removeAttribute('aria-describedby');
    let sent = false;
    try {
        await householdRequest(endpoint, input);
        sent = true;
        if (endpoint === 'invite') inviteForm.reset();
        await loadHousehold();
        message.textContent = success;
    } catch (error) {
        if (error.field === 'email') {
            message.textContent = '';
            inviteError.textContent = error.message;
            email.setAttribute('aria-invalid', 'true');
            email.setAttribute('aria-describedby', inviteError.id);
            email.focus();
        } else {
            message.classList.add('error');
            message.textContent = sent ? `${success} Refresh to see the updated household.` : error.message;
        }
    } finally {
        busy = false;
        for (const button of page.querySelectorAll('button')) button.disabled = false;
    }
}

inviteForm.addEventListener('submit', (event) => {
    event.preventDefault();
    act('invite', Object.fromEntries(new FormData(inviteForm)), 'Invitation created.');
});

try {
    await loadHousehold();
    message.textContent = '';
} catch (error) {
    message.classList.add('error');
    message.textContent = error.message;
}
