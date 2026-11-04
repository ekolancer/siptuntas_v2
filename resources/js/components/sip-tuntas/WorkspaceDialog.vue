<script setup lang="ts">
import { computed, provide, ref, useId, useSlots } from 'vue';
import { X } from '@lucide/vue';
import WorkspaceValidation from './WorkspaceValidation.vue';

const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        eyebrow?: string;
        showClose?: boolean;
        idPrefix?: string;
        compact?: boolean;
    }>(),
    { showClose: true },
);

const dialog = ref<HTMLDialogElement>();
const slots = useSlots();
const validation = ref<InstanceType<typeof WorkspaceValidation>>();
provide('sip-tuntas-dialog-container', dialog);
const generatedId = useId();
const titleId = computed(() => `${props.idPrefix ?? generatedId}-title`);
const descriptionId = computed(
    () => `${props.idPrefix ?? generatedId}-description`,
);
function showModal() {
    if (dialog.value && !dialog.value.open) {
        validation.value?.reset();
        dialog.value.showModal();
    }
}
function close(returnValue?: string) {
    if (dialog.value?.open) dialog.value.close(returnValue);
}
defineExpose({ showModal, close });
</script>

<template>
    <dialog
        ref="dialog"
        class="sip-tuntas-dialog premium-surface workspace-dialog-shell"
        :class="{ 'workspace-dialog-compact': compact }"
        :aria-labelledby="titleId"
        :aria-describedby="description ? descriptionId : undefined"
    >
        <div class="workspace-dialog-frame">
            <header class="sip-tuntas-dialog-header workspace-dialog-header">
                <span v-if="slots.icon" class="workspace-dialog-icon"
                    ><slot name="icon"
                /></span>
                <div class="min-w-0">
                    <p v-if="eyebrow" class="workspace-context">
                        {{ eyebrow }}
                    </p>
                    <h2 :id="titleId">{{ title }}</h2>
                    <p
                        v-if="description"
                        :id="descriptionId"
                        class="sip-tuntas-muted mt-2"
                    >
                        {{ description }}
                    </p>
                </div>
                <button
                    v-if="showClose"
                    type="button"
                    class="workspace-dialog-close"
                    aria-label="Tutup dialog"
                    @click="close()"
                >
                    <X :size="18" aria-hidden="true" />
                </button>
            </header>
            <div class="workspace-dialog-body">
                <WorkspaceValidation ref="validation"
                    ><slot
                /></WorkspaceValidation>
            </div>
        </div>
    </dialog>
</template>

<style scoped>
.premium-surface.sip-tuntas-dialog.workspace-dialog-shell {
    width: min(54rem, calc(100vw - 2rem));
    max-width: none;
    max-height: calc(100dvh - 2rem);
    overflow: hidden;
    padding: 0;
    border-radius: 20px;
    background: var(--card);
    border-color: color-mix(in srgb, var(--border) 85%, transparent);
    box-shadow: 0 28px 80px rgb(20 25 48 / 0.22);
}
.workspace-dialog-frame {
    display: flex;
    flex-direction: column;
    max-height: calc(100dvh - 2rem);
}
.premium-surface.sip-tuntas-dialog.workspace-dialog-shell.workspace-dialog-compact {
    width: min(34rem, calc(100vw - 2rem));
}
.workspace-dialog-shell .workspace-dialog-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    gap: 1rem;
    border-bottom: 1px solid var(--border);
    flex-shrink: 0;
    margin: 0;
    padding: 1.5rem 1.75rem;
    border-radius: 0;
    background: var(--card);
}
.workspace-dialog-header > div {
    flex: 1;
}
.workspace-dialog-header .workspace-context {
    margin-bottom: 0.4rem;
    font-size: 0.72rem;
}
.workspace-dialog-header .sip-tuntas-muted {
    max-width: 65ch;
    font-size: 0.82rem;
    line-height: 1.6;
}
.workspace-dialog-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: var(--accent);
    color: var(--accent-foreground);
}
.workspace-dialog-body {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    padding: 1.5rem 1.75rem;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    scrollbar-color: var(--input) transparent;
}
.workspace-dialog-header h2 {
    font-weight: 720;
    line-height: 1.3;
}
.workspace-dialog-close {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    border: 1px solid var(--input);
    border-radius: 10px;
    background: var(--card);
    color: var(--muted-foreground);
}
.workspace-dialog-close:hover {
    background: var(--accent);
    color: var(--accent-foreground);
}
@media (max-width: 767px) {
    .premium-surface.sip-tuntas-dialog.workspace-dialog-shell {
        width: calc(100vw - 1rem);
        max-height: calc(100dvh - 1rem);
        border-radius: 14px;
    }
    .premium-surface.sip-tuntas-dialog.workspace-dialog-shell.workspace-dialog-compact {
        width: calc(100vw - 1rem);
    }
    .workspace-dialog-frame {
        max-height: calc(100dvh - 1rem);
    }
    .workspace-dialog-shell .workspace-dialog-header {
        padding: 1.1rem;
        gap: 0.75rem;
    }
    .workspace-dialog-icon {
        display: none;
    }
    .workspace-dialog-body {
        padding: 1.25rem;
    }
}
</style>
