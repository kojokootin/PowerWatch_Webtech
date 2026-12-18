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
