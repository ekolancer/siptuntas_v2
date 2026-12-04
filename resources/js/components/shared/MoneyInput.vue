<script setup lang="ts">
import { formatMoneyInput, parseMoneyInput } from '@/lib/moneyInput';
import { ref, watch } from 'vue';

const model = defineModel<string | null>();
const display = ref('');
watch(
    model,
    (value) => {
        display.value = formatMoneyInput(value);
    },
    { immediate: true, flush: 'sync' },
);
function onInput(event: Event, pasted = false) {
    const input = event.target as HTMLInputElement;
    const raw = input.value;
    const caret = input.selectionStart ?? raw.length;
    const significant = raw.slice(0, caret).replace(/\./g, '').length;
    const value = parseMoneyInput(raw, pasted);
    if (value === null) {
        input.value = formatMoneyInput(model.value);
        return;
    }
    model.value = value.endsWith('.') ? value.slice(0, -1) : value;
    display.value = formatMoneyInput(value);
    input.value = display.value;
    let position = 0;
    let count = 0;
    while (position < input.value.length && count < significant) {
        if (input.value[position] !== '.') count++;
        position++;
    }
    input.setSelectionRange(position, position);
}
function onPaste(event: ClipboardEvent) {
    event.preventDefault();
    const input = event.target as HTMLInputElement;
    const text = event.clipboardData?.getData('text') ?? '';
    const value = parseMoneyInput(text, true);
    if (value === null) return;
    const start = input.selectionStart ?? 0;
    const end = input.selectionEnd ?? start;
    const inserted = formatMoneyInput(value);
    input.value =
        input.value.slice(0, start) + inserted + input.value.slice(end);
    input.setSelectionRange(start + inserted.length, start + inserted.length);
    onInput(event);
}
function onKeydown(event: KeyboardEvent) {
    const input = event.target as HTMLInputElement;
    const start = input.selectionStart ?? 0;
    if (start !== input.selectionEnd) return;
    const backspace =
        event.key === 'Backspace' && input.value[start - 1] === '.';
    const forward = event.key === 'Delete' && input.value[start] === '.';
    if (!backspace && !forward) return;
    event.preventDefault();
    input.setRangeText(
        '',
        backspace ? Math.max(0, start - 2) : start,
        backspace ? start : start + 2,
        'start',
    );
    onInput(event);
}
function onBlur() {
    display.value = formatMoneyInput(model.value);
}
</script>

<template>
    <input
        type="text"
        inputmode="decimal"
        data-slot="input"
        class="h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50 aria-invalid:border-destructive md:text-sm"
        :value="display"
        @input="onInput($event)"
        @paste="onPaste"
        @keydown="onKeydown"
        @blur="onBlur"
    />
</template>
