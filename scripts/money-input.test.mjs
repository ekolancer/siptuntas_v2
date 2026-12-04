import { compileFunction } from 'node:vm';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    formatMoneyInput,
    parseMoneyInput,
} from '../resources/js/lib/moneyInput.ts';
import { readFileSync } from 'node:fs';
import ts from 'typescript';
import { ref, watch } from 'vue';

await test('money display preserves exact backend decimals and large amounts', () => {
    for (const [raw, display] of [
        ['', ''],
        ['0', '0'],
        ['1250000.50', '1.250.000,50'],
        ['9999999999999999999999.99', '9.999.999.999.999.999.999.999,99'],
        ['1234.', '1.234,'],
        ['0001.00', '0.001,00'],
    ]) {
        assert.equal(formatMoneyInput(raw), display);
        assert.equal(parseMoneyInput(display), raw);
    }
    assert.equal(formatMoneyInput(null), '');
});

await test('typing, pasting, empty and invalid values keep canonical payloads', () => {
    assert.equal(parseMoneyInput('1.250.000,50', true), '1250000.50');
    assert.equal(parseMoneyInput('1250000.50', true), '1250000.50');
    assert.equal(parseMoneyInput('1.000', true), '1000');
    assert.equal(parseMoneyInput('1.0000'), '10000');
    assert.equal(parseMoneyInput('0,5'), '0.5');
    for (const invalid of [
        '-1',
        'abc',
        '1,234',
        '1,2,3',
        '12.34,56',
        '99999999999999999999999',
    ]) {
        assert.equal(parseMoneyInput(invalid), null, invalid);
    }
});

await test('component handlers retain cursor and emit only backend-safe values', () => {
    const source = readFileSync(
        new URL(
            '../resources/js/components/shared/MoneyInput.vue',
            import.meta.url,
        ),
        'utf8',
    );
    const script = source
        .match(/<script setup lang="ts">([\s\S]*?)<\/script>/)[1]
        .replace(/^import .*;$/gm, '');
    const code = ts.transpileModule(script, {
        compilerOptions: { target: ts.ScriptTarget.ES2022 },
    }).outputText;
    const model = ref('');
    const handlers = compileFunction(
        `${code}; return { onInput, onPaste, onBlur, onKeydown, display };`,
        ['defineModel', 'ref', 'watch', 'formatMoneyInput', 'parseMoneyInput'],
    )(() => model, ref, watch, formatMoneyInput, parseMoneyInput);
    const input = {
        value: '',
        selectionStart: 0,
        selectionEnd: 0,
        setSelectionRange(start, end) {
            this.selectionStart = start;
            this.selectionEnd = end;
        },
        setRangeText(text, start, end) {
            this.value =
                this.value.slice(0, start) + text + this.value.slice(end);
            this.setSelectionRange(start, start);
        },
    };
    for (const digit of '1250000') {
        const caret = input.selectionStart;
        input.value =
            input.value.slice(0, caret) + digit + input.value.slice(caret);
        input.setSelectionRange(caret + 1, caret + 1);
        handlers.onInput({ target: input });
    }
    assert.equal(input.value, '1.250.000');
    assert.equal(model.value, '1250000');
    input.value += ',';
    input.setSelectionRange(input.value.length, input.value.length);
    handlers.onInput({ target: input });
    assert.equal(model.value, '1250000');
    assert.equal(input.value, '1.250.000,');
    input.value += '50';
    input.setSelectionRange(input.value.length, input.value.length);
    handlers.onInput({ target: input });
    assert.equal(model.value, '1250000.50');
    input.setSelectionRange(0, input.value.length);
    handlers.onPaste({
        target: input,
        preventDefault() {},
        clipboardData: { getData: () => '9999999999999999999999.99' },
    });
    assert.equal(model.value, '9999999999999999999999.99');
    input.value = '';
    input.setSelectionRange(0, 0);
    handlers.onInput({ target: input });
    assert.equal(model.value, '');
    model.value = '1000';
    input.value = handlers.display.value;
    input.setSelectionRange(2, 2);
    handlers.onKeydown({
        target: input,
        key: 'Backspace',
        preventDefault() {},
    });
    assert.equal(model.value, '000');
    model.value = '1234.50';
    assert.equal(handlers.display.value, '1.234,50');
});
