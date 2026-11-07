<script setup lang="ts">
import { provide, ref, useId } from 'vue';
import { X } from '@lucide/vue';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        eyebrow?: string;
        showClose?: boolean;
    }>(),
    { showClose: false },
);
const dialog = ref<HTMLDialogElement>();
provide('sip-tuntas-dialog-container', dialog);
const titleId = useId();
const descriptionId = useId();

function showModal() {
    if (dialog.value && !dialog.value.open) dialog.value.showModal();
}

function close(returnValue?: string) {
    if (dialog.value?.open) dialog.value.close(returnValue);
}

defineExpose({ showModal, close });
</script>

<template>
    <dialog
        ref="dialog"
        class="sip-tuntas-dialog"
        :aria-labelledby="titleId"
        :aria-describedby="description ? descriptionId : undefined"
    >
        <header class="sip-tuntas-dialog-header">
            <div class="sip-tuntas-dialog-heading">
                <p v-if="eyebrow" class="sip-tuntas-dialog-eyebrow">
                    {{ eyebrow }}
                </p>
                <h2 :id="titleId">{{ title }}</h2>
                <p
                    v-if="description"
                    :id="descriptionId"
                    class="sip-tuntas-muted sip-tuntas-dialog-description"
                >
                    {{ description }}
                </p>
            </div>
            <button
                v-if="showClose"
                type="button"
                class="sip-tuntas-dialog-close"
                aria-label="Tutup dialog"
                @click="close()"
            >
                <X :size="18" aria-hidden="true" />
            </button>
        </header>
        <slot />
    </dialog>
</template>

<style scoped>
.sip-tuntas-dialog-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 1.2rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border);
}
.sip-tuntas-dialog-heading {
    min-width: 0;
}
.sip-tuntas-dialog-eyebrow {
    margin: 0 0 0.35rem;
    color: var(--link);
    font-size: 0.68rem;
    font-weight: 750;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}
.sip-tuntas-dialog-header h2 {
    margin: 0;
    font-size: 1.3rem;
    font-weight: 720;
    letter-spacing: -0.03em;
    line-height: 1.25;
}
.sip-tuntas-dialog-description {
    max-width: 60ch;
    margin: 0.45rem 0 0;
    font-size: 0.85rem;
    line-height: 1.5;
}
.sip-tuntas-dialog-close {
    display: grid;
    flex: 0 0 2.75rem;
    width: 2.75rem;
    height: 2.75rem;
    place-items: center;
    border: 1px solid var(--border);
    border-radius: 0.7rem;
    background: var(--card);
    color: var(--muted-foreground);
    cursor: pointer;
    transition:
        background-color 140ms ease,
        color 140ms ease,
        border-color 140ms ease;
}
.sip-tuntas-dialog-close:hover {
    border-color: var(--border-accent);
    background: var(--muted);
    color: var(--foreground);
}
.sip-tuntas-dialog-close:focus-visible {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}
@media (prefers-reduced-motion: reduce) {
    .sip-tuntas-dialog-close {
        transition: none;
    }
}
</style>
