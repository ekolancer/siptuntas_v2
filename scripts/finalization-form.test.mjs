import { compileFunction } from 'node:vm';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import ts from 'typescript';

const source = readFileSync(
    new URL(
        '../resources/js/components/findings/FinalizationForm.vue',
        import.meta.url,
    ),
    'utf8',
);

await test('returning to verifier targets only current recommendation without manual selection', () => {
    const handlers = ['choose', 'submit']
        .map(
            (name) =>
                source.match(
                    new RegExp(`function ${name}\\([\\s\\S]*?\\n\\}`),
                )[0],
        )
        .join('\n');
    const requests = [];
    const form = {
        recommendation_ids: [],
        clearErrors() {},
        post(url) {
            requests.push({
                url,
                ids: [...this.recommendation_ids],
                action: this.action,
            });
        },
    };
    const action = { value: 'approve' };
    const code = ts.transpileModule(handlers, {}).outputText;
    const { choose, submit } = compileFunction(
        `${code}; return { choose, submit };`,
        ['form', 'action', 'recommendation', 'props'],
    )(
        form,
        action,
        { value: { id: 42 } },
        { finding: { public_id: 'current' } },
    );
    for (const value of [
        'return_verifier',
        'return_pic',
        'approve',
        'return_verifier',
    ]) {
        choose(value);
        assert.deepEqual(form.recommendation_ids, [42]);
        form.recommendation_ids = [99];
        submit();
        assert.deepEqual(requests.at(-1), {
            url: `/temuan/current/${value === 'return_verifier' ? 'kembalikan-verifikator' : 'finalize'}`,
            ids: [42],
            action: value,
        });
    }
    assert.doesNotMatch(
        source,
        /v-model="form.recommendation_ids"|Pilih saran yang perlu dinilai ulang/,
    );
});
