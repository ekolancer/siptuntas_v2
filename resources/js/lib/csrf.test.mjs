import assert from 'node:assert/strict';
import test from 'node:test';
import { csrfHeaders } from './csrf.ts';

await test('reads the current encrypted XSRF cookie after session rotation', () => {
    globalThis.document = { cookie: 'other=value; XSRF-TOKEN=old%3D' };
    try {
        assert.deepEqual(csrfHeaders(), { 'X-XSRF-TOKEN': 'old=' });
        document.cookie = 'XSRF-TOKEN=new%2Btoken%3D; other=value';
        assert.deepEqual(csrfHeaders(), { 'X-XSRF-TOKEN': 'new+token=' });
        document.cookie = 'other=value';
        assert.deepEqual(csrfHeaders(), {});
    } finally {
        delete globalThis.document;
    }
});
