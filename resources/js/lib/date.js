const submissionDateFormatters = {
    short: new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'short' }),
    long: new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long' }),
};

export function formatSubmissionDate(value, style = 'short') {
    if (typeof value !== 'string' && typeof value !== 'number' && !(value instanceof Date)) return '';

    const date = value instanceof Date ? value : new Date(value);
    if (Number.isNaN(date.getTime())) return '';

    return (submissionDateFormatters[style] || submissionDateFormatters.short)
        .format(date)
        .replace(/\u00a0/g, ' ');
}
