<script setup lang="ts">
import { provide, ref, useId } from 'vue';

defineProps<{ title: string; description?: string }>();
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
        <h2 :id="titleId">{{ title }}</h2>
        <p v-if="description" :id="descriptionId" class="sip-tuntas-muted mb-4">
            {{ description }}
        </p>
        <slot />
    </dialog>
</template>
