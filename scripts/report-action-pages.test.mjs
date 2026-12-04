import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const read = (path) =>
    readFileSync(new URL(`../${path}`, import.meta.url), 'utf8');
await test('add and correction actions navigate to pages, not dialogs', () => {
    const index = read('resources/js/pages/Reports/Index.vue');
    const report = read('resources/js/pages/Reports/Show.vue');
    const finding = read('resources/js/pages/Findings/Show.vue');
    assert.match(index, /router\.get\(\s*'\/laporan\/tambah'\s*,?\s*\)/);
    assert.match(
        report,
        /router\.get\(\s*`\/laporan\/\$\{report.public_id\}\/correct`\s*,?\s*\)/,
    );
    assert.match(
        report,
        /router\.get\(\s*`\/laporan\/\$\{report.public_id\}\/temuan\/tambah`\s*,?\s*\)/,
    );
    assert.match(
        finding,
        /router\.get\(\s*`\/temuan\/\$\{finding.public_id\}\/correct`\s*,?\s*\)/,
    );
    assert.match(finding, /\/saran\/\$\{rec.id\}\/correct/);
    for (const source of [index, report, finding])
        assert.doesNotMatch(
            source,
            /(?:createDialog|correctionDialog|findingDialog)/,
        );
    assert.doesNotMatch(finding, /<FindingTimeline/);
});
await test('portalled custom dropdown keeps globally reachable namespaced styles', () => {
    const dropdown = read('resources/js/components/findings/FindingSelect.vue');
    assert.match(dropdown, /<SelectPortal>/);
    assert.match(dropdown, /<style>/);
    assert.doesNotMatch(dropdown, /<style scoped>|:deep\(/);
    assert.match(
        dropdown,
        /\.finding-select-content\s*\{[^}]*background: var\(--popover\)/,
    );
});
await test('hierarchical form bounds and reason/version inputs stay present', () => {
    const report = read('resources/js/pages/Reports/Form.vue');
    const finding = read('resources/js/pages/Findings/Form.vue');
    assert.ok(
        report.indexOf('Identitas laporan') <
            report.indexOf('Temuan dan saran'),
    );
    assert.match(report, /form.findings.length <= 1/);
    assert.match(report, /form.findings.length >= 200/);
    assert.match(report, /Hapus temuan dan sarannya/);
    assert.match(
        finding,
        /recommendation_version: props.recommendation\?\.content_version/,
    );
    assert.match(
        finding,
        /<textarea\b[^>]*v-model="form.reason"[^>]*\brequired\b[^>]*maxlength="2000"/,
    );
    assert.match(finding, /affected_recommendation_ids/);
});
