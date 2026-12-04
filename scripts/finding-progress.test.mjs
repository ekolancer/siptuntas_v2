import { compileFunction } from 'node:vm';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { computed, reactive } from 'vue';

const source = readFileSync(
    new URL('../resources/js/pages/Findings/Show.vue', import.meta.url),
    'utf8',
);
const expression = source.match(
    /const findingProgress = (computed\([\s\S]*?\n\}\));/,
)[1];

await test('progress counts current recommendation statuses, including mixed historical imports', () => {
    const props = reactive({
        finding: { business_status: 'BSS', recommendations: [] },
    });
    const historicalImport = {
        1: { source_status: 'SS' },
        2: { source_status: 'BTL' },
    };
    const finalStatus = (id) =>
        historicalImport[id]?.source_status === props.finding.business_status
            ? historicalImport[id].source_status
            : undefined;
    const progress = compileFunction(`return ${expression}`, [
        'computed',
        'props',
        'finalStatus',
    ])(computed, props, finalStatus);
    for (const [statuses, completed, label] of [
        [['SS', 'BTL'], 1, 'Parsial'],
        [['SS', 'SS'], 2, 'Tuntas'],
        [['BTL', 'BSS', 'TDD'], 0, 'Belum ada saran SS'],
        [['BSS', 'BTL'], 0, 'Belum ada saran SS'],
        [[], 0, 'Belum ada saran SS'],
    ]) {
        props.finding.recommendations = statuses.map(
            (business_status, index) => ({ id: index + 1, business_status }),
        );
        assert.deepEqual(progress.value, {
            completed,
            total: statuses.length,
            label,
        });
    }
});
