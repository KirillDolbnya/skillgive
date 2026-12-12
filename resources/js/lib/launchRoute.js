/** Map notification links to the existing detail views. */
export function botDeepLinkRoute(pathname = '') {
    const match = /^\/(submissions|services)\/([1-9]\d*)\/?$/.exec(pathname);
    if (!match || !Number.isSafeInteger(Number(match[2]))) return null;

    const section = match[1] === 'services' ? 'my-services' : 'submissions';
    return `/${section}/${match[2]}`;
}

export function notificationQueryRoute(search = '') {
    const params = new URLSearchParams(search);
    const serviceIds = params.getAll('services_id');
    const submissionIds = params.getAll('submission_id');
    const chatIds = params.getAll('chat_id');
    if (serviceIds.length + submissionIds.length + chatIds.length !== 1) return null;

    const id = serviceIds[0] ?? submissionIds[0] ?? chatIds[0];
    if (!/^[1-9]\d*$/.test(id) || !Number.isSafeInteger(Number(id))) return null;

    if (chatIds.length) return `/chats/${id}`;
    return serviceIds.length ? `/my-services/${id}` : `/submissions/${id}`;
}

export function readAppRoute({ pathname = '/', search = '', hash = '' } = {}) {
    // Telegram's launch parameters also occupy the hash. Only #/... is an app route.
    if (hash.startsWith('#/')) {
        const route = hash.slice(1);
        const separator = route.indexOf('?');
        const path = separator === -1 ? route : route.slice(0, separator);
        const query = separator === -1 ? '' : route.slice(separator);
        return `${botDeepLinkRoute(path) || path}${query}`;
    }

    return botDeepLinkRoute(pathname)
        || (pathname === '/' ? notificationQueryRoute(search) : null)
        || '/';
}
