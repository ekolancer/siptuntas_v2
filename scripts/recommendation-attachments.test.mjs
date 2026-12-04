import { compileFunction } from 'node:vm';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { compileScript, parse } from '@vue/compiler-sfc';
import ts from 'typescript';

const require = createRequire(import.meta.url);
const filename = fileURLToPath(
    new URL(
        '../resources/js/components/findings/RecommendationWorkflow.vue',
        import.meta.url,
    ),
);
const { descriptor } = parse(readFileSync(filename, 'utf8'), { filename });
const compiled = compileScript(descriptor, {
    id: 'attachment-check',
    inlineTemplate: true,
});
const code = ts.transpileModule(compiled.content, {
    compilerOptions: {
        module: ts.ModuleKind.CommonJS,
        target: ts.ScriptTarget.ES2022,
    },
}).outputText;
const fixture = [
    {
        id: 1,
        public_id: 'test-document',
        kind: 'file',
        original_name: 'Dokumen-uji-dengan-nama-panjang-'.repeat(4) + '.pdf',
        description: 'Dokumen contoh untuk pengujian tampilan.',
    },
    {
        id: 2,
        public_id: 'test-link',
        kind: 'link',
        description: 'Tautan bukti pengujian tampilan',
    },
];
async function render(attachments, allowed = true) {
    const exports = {};
    compileFunction(code, ['require', 'exports'])((name) => {
        if (name === '@/composables/useAccess')
            return {
                useAccess: () => ({
                    can: (permission) =>
                        allowed && permission === 'evidence.download',
                }),
                money: (value) => `Rp${value}`,
            };
        if (name.endsWith('.vue')) return { default: { render: () => null } };
        return require(name);
    }, exports);
    exports.default.__scopeId = 'data-v-attachment-check';
    return renderToString(
        createSSRApp({
            render: () =>
                h(exports.default, {
                    finding: {
                        report: { lifecycle_status: 'closed' },
                        recommendations: [],
                    },
                    recommendation: {
                        content: 'Saran contoh untuk pengujian tampilan',
                        kind: 'nonfinancial',
                        business_status: 'BTL',
                        submission: { items: [], attachments },
                    },
                    section: 'evidence',
                    history: {},
                }),
        }),
    );
}

await test('attachment list preserves protected URLs, labels and descriptive file names', async () => {
    const html = await render(fixture);
    assert.match(html, /Bukti pendukung/);
    assert.match(html, /2 lampiran/);
    assert.match(html, /\/bukti\/test-document\/unduh/);
    assert.match(html, /\/bukti\/test-link\/unduh/);
    assert.match(html, /Unduh berkas/);
    assert.match(html, /Buka tautan/);
    assert.match(html, /Dokumen contoh untuk pengujian tampilan/);
    assert.match(html, /\(tab baru\)/);
});

await test('missing descriptions, empty attachments and restricted permissions remain clear', async () => {
    const restricted = await render(fixture, false);
    assert.doesNotMatch(restricted, /href=/);
    assert.match(restricted, /Akses buka tidak tersedia/);
    assert.match(
        await render([{ id: 3, public_id: 'blank', kind: 'file' }]),
        /Berkas bukti/,
    );
    assert.match(
        await render([]),
        /Pengajuan ini tidak menyertakan berkas atau tautan/,
    );
});
