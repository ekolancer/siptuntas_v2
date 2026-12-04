<script setup lang="ts">
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
import ActionTooltip from '@/components/shared/ActionTooltip.vue';
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import WorkspaceDialog from '@/components/shared/WorkspaceDialog.vue';
import FormInput from '@/components/shared/FormInput.vue';
import FormTextarea from '@/components/shared/FormTextarea.vue';
import { useId } from 'vue';
const props = defineProps<{
    url: string;
    title: string;
    impact: string;
    version: number;
    iconOnly?: boolean;
    resourceLabel?: string;
}>();
const dialog = ref<InstanceType<typeof WorkspaceDialog>>();
const fieldId = useId();
const form = useForm({
    reason: '',
    confirmation: '',
    lock_version: props.version,
});
function open() {
    form.reset();
    form.clearErrors();
    form.lock_version = props.version;
    dialog.value?.showModal();
}
function submit() {
    form.delete(props.url, {
        preserveScroll: true,
        onSuccess: () => dialog.value?.close(),
    });
}
</script>
<template>
    <ActionTooltip label="Hapus permanen" :enabled="iconOnly"
        ><button
            type="button"
            class="sip-tuntas-button danger"
            :class="{ 'report-action-icon': iconOnly }"
            :aria-label="iconOnly ? 'Hapus permanen' : undefined"
            aria-haspopup="dialog"
            @click="open"
        >
            <Trash2 v-if="iconOnly" :size="18" aria-hidden="true" />
            <template v-else>Hapus permanen</template>
        </button></ActionTooltip
    >
    <WorkspaceDialog
        ref="dialog"
        :title="'Hapus ' + (resourceLabel ?? 'Data')"
        compact
    >
        <template #icon><Trash2 :size="20" aria-hidden="true" /></template>
        <form
            class="delete-record-form"
            :aria-busy="form.processing"
            @submit.prevent="submit"
        >
            <div class="delete-record-target">
                <span class="sip-tuntas-muted">Data yang akan dihapus</span
                ><strong>{{ title }}</strong>
            </div>
            <p role="note" class="sip-tuntas-notice danger">
                {{ impact }} Tindakan ini tidak dapat dibatalkan. Audit
                aktivitas tetap disimpan.
            </p>
            <fieldset :disabled="form.processing" class="delete-record-fields">
                <legend class="sr-only">Konfirmasi penghapusan permanen</legend>
                <div class="sip-tuntas-field">
                    <label :for="fieldId + '-reason'">Alasan penghapusan</label>
                    <FormTextarea
                        :id="fieldId + '-reason'"
                        v-model="form.reason"
                        required
                        minlength="5"
                        maxlength="2000"
                    />
                </div>
                <div class="sip-tuntas-field">
                    <label :for="fieldId + '-confirmation'"
                        >Ketik HAPUS untuk mengonfirmasi</label
                    >
                    <FormInput
                        :id="fieldId + '-confirmation'"
                        v-model="form.confirmation"
                        required
                        pattern="HAPUS"
                        autocomplete="off"
                        spellcheck="false"
                    />
                </div>
            </fieldset>
            <ValidationSummary :errors="form.errors" />
            <div class="delete-record-actions">
                <button
                    type="button"
                    class="sip-tuntas-button secondary"
                    :disabled="form.processing"
                    @click="dialog?.close()"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="sip-tuntas-button danger"
                    :disabled="form.processing || form.confirmation !== 'HAPUS'"
                >
                    {{ form.processing ? 'Menghapus…' : 'Hapus permanen' }}
                </button>
            </div>
        </form>
    </WorkspaceDialog>
</template>

<style scoped>
.delete-record-form,
.delete-record-fields {
    display: grid;
    gap: 1rem;
    min-width: 0;
}
.delete-record-target {
    display: grid;
    gap: 0.25rem;
    overflow-wrap: anywhere;
}
.delete-record-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 0.5rem;
    padding-top: 0.875rem;
    border-top: 1px solid var(--border);
}
</style>
