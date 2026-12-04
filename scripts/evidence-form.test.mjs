import { compileFunction } from 'node:vm';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import ts from 'typescript';

const source = readFileSync(
    new URL(
        '../resources/js/components/findings/EvidenceForm.vue',
        import.meta.url,
    ),
    'utf8',
);

await test('files automatically stay attached to current recommendation after add, remove and reorder', () => {
    const handler = source.match(
        /function selectFiles\(next: File\[\]\) \{[\s\S]*?\n\}/,
    )[0];
    const code = ts.transpileModule(handler, {}).outputText;
    const form = { files: [], file_recommendation_ids: [] };
    const props = { finding: { recommendations: [{ id: 42 }] } };
    const select = compileFunction(`${code}; return selectFiles;`, [
        'form',
        'props',
    ])(form, props);
    const a = { name: 'a.pdf' };
    const b = { name: 'b.pdf' };
    for (const files of [[a], [a, b], [b, a], [b], []]) {
        select(files);
        assert.deepEqual(form.files, files);
        assert.deepEqual(
            form.file_recommendation_ids,
            files.map(() => [42]),
        );
    }
    assert.doesNotMatch(
        source,
        /Hubungkan berkas dengan saran|v-model="form.file_recommendation_ids/,
    );
});

await test('follow-up description has visible required label, field border and accessible guidance', () => {
    assert.match(source, /Deskripsi tindak lanjut[\s\S]*?wajib diisi/);
    assert.match(
        source,
        /class="ev-description"[\s\S]*?required[\s\S]*?:aria-invalid=[\s\S]*?:aria-describedby=/,
    );
    assert.match(
        source,
        /\.ev-description \{[^}]*border: 1px solid var\(--input\)/,
    );
    assert.match(source, /Lampiran\s+tidak\s+menggantikan\s+deskripsi\s+ini/);
});
