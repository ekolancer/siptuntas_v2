export const APP_TIME_ZONE = 'Asia/Jakarta';
const missing = 'Belum tersedia';
const invalid = 'Tanggal tidak valid';
const dateOnlyPattern = /^\d{4}-\d{2}-\d{2}$/;

export function calendarDate(value: unknown): Date | null {
    if (typeof value !== 'string' || !dateOnlyPattern.test(value)) return null;
    const date = new Date(`${value}T00:00:00Z`);
    return !Number.isNaN(date.getTime()) &&
        date.toISOString().slice(0, 10) === value
        ? date
        : null;
}

export function parseInstant(value: unknown): Date | null {
    if (
        typeof value !== 'string' ||
        !/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?(?:Z|[+-]\d{2}(?::?\d{2})?)?$/.test(
            value,
        )
    )
        return null;
    if (
        !calendarDate(value.slice(0, 10)) ||
        Number(value.slice(11, 13)) > 23 ||
        Number(value.slice(14, 16)) > 59
    )
        return null;
    let normalized = value.replace(' ', 'T');
    // Compatibility with legacy responses; new server payloads include an explicit UTC offset.
    if (!/(?:Z|[+-]\d{2}(?::?\d{2})?)$/.test(normalized))
        normalized += '+07:00';
    else if (/[+-]\d{2}$/.test(normalized)) normalized += ':00';
    const date = new Date(normalized);
    return Number.isNaN(date.getTime()) ? null : date;
}

export function formatCalendarDate(
    value: unknown,
    options: Intl.DateTimeFormatOptions = {},
): string {
    if (value === null || value === undefined || value === '') return missing;
    const date = calendarDate(value);
    return date
        ? new Intl.DateTimeFormat('id-ID', {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
              ...options,
              timeZone: 'UTC',
          }).format(date)
        : invalid;
}

export function formatInstant(
    value: unknown,
    options: Intl.DateTimeFormatOptions = {},
): string {
    if (value === null || value === undefined || value === '') return missing;
    const date = parseInstant(value);
    return date
        ? new Intl.DateTimeFormat('id-ID', {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
              hour: '2-digit',
              minute: '2-digit',
              second: '2-digit',
              hourCycle: 'h23',
              ...options,
              timeZone: APP_TIME_ZONE,
          }).format(date) + ' WIB'
        : invalid;
}

export function formatInstantPart(
    value: unknown,
    options: Intl.DateTimeFormatOptions,
): string {
    const date = parseInstant(value);
    return date
        ? new Intl.DateTimeFormat('id-ID', {
              ...options,
              timeZone: APP_TIME_ZONE,
          }).format(date)
        : value
          ? invalid
          : missing;
}

export function wibDateKey(value: string | number | Date = Date.now()): string {
    const date =
        value instanceof Date
            ? value
            : typeof value === 'number'
              ? new Date(value)
              : parseInstant(value);
    if (!date || Number.isNaN(date.getTime())) return '';
    const parts = new Intl.DateTimeFormat('en-CA', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        timeZone: APP_TIME_ZONE,
    }).formatToParts(date);
    const part = (type: string) =>
        parts.find((item) => item.type === type)?.value;
    return `${part('year')}-${part('month')}-${part('day')}`;
}

export function wibDayOffset(value: string, now = Date.now()): number | null {
    const key = wibDateKey(value);
    if (!key) return null;
    return Math.round(
        (Date.parse(wibDateKey(now)) - Date.parse(key)) / 86400000,
    );
}

export function wibDateTimeInput(value: string): string {
    const date = parseInstant(value);
    if (!date) return value;
    const parts = new Intl.DateTimeFormat('en-GB', {
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
        timeZone: APP_TIME_ZONE,
    }).formatToParts(date);
    const part = (type: string) =>
        parts.find((item) => item.type === type)?.value;
    return `${wibDateKey(date)}T${part('hour')}:${part('minute')}`;
}
