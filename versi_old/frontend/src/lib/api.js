async function request(method, path, body) {
    const headers = { 'X-Requested-With': 'XMLHttpRequest' };
    let payload;
    if (body instanceof FormData)
        payload = body;
    else if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }
    const res = await fetch(path, { method, credentials: 'include', headers, body: payload });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || data.success === false) {
        const msg = data.message || `HTTP ${res.status}`;
        throw new Error(msg);
    }
    return data.data;
}
export const api = {
    get: (p) => request('GET', p),
    post: (p, b) => request('POST', p, b),
    patch: (p, b) => request('PATCH', p, b),
    del: (p) => request('DELETE', p)
};
