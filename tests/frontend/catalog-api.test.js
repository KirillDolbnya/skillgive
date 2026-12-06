import assert from 'node:assert/strict';
import test from 'node:test';
import { createCatalogApi } from '../../resources/js/services/catalog.js';

const page = {
    data: [{ id: 12, title: 'Помощь с учёбой', description: 'Разберём задачи.', price: 500, category: { id: 3, name: 'Учёба' } }],
    meta: { current_page: 2, last_page: 3, per_page: 15, total: 32, has_more_pages: true },
};

test('catalog encodes filters, preserves zero price and pagination, and forwards cancellation', async () => {
    let captured;
    const signal = new AbortController().signal;
    const catalog = createCatalogApi({ request: async (path, options) => {
        captured = { path, options };
        return page;
    } });

    assert.equal(await catalog.listServices({ category_id: '3', min_price: 0, max_price: '1500', search: '  C++ & математика  ', page: 2 }, { signal }), page);
    const url = new URL(captured.path, 'https://example.test/api/');
    assert.equal(url.pathname, '/services');
    assert.deepEqual(Object.fromEntries(url.searchParams), {
        category_id: '3', min_price: '0', max_price: '1500', search: 'C++ & математика', page: '2',
    });
    assert.equal(captured.options.signal, signal);
    assert.equal(url.searchParams.has('per_page'), false);

    await catalog.listServices({ category_id: '', min_price: null, max_price: '', search: '  ', page: undefined, per_page: 100 });
    assert.equal(captured.path, '/services', 'empty filters and unsupported parameters are omitted');
});

test('invalid category, price range, page, or search fails before requesting the catalog', async () => {
    let calls = 0;
    const catalog = createCatalogApi({ request: async () => { calls += 1; return page; } });
    for (const [filters, field] of [
        [{ category_id: '../users' }, 'category_id'],
        [{ category_id: 0 }, 'category_id'],
        [{ min_price: -1 }, 'min_price'],
        [{ max_price: 1.5 }, 'max_price'],
        [{ min_price: 500, max_price: 100 }, 'max_price'],
        [{ page: 0 }, 'page'],
        [{ page: Number.MAX_SAFE_INTEGER + 1 }, 'page'],
        [{ search: 'я'.repeat(256) }, 'search'],
    ]) {
        await assert.rejects(catalog.listServices(filters), (error) => {
            assert.equal(error.code, 'validation');
            assert.ok(Array.isArray(error.fieldErrors[field]));
            return true;
        });
    }
    assert.equal(calls, 0);
});

test('catalog detail and performer use their public resource endpoints and validate IDs', async () => {
    const calls = [];
    const signal = new AbortController().signal;
    const detail = { ...page.data[0], user_id: 7, images: [{ id: 8, sort_order: 0, url: '/storage/photo.jpg' }] };
    const performer = { id: 7, name: 'Анна', services: page.data };
    const catalog = createCatalogApi({ request: async (path, options) => {
        calls.push({ path, options });
        return path.startsWith('/users/') ? performer : detail;
    } });

    assert.equal(await catalog.getService('12', { signal }), detail);
    assert.equal(await catalog.getPerformer(detail.user_id, { signal }), performer);
    assert.deepEqual(calls.map(({ path }) => path), ['/services/12', '/users/7']);
    assert.ok(calls.every(({ options }) => options.signal === signal));
    for (const invalidId of [0, -1, 1.5, '12/../../users', Number.MAX_SAFE_INTEGER + 1]) {
        assert.throws(() => catalog.getService(invalidId), { code: 'validation' });
        assert.throws(() => catalog.getPerformer(invalidId), { code: 'validation' });
    }
    assert.equal(calls.length, 2);
});

test('a catalog response without reliable pagination is rejected instead of guessing load-more state', async () => {
    for (const response of [{ data: [] }, { data: [], meta: { ...page.meta, has_more_pages: 'false' } }]) {
        const catalog = createCatalogApi({ request: async () => response });
        await assert.rejects(catalog.listServices(), { code: 'invalid_response' });
    }
    const emptyPage = { data: [], meta: { current_page: 1, last_page: 1, per_page: 15, total: 0, has_more_pages: false } };
    const catalog = createCatalogApi({ request: async () => emptyPage });
    assert.equal(await catalog.listServices(), emptyPage);
});
