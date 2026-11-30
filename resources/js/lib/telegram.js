const SIDES = ['top', 'right', 'bottom', 'left'];

function supports(webApp, version) {
    if (typeof webApp?.isVersionAtLeast === 'function') return webApp.isVersionAtLeast(version);
    const current = String(webApp?.version || '0').split('.').map(Number);
    const required = version.split('.').map(Number);
    return (current[0] || 0) > required[0]
        || ((current[0] || 0) === required[0] && (current[1] || 0) >= required[1]);
}

/** Owns only the listeners, BackButton callback, and CSS variables it installs. */
export function setupTelegram({
    webApp = globalThis.window?.Telegram?.WebApp,
    style = globalThis.document?.documentElement?.style,
} = {}) {
    const previousStyles = new Map();
    const subscriptions = [];
    let backHandler = null;
    let cleanedUp = false;

    function updateInsets() {
        if (!style) return;

        for (const [prefix, insets] of [
            ['--tg-safe-area-inset-', webApp?.safeAreaInset],
            ['--tg-content-safe-area-inset-', webApp?.contentSafeAreaInset],
        ]) {
            for (const side of SIDES) {
                const name = `${prefix}${side}`;
                if (!previousStyles.has(name)) previousStyles.set(name, style.getPropertyValue(name));
                const value = insets?.[side];
                style.setProperty(name, `${Number.isFinite(value) ? Math.max(0, value) : 0}px`);
            }
        }
    }

    function subscribe(event, callback) {
        if (!webApp?.onEvent || !webApp?.offEvent) return;
        webApp.onEvent(event, callback);
        subscriptions.push([event, callback]);
    }

    function setBackButton(callback) {
        if (cleanedUp || !supports(webApp, '6.1') || !webApp?.BackButton) return;
        const button = webApp.BackButton;
        if (backHandler) button.offClick(backHandler);
        backHandler = typeof callback === 'function' ? callback : null;
        if (backHandler) {
            button.onClick(backHandler);
            button.show();
        } else {
            button.hide();
        }
    }

    updateInsets();
    webApp?.ready?.();
    webApp?.expand?.();

    // Telegram accepts arbitrary header colors starting with Bot API 6.9.
    if (supports(webApp, '6.9')) {
        webApp?.setHeaderColor?.('#ffffff');
    }
    if (supports(webApp, '6.1')) {
        webApp?.setBackgroundColor?.('#ffffff');
        webApp?.BackButton?.hide?.();
    }

    subscribe('viewportChanged', updateInsets);
    if (supports(webApp, '8.0')) {
        subscribe('safeAreaChanged', updateInsets);
        subscribe('contentSafeAreaChanged', updateInsets);
    }

    function cleanup() {
        if (cleanedUp) return;
        setBackButton(null);
        cleanedUp = true;
        for (const [event, callback] of subscriptions) webApp.offEvent(event, callback);
        for (const [name, value] of previousStyles) {
            if (value) style.setProperty(name, value);
            else style.removeProperty(name);
        }
    }

    return {
        webApp,
        initData: typeof webApp?.initData === 'string' ? webApp.initData : '',
        setBackButton,
        cleanup,
    };
}
