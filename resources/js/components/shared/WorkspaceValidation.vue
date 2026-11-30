<script setup lang="ts">
import { nextTick, onUnmounted, shallowRef } from 'vue';
import { router } from '@inertiajs/vue3';
import { CircleAlert } from '@lucide/vue';
type Control = HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement;
const issues = shallowRef<
    { control: Control; label: string; message: string }[]
>([]);
let focusPending = false;
function reset() {
    issues.value = [];
}
const offNavigate = router.on('navigate', reset);
onUnmounted(offNavigate);
defineExpose({ reset });
function focus(control: Control) {
    const proxyControl = control
        .closest('.sip-tuntas-field')
        ?.querySelector<HTMLElement>(
            control.tagName === 'SELECT'
                ? '[role="combobox"]'
                : control.type === 'file'
                  ? 'button'
                  : '[data-validation-proxy]',
        );
    const visibleControl = proxyControl ?? control;
    visibleControl?.focus();
}
function message(control: Control) {
    const state = control.validity;
    if (state.customError) return control.validationMessage;
    if (state.valueMissing) return 'Isian ini wajib dilengkapi.';
    if (state.typeMismatch)
        return 'Gunakan format yang sesuai dengan jenis isian.';
    if (state.rangeUnderflow || state.rangeOverflow)
        return 'Nilai berada di luar rentang yang diizinkan.';
    if (state.tooShort || state.tooLong)
        return 'Panjang isian belum sesuai ketentuan.';
    if (state.patternMismatch) return 'Format isian belum sesuai petunjuk.';
    return 'Periksa kembali nilai yang dimasukkan.';
}
function invalid(event: Event) {
    const control = event.target as Control;
    if (control.closest('.workspace-validation') !== event.currentTarget)
        return;
    event.preventDefault();
    event.stopPropagation();
    const label =
        control.labels?.[0]?.textContent?.trim() ||
        control
            .closest('.sip-tuntas-field')
            ?.querySelector('label')
            ?.textContent?.trim() ||
        control.getAttribute('aria-label') ||
        control.name ||
        'Isian formulir';
    issues.value = [
        ...issues.value.filter((issue) => issue.control !== control),
        { control, label, message: message(control) },
    ];
    if (!focusPending) {
        focusPending = true;
        void nextTick(() => {
            focusPending = false;
            if (issues.value[0]) focus(issues.value[0].control);
        });
    }
}
function update(event: Event) {
    const control = event.target as Control;
    issues.value = issues.value.filter(
        (issue) =>
            issue.control.isConnected &&
            (issue.control !== control || !control.validity?.valid),
    );
}
</script>
<template>
    <div
        class="workspace-validation"
        @invalid.capture="invalid"
        @input.capture="update"
        @change.capture="update"
        @submit.capture="issues = []"
    >
        <div
            v-if="issues.length"
            class="workspace-validation-notice"
            role="alert"
        >
            <CircleAlert :size="19" aria-hidden="true" />
            <div>
                <strong>Periksa kembali isian Anda</strong>
                <ul>
                    <li v-for="(issue, index) in issues" :key="index">
                        <button type="button" @click="focus(issue.control)">
                            {{ issue.label }}: {{ issue.message }}
                        </button>
                    </li>
                </ul>
            </div>
        </div>
        <slot />
    </div>
</template>
<style scoped>
.workspace-validation {
    min-width: 0;
}
.workspace-validation-notice {
    display: flex;
    align-items: start;
    gap: 0.625rem;
    padding: 0.75rem 0.875rem;
    margin-bottom: 1rem;
    border: 1px solid var(--destructive);
    border-radius: 10px;
    background: var(--card);
}
.workspace-validation-notice > svg {
    flex-shrink: 0;
    color: var(--destructive);
    margin-top: 0.1rem;
}
.workspace-validation-notice strong {
    font-size: 0.85rem;
}
.workspace-validation-notice ul {
    margin-top: 0.4rem;
    display: grid;
    gap: 0.35rem;
}
.workspace-validation-notice button {
    text-align: left;
    font-size: 0.8rem;
    text-decoration: underline;
    text-underline-offset: 3px;
}
</style>
