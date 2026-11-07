import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import ts from 'typescript';

const source = readFileSync(
    new URL('../resources/js/lib/globalPalette.ts', import.meta.url),
    'utf8',
);
const { outputText } = ts.transpileModule(source, {
    compilerOptions: { module: ts.ModuleKind.ESNext },
});
const { applyGlobalPalette } = await import(
    `data:text/javascript,${encodeURIComponent(outputText)}`
);

await test('global palette applies valid primitives and rejects semantic overrides and invalid CSS', () => {
    const applied = new Map();
    const original = globalThis.document;
    globalThis.document = {
        documentElement: {
            style: { setProperty: (key, value) => applied.set(key, value) },
        },
    };
    try {
        applyGlobalPalette(
            [
                { token: '--palette-primary', key: 'primary' },
                { token: '--palette-accent', key: 'invalid' },
                { token: '--primary', key: 'primary' },
                { token: '--palette-x; color', key: 'primary' },
            ],
            { primary: '#164e63', invalid: 'red; color: blue' },
        );
        assert.deepEqual([...applied], [['--palette-primary', '#164e63']]);
        applyGlobalPalette([{ token: '--palette-primary', key: 'primary' }], {
            primary: '#2563eb',
        });
        assert.equal(applied.get('--palette-primary'), '#2563eb');
    } finally {
        if (original === undefined) delete globalThis.document;
        else globalThis.document = original;
    }
});
