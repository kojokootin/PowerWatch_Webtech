import { request } from './api.js';

// The Sign out button in includes/topnav.php, on every signed-in page.
const signOut = document.getElementById('sign-out');

signOut?.addEventListener('click', async () => {
    signOut.disabled = true;
    try {
        const { response, result } = await request('api/auth/logout.php', {});
        if (!response.ok || result.ok !== true) throw new Error();
        window.location.replace('login.php');
    } catch {
        signOut.disabled = false;
        window.alert('Could not sign out. Please try again.');
    }
});
