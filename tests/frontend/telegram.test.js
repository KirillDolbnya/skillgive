import assert from 'node:assert/strict';
import test from 'node:test';
import { setupTelegram } from '../../resources/js/lib/telegram.js';

function mockStyle() {
    const values = new Map();
    return {
        getPropertyValue: (name) => values.get(name) || '',
        setProperty: (name, value) => values.set(name, value),
        removeProperty: (name) => values.delete(name),
    };
}

test('updates both safe areas from Telegram events and cleans up listeners and back handling', () => {
    const events = new Map();
    const backCallbacks = new Set();
    let shown = false;
    let ready = false;
    let expanded = false;
    let headerColor;
    let backgroundColor;
    const webApp = {
        version: '8.0',
        initData: 'raw-data',
        safeAreaInset: { top: 12, bottom: 20 },
        contentSafeAreaInset: { top: 48, bottom: 0 },
        ready() { ready = true; },
        expand() { expanded = true; },
        setHeaderColor(value) { headerColor = value; },
        setBackgroundColor(value) { backgroundColor = value; },
        onEvent(name, callback) { events.set(name, callback); },
        offEvent(name, callback) { if (events.get(name) === callback) events.delete(name); },
        BackButton: {
            onClick(callback) { backCallbacks.add(callback); },
            offClick(callback) { backCallbacks.delete(callback); },
            show() { shown = true; },
            hide() { shown = false; },
        },
    };
    const style = mockStyle();
    const tg = setupTelegram({ webApp, style });
    assert.equal(tg.initData, 'raw-data');
    assert.equal(ready && expanded, true);
    assert.equal(headerColor, '#ffffff');
    assert.equal(backgroundColor, '#ffffff');
    assert.equal(style.getPropertyValue('--tg-safe-area-inset-bottom'), '20px');
    assert.equal(style.getPropertyValue('--tg-content-safe-area-inset-top'), '48px');

    webApp.contentSafeAreaInset.top = 36;
    events.get('contentSafeAreaChanged')();
    assert.equal(style.getPropertyValue('--tg-content-safe-area-inset-top'), '36px');

    const first = () => {};
    const second = () => {};
    tg.setBackButton(first);
    tg.setBackButton(second);
    assert.equal(shown, true);
    assert.deepEqual([...backCallbacks], [second]);

    tg.cleanup();
    tg.cleanup();
    assert.equal(events.size, 0);
    assert.equal(backCallbacks.size, 0);
    assert.equal(shown, false);
    assert.equal(style.getPropertyValue('--tg-content-safe-area-inset-top'), '');
});

test('does not call SDK features unavailable on older Telegram clients', () => {
    const unsupported = () => { throw new Error('Unsupported SDK call'); };
    const tg = setupTelegram({
        webApp: { version: '6.0', setHeaderColor: unsupported, setBackgroundColor: unsupported, BackButton: { hide: unsupported } },
        style: mockStyle(),
    });
    tg.setBackButton(() => {});
    tg.cleanup();
});

test('works without Telegram in an ordinary browser', () => {
    const tg = setupTelegram({ webApp: null, style: mockStyle() });
    assert.equal(tg.initData, '');
    tg.setBackButton(() => {});
    tg.cleanup();
});

test('only requests a custom header color on Telegram versions that support it', () => {
    let backgroundColor;
    const tg = setupTelegram({
        webApp: {
            version: '6.1',
            setHeaderColor() { throw new Error('Custom header colors need version 6.9'); },
            setBackgroundColor(value) { backgroundColor = value; },
        },
        style: mockStyle(),
    });
    assert.equal(backgroundColor, '#ffffff');
    tg.cleanup();
});
