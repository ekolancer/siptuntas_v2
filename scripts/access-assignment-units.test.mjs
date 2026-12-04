import { compileFunction } from 'node:vm';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { computed, reactive } from 'vue';

const source = readFileSync(
    new URL('../resources/js/pages/Admin/Index.vue', import.meta.url),
    'utf8',
);
const expression = source.match(
    /const assignmentUnits = (computed\([\s\S]*?\n\));/,
)[1];

await test('assignment units follow supported scope levels and exclude legacy inspectorate scope', () => {
    const units = [
        { id: 1, name: 'Inspektorat Jenderal', organization_level: 'eselon1' },
        { id: 2, name: 'Sekretariat', organization_level: 'eselon2' },
        { id: 3, name: 'Inspektorat I', organization_level: 'eselon2' },
        { id: 4, name: 'INSPEKTORAT II', organization_level: 'eselon2' },
        { id: 5, name: 'Unit lain', organization_level: 'other' },
    ];
    const props = reactive({ options: { units } });
    const action = reactive({ scope_type: 'global' });
    const result = compileFunction(`return ${expression}`, [
        'computed',
        'props',
        'action',
    ])(computed, props, action);
    for (const [scope, ids] of [
        ['global', []],
        ['audited_eselon1', [1]],
        ['audited_eselon2', [2, 3, 4]],
        ['handling_inspectorate', []],
        ['verifier_team', []],
        ['unknown', []],
    ]) {
        action.scope_type = scope;
        assert.deepEqual(
            result.value.map((unit) => unit.id),
            ids,
            scope,
        );
    }
    action.scope_type = 'audited_eselon1';
    props.options = undefined;
    assert.deepEqual(result.value, []);
});
