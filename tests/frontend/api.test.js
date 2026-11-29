import assert from 'node:assert/strict';
import test from 'node:test';
import { ApiError, createApiClient } from '../../resources/js/services/api.js';

const authResponse = { id: 7, telegram_id: 123456789, name: 'Анна', token: 'test-token' };
const json = (data, status = 200) => new Response(JSON.stringify(data), {
    status,
    headers: { 'Content-Type': 'application/json' },
});

test('sends the exact initData string as JSON and uses the configured API base', async () => {
    const initData = 'user=%7B%22id%22%3A123456789%7D&auth_date=123&hash=a%2Bb%3Dc';
    let captured;
    const client = createApiClient({
        baseUrl: 'https://example.test/api/',
        fetchImpl: async (url, options) => {
            captured = { url, options };
            return json(authResponse);
        },
    });
    client.setToken('old-token');

    assert.deepEqual(await client.authenticate(initData), authResponse);
    assert.equal(captured.url, 'https://example.test/api/users/auth');
    assert.equal(captured.options.method, 'POST');
    assert.deepEqual(JSON.parse(captured.options.body), { initData });
    assert.equal(captured.options.headers.get('Accept'), 'application/json');
    assert.equal(captured.options.headers.get('Content-Type'), 'application/json');
    assert.equal(captured.options.headers.has('Authorization'), false);
});

test('uses an in-memory bearer token for subsequent requests and can clear it', async () => {
    const authorizations = [];
    const client = createApiClient({
        fetchImpl: async (url, options) => {
            assert.equal(url, '/api/example');
            authorizations.push(options.headers.get('Authorization'));
            return json({ ok: true });
        },
    });

    await client.request('/example');
    client.setToken('test-token');
    await client.request('/example');
    client.clearToken();
    await client.request('/example');
    assert.deepEqual(authorizations, [null, 'Bearer test-token', null]);
});

test('does not accept an incomplete successful authentication response', async () => {
    const client = createApiClient({ fetchImpl: async () => json({ id: 7, token: 'test-token' }) });
    await assert.rejects(client.authenticate('signed-data'), (error) => (
        error instanceof ApiError && error.code === 'invalid_response'
    ));
});

test('handles HTTP errors without exposing backend internals', async () => {
    for (const [status, code] of [[401, 'unauthorized'], [422, 'validation'], [500, 'request_failed']]) {
        const client = createApiClient({ fetchImpl: async () => json({ message: 'sensitive internals' }, status) });
        await assert.rejects(client.authenticate('signed-data'), (error) => {
            assert.equal(error.status, status);
            assert.equal(error.code, code);
            assert.match(error.message, /[А-Яа-я]/);
            assert.doesNotMatch(error.message, /sensitive/);
            return true;
        });
    }
});

test('distinguishes network failures from request timeouts and caller cancellation', async () => {
    const networkClient = createApiClient({ fetchImpl: async () => { throw new TypeError('Failed to fetch'); } });
    await assert.rejects(networkClient.request('/example'), { code: 'network' });

    const abortingFetch = (url, { signal }) => new Promise((resolve, reject) => {
        if (signal.aborted) reject(new DOMException('Aborted', 'AbortError'));
        signal.addEventListener('abort', () => reject(new DOMException('Aborted', 'AbortError')), { once: true });
    });
    const timeoutClient = createApiClient({ fetchImpl: abortingFetch, timeoutMs: 5 });
    await assert.rejects(timeoutClient.request('/example'), { code: 'timeout' });

    const abortController = new AbortController();
    const abortClient = createApiClient({ fetchImpl: abortingFetch });
    const pending = abortClient.request('/example', { signal: abortController.signal });
    abortController.abort();
    await assert.rejects(pending, { name: 'AbortError' });
});
