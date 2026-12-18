import { request } from './api.js';

const status = document.getElementById('readerStatus');
try {
    const { response, result } = await request('api/reader/status.php');
    if (response.ok && result.ok) {
        const data = result.data;
        if (!data.connected) {
            status.textContent = 'No reader paired.';
        } else if (data.online) {
            status.textContent = `Reader ${data.deviceCode} is online.`;
        } else if (data.offlineWarning) {
            status.textContent = `Reader ${data.deviceCode} hasn’t reported for more than an hour.`;
        } else {
            status.textContent = `Reader ${data.deviceCode} · ${data.lastSeenAt ? 'Offline' : 'Waiting for first report'}.`;
        }
    } else {
        status.textContent = result.error || 'Reader status unavailable.';
    }
} catch {
    status.textContent = 'Reader status unavailable.';
}
