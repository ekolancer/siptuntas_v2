import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const read = path => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8');
test('add and correction actions navigate to pages, not dialogs', () => {
    const index = read('resources/js/pages/Reports/Index.vue');
    const report = read('resources/js/pages/Reports/Show.vue');
    const finding = read('resources/js/pages/Findings/Show.vue');
    assert.match(index, /router\.get\('\/laporan\/tambah'\)/);
    assert.match(report, /router\.get\(`\/laporan\/\$\{report.public_id\}\/correct`\)/);
    assert.match(report, /router\.get\(`\/laporan\/\$\{report.public_id\}\/temuan\/tambah`\)/);
    assert.match(finding, /router\.get\(`\/temuan\/\$\{finding.public_id\}\/correct`\)/);
    assert.match(finding, /\/saran\/\$\{rec.id\}\/correct/);
    for (const source of [index, report, finding]) assert.doesNotMatch(source, /(?:createDialog|correctionDialog|findingDialog)/);
    assert.doesNotMatch(finding, /<FindingTimeline/);
});
test('hierarchical form bounds and reason/version inputs stay present', () => {
    const report = read('resources/js/pages/Reports/Form.vue');
    const finding = read('resources/js/pages/Findings/Form.vue');
    assert.ok(report.indexOf('Identitas laporan') < report.indexOf('Temuan dan saran'));
    assert.match(report, /form.findings.length <= 1/);
    assert.match(report, /form.findings.length >= 200/);
    assert.match(report, /Hapus temuan dan sarannya/);
    assert.match(finding, /recommendation_version: props.recommendation\?\.content_version/);
    assert.match(finding, /v-model="form.reason" required maxlength="2000"/);
    assert.match(finding, /affected_recommendation_ids/);
});
