import assert from 'node:assert/strict';
import test from 'node:test';
import { ApiError } from '../../resources/js/services/api.js';
import { createTelegramAuth } from '../../resources/js/composables/useTelegramAuth.js';

const response = { id: 7, telegram_id: 123456789, name: 'Анна', token: 'test-token' };

function mockClient(authenticate) {
    return {
        token: null,
        authenticate,
        setToken(value) { this.token = value; },
        clearToken() { this.token = null; },
    };
}

test('missing initData does not send an authentication request', async () => {
    let calls = 0;
    const client = mockClient(() => { calls += 1; });
    const auth = createTelegramAuth({ client });
    assert.equal(await auth.authenticate(), null);
    assert.equal(auth.status.value, 'unauthenticated');
    assert.equal(auth.user.value, null);
    assert.equal(calls, 0);
});

test('concurrent authentication calls share one request and expose only the verified user', async () => {
    let finish;
    let calls = 0;
    const initData = 'user=%7B%22id%22%3A123456789%7D&hash=raw';
    const client = mockClient((received) => {
        calls += 1;
        assert.equal(received, initData);
        return new Promise((resolve) => { finish = resolve; });
    });
    const auth = createTelegramAuth({ initData, client });
    const first = auth.authenticate();
    assert.equal(auth.retry(), first);
    assert.equal(auth.status.value, 'loading');
    await Promise.resolve();
    assert.equal(calls, 1);
    finish(response);
    await first;

    assert.equal(auth.status.value, 'authenticated');
    assert.deepEqual(auth.user.value, { id: 7, telegram_id: 123456789, name: 'Анна' });
    assert.equal('token' in auth.user.value, false);
    assert.equal(client.token, 'test-token');
    await auth.authenticate();
    assert.equal(calls, 1);
});

test('failed authentication reports a readable error and retry can recover', async () => {
    let calls = 0;
    const client = mockClient(async () => {
        calls += 1;
        if (calls === 1) throw new ApiError('Сервер временно недоступен.');
        return response;
    });
    const auth = createTelegramAuth({ initData: 'signed-data', client });
    assert.equal(await auth.authenticate(), null);
    assert.equal(auth.status.value, 'error');
    assert.equal(auth.error.value, 'Сервер временно недоступен.');
    assert.equal(client.token, null);
    await auth.retry();
    assert.equal(auth.status.value, 'authenticated');
    assert.equal(auth.error.value, '');
    assert.equal(calls, 2);
});

test('disposal aborts the request and prevents a late response from storing credentials', async () => {
    let signal;
    let finish;
    const client = mockClient((initData, options) => {
        signal = options.signal;
        return new Promise((resolve) => { finish = resolve; });
    });
    const auth = createTelegramAuth({ initData: 'signed-data', client });
    const pending = auth.authenticate();
    await Promise.resolve();
    auth.dispose();
    assert.equal(signal.aborted, true);
    finish(response);
    await pending;
    assert.equal(client.token, null);
    assert.equal(auth.user.value, null);
    assert.equal(await auth.retry(), null);
});
