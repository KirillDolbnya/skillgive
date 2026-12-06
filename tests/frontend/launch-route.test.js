import assert from 'node:assert/strict';
import test from 'node:test';
import { botDeepLinkRoute, notificationQueryRoute, readAppRoute } from '../../resources/js/lib/launchRoute.js';

test('WebAppInfo paths open their own detail pages from window.location.pathname', () => {
    const telegramHash = '#tgWebAppData=signed-data&tgWebAppVersion=8.0';
    assert.equal(readAppRoute({ pathname: '/services/42', hash: telegramHash }), '/my-services/42');
    assert.equal(readAppRoute({ pathname: '/submissions/7', hash: telegramHash }), '/submissions/7');
    assert.equal(readAppRoute({ pathname: '/services/42/' }), '/my-services/42');
});

test('in-app hash navigation takes priority after a direct-path launch', () => {
    assert.equal(readAppRoute({ pathname: '/services/42', hash: '#/profile' }), '/profile');
    assert.equal(readAppRoute({ pathname: '/services/42', hash: '#/' }), '/');
    assert.equal(readAppRoute({ pathname: '/', hash: '#/offer?from=services' }), '/offer?from=services');
});

test('unrelated paths do not select a detail page', () => {
    for (const pathname of ['/services/0', '/services/-1', '/services/1/edit', '/submissions/01', '/services/9007199254740992', '/api/services/42']) {
        assert.equal(botDeepLinkRoute(pathname), null);
        assert.equal(readAppRoute({ pathname }), '/');
    }
});

test('notification query IDs open the matching detail page after Telegram launch', () => {
    const hash = '#tgWebAppData=signed-data&tgWebAppVersion=8.0';
    assert.equal(readAppRoute({ pathname: '/', search: '?services_id=42', hash }), '/my-services/42');
    assert.equal(readAppRoute({ pathname: '/', search: '?submission_id=7', hash }), '/submissions/7');
    assert.equal(readAppRoute({ pathname: '/', search: '?services_id=42', hash: '#/profile' }), '/profile');
    assert.equal(readAppRoute({ pathname: '/', search: '?submission_id=7', hash: '#/' }), '/');
});

test('notification query accepts exactly one valid ID with the backend parameter name', () => {
    for (const search of [
        '?service_id=42', '?services_id=0', '?services_id=01', '?services_id=-1',
        '?services_id=1.5', '?services_id=9007199254740992', '?submission_id=',
        '?submission_id=7&services_id=42', '?services_id=42&services_id=43',
    ]) {
        assert.equal(notificationQueryRoute(search), null, search);
        assert.equal(readAppRoute({ pathname: '/', search }), '/', search);
    }
    assert.equal(notificationQueryRoute('?services_id=42&tgWebAppStartParam=abc'), '/my-services/42');
    assert.equal(readAppRoute({ pathname: '/api/services/1', search: '?submission_id=7' }), '/');
});
