import assert from 'node:assert/strict';
import test from 'node:test';
import { ApiError } from '../../resources/js/services/api.js';
import { createManagementApi } from '../../resources/js/services/management.js';

function clientWithLostFirstResponse(result) {
    const calls = [];
    const client = {
        async request(path, options) {
            calls.push({ path, options });
            if (calls.length === 1) throw new ApiError('Ответ не получен.', { code: 'timeout' });
            return result;
        },
    };
    return { calls, management: createManagementApi(client) };
}

test('submission creation requires an explicit key and preserves it and the payload on retry', async () => {
    const result = { id: 17, status: 'pending' };
    const { management, calls } = clientWithLostFirstResponse(result);
    const payload = {
        title: 'Помогу с математикой',
        description: 'Разберём задачи и подготовимся к экзамену.',
        price: 500,
        category_id: 3,
        images: [8, 9],
    };
    const options = { idempotencyKey: 'submission-intent-1' };

    assert.throws(() => management.createSubmission(payload), { code: 'missing_idempotency_key' });
    assert.equal(calls.length, 0);

    await assert.rejects(management.createSubmission(payload, options), { code: 'timeout' });
    assert.equal(calls.length, 1, 'a failed POST is not retried automatically');
    assert.deepEqual(await management.createSubmission(payload, options), result);

    assert.equal(calls.length, 2);
    for (const { path, options: request } of calls) {
        assert.equal(path, '/service-submissions');
        assert.equal(request.method, 'POST');
        assert.equal(request.headers['X-Idempotency-Key'], options.idempotencyKey);
        assert.deepEqual(request.body, payload);
    }
});

test('photo upload requires a key and retries the same ordered multipart files with that key', async () => {
    const uploaded = [{ id: 8, url: '/storage/first.jpg' }, { id: 9, url: '/storage/second.png' }];
    const { management, calls } = clientWithLostFirstResponse({ data: { images: uploaded } });
    const files = [
        new Blob(['first-image-bytes'], { type: 'image/jpeg' }),
        new Blob(['second-image-bytes'], { type: 'image/png' }),
    ];
    const options = { idempotencyKey: 'upload-intent-1' };

    await assert.rejects(management.uploadImages(files), { code: 'missing_idempotency_key' });
    assert.equal(calls.length, 0);

    await assert.rejects(management.uploadImages(files, options), { code: 'timeout' });
    assert.equal(calls.length, 1, 'upload failure does not start another POST automatically');
    assert.deepEqual(await management.uploadImages(files, options), uploaded);

    assert.equal(calls.length, 2);
    for (const { path, options: request } of calls) {
        assert.equal(path, '/media');
        assert.equal(request.method, 'POST');
        assert.equal(request.headers['X-Idempotency-Key'], options.idempotencyKey);
        assert.equal(new Headers(request.headers).has('Content-Type'), false);
        assert.ok(request.body instanceof FormData);
        assert.deepEqual([...request.body.keys()], ['images[]', 'images[]']);
        const parts = await Promise.all(request.body.getAll('images[]').map(async (file) => ({
            type: file.type,
            content: await file.text(),
        })));
        assert.deepEqual(parts, [
            { type: 'image/jpeg', content: 'first-image-bytes' },
            { type: 'image/png', content: 'second-image-bytes' },
        ]);
    }
});

test('a service price change creates a submission and preserves its explicit key and payload on retry', async () => {
    const result = { id: 18, status: 'pending', service: { id: 12 } };
    const { management, calls } = clientWithLostFirstResponse(result);
    const payload = { price: 750 };
    const options = { idempotencyKey: 'service-edit-intent-1' };

    assert.throws(() => management.createServiceEditSubmission(12, payload), { code: 'missing_idempotency_key' });
    assert.equal(calls.length, 0);

    await assert.rejects(management.createServiceEditSubmission(12, payload, options), { code: 'timeout' });
    assert.deepEqual(await management.createServiceEditSubmission(12, payload, options), result);

    assert.equal(calls.length, 2);
    for (const { path, options: request } of calls) {
        assert.equal(path, '/service-submissions');
        assert.equal(request.method, 'POST');
        assert.equal(request.headers['X-Idempotency-Key'], options.idempotencyKey);
        assert.deepEqual(request.body, { price: 750, service_id: 12 });
    }
    assert.deepEqual(payload, { price: 750 }, 'binding does not mutate the caller payload');
});
