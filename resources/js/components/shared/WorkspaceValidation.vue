<script setup lang="ts">
import { nextTick, onUnmounted, shallowRef } from 'vue';
import { router } from '@inertiajs/vue3';
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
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
    if (state.valueMissing)
        return control.tagName === 'SELECT'
            ? 'Pilih salah satu pilihan.'
            : control.type === 'checkbox'
              ? 'Centang persetujuan ini untuk melanjutkan.'
              : control.type === 'file'
                ? 'Pilih berkas yang ingin diunggah.'
                : 'Lengkapi isian ini.';
    if (state.typeMismatch)
        return control.type === 'email'
            ? 'Masukkan alamat email yang lengkap, misalnya nama@instansi.go.id.'
            : control.type === 'url'
              ? 'Masukkan tautan lengkap yang diawali https://.'
              : 'Sesuaikan format isian dengan petunjuk.';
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
        {
            control,
            label: label
                .replace(/\s*\*|\(wajib\)/gi, '')
                .replace(/\s+/g, ' ')
                .trim(),
            message: message(control),
        },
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
        <ValidationSummary
            :issues="
                issues.map((issue) => ({
                    label: issue.label,
                    message: issue.message,
                    activate: () => focus(issue.control),
                }))
            "
        />
        <slot />
    </div>
</template>
<style scoped>
.workspace-validation {
    min-width: 0;
}
</style>
