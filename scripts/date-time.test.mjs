import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    formatCalendarDate,
    formatInstant,
    formatInstantPart,
    parseInstant,
    wibDateKey,
    wibDayOffset,
    wibDateTimeInput,
} from '../resources/js/lib/dateTime.ts';

for (const timezone of [
    'UTC',
    'Asia/Jakarta',
    'America/Los_Angeles',
    'Pacific/Kiritimati',
]) {
    await test(`calendar dates and timestamps are stable on a device in ${timezone}`, () => {
        const previous = process.env.TZ;
        process.env.TZ = timezone;
        try {
            assert.equal(formatCalendarDate('2026-11-16'), '16 Nov 2026');
            assert.equal(formatCalendarDate('2024-02-29'), '29 Feb 2024');
            assert.equal(
                formatCalendarDate('2026-02-29'),
                'Tanggal tidak valid',
            );
            assert.equal(
                formatCalendarDate('2026-04-31'),
                'Tanggal tidak valid',
            );
            assert.equal(formatCalendarDate(null), 'Belum tersedia');
            assert.equal(parseInstant('2026-11-16'), null);
            assert.equal(parseInstant('2026-02-30T00:00:00Z'), null);
            assert.equal(parseInstant('2026-11-16T24:00:00Z'), null);
            assert.equal(
                formatInstant('not a timestamp'),
                'Tanggal tidak valid',
            );
            assert.equal(
                parseInstant('2026-11-16 08:00:00').toISOString(),
                '2026-11-16T01:00:00.000Z',
            );
            assert.equal(
                parseInstant('2026-11-16 08:00:00+07').toISOString(),
                '2026-11-16T01:00:00.000Z',
            );
            assert.equal(
                formatInstant('2026-11-16T01:00:00Z'),
                formatInstant('2026-11-16T08:00:00+07:00'),
            );
            assert.match(
                formatInstant('2026-11-16T01:00:00Z'),
                /08\.00\.00 WIB$/,
            );
            assert.equal(wibDateKey('2026-12-31T16:59:59Z'), '2026-12-31');
            assert.equal(wibDateKey('2026-12-31T17:00:00Z'), '2027-01-01');
            assert.equal(
                wibDateTimeInput('2026-12-31T17:30:00Z'),
                '2027-01-01T00:30',
            );
            assert.equal(
                wibDateTimeInput('2027-01-01T00:30'),
                '2027-01-01T00:30',
            );
            assert.equal(
                formatInstantPart('2026-12-31T17:00:00Z', {
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric',
                }),
                '1 Jan 2027',
            );
            const now = Date.parse('2026-12-31T17:00:01Z');
            assert.equal(wibDayOffset('2026-12-31T17:00:00Z', now), 0);
            assert.equal(wibDayOffset('2026-12-31T16:59:59Z', now), 1);
            assert.equal(wibDayOffset('2026-12-30T16:59:59Z', now), 2);
        } finally {
            if (previous === undefined) delete process.env.TZ;
            else process.env.TZ = previous;
        }
    });
}
