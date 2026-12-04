import assert from 'node:assert/strict';
import test from 'node:test';
import { apiErrorMessage, redirectedToLogin } from './apiError.ts';

await test('detects redirects to the login page without exposing the HTML response', () => {
    assert.equal(
        redirectedToLogin({ redirected: true, url: 'https://app.test/login' }),
        true,
    );
    assert.equal(
        redirectedToLogin({
            redirected: true,
            url: 'https://app.test/reports',
        }),
        false,
    );
    assert.equal(redirectedToLogin({ redirected: false, url: '' }), false);
});

await test('uses only whitelisted validation fields from JSON 422 responses', async () => {
    const response = Response.json(
        {
            errors: {
                q: ['Istilah pencarian terlalu panjang.'],
                internal: ['SQL secret'],
            },
        },
        { status: 422 },
    );
    assert.equal(
        await apiErrorMessage(response, 'Fallback', ['q']),
        'Istilah pencarian terlalu panjang.',
    );
    assert.equal(
        await apiErrorMessage(response, 'Fallback', ['source']),
        'Fallback',
    );
});

await test('falls back for non-validation, malformed, non-JSON, and oversized errors', async () => {
    assert.equal(
        await apiErrorMessage(
            Response.json(
                { errors: { q: ['Internal error'] } },
                { status: 500 },
            ),
            'Fallback',
            ['q'],
        ),
        'Fallback',
    );
    assert.equal(
        await apiErrorMessage(
            new Response('<html>SQL secret</html>', { status: 419 }),
            'Fallback',
            ['q'],
        ),
        'Fallback',
    );
    assert.equal(
        await apiErrorMessage(
            new Response('{bad', {
                headers: { 'Content-Type': 'application/json' },
                status: 422,
            }),
            'Fallback',
            ['q'],
        ),
        'Fallback',
    );
    assert.equal(
        await apiErrorMessage(
            Response.json(
                { errors: { q: ['x'.repeat(241)] } },
                { status: 422 },
            ),
            'Fallback',
            ['q'],
        ),
        'Fallback',
    );
});
