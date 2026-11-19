<script setup lang="ts">
import ActionTooltip from '@/components/sip-tuntas/ActionTooltip.vue';
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import ModalDialog from './ModalDialog.vue';
const props = defineProps<{
    url: string;
    title: string;
    impact: string;
    version: number;
    iconOnly?: boolean;
}>();
const dialog = ref<InstanceType<typeof ModalDialog>>();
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
    <ActionTooltip label="Hapus permanen" :enabled="iconOnly"><button
        type="button"
        class="sip-tuntas-button danger"
        :class="{ 'report-action-icon': iconOnly }"
        :aria-label="iconOnly ? 'Hapus permanen' : undefined"
        aria-haspopup="dialog"
        @click="open"
    >
        <Trash2 v-if="iconOnly" :size="18" aria-hidden="true" />
        <template v-else>Hapus permanen</template>
    </button></ActionTooltip>
    <ModalDialog ref="dialog" :title="'Hapus ' + title" show-close>
        <form @submit.prevent="submit">
            <p role="note">
                {{ impact }} Tindakan ini tidak dapat dibatalkan. Audit
                aktivitas tetap disimpan.
            </p>
            <label class="mt-4 block"
                >Alasan penghapusan<textarea
                    v-model="form.reason"
                    required
                    minlength="5"
                    maxlength="2000"
                    class="sip-tuntas-input w-full"
                />
            </label>
            <label class="mt-4 block"
                >Ketik HAPUS untuk mengonfirmasi<input
                    v-model="form.confirmation"
                    required
                    pattern="HAPUS"
                    autocomplete="off"
                    class="sip-tuntas-input w-full"
            /></label>
            <div
                v-if="Object.keys(form.errors).length"
                role="alert"
                class="sip-tuntas-notice danger"
            >
                <p v-for="(error, key) in form.errors" :key="key">
                    {{ error }}
                </p>
            </div>
            <div class="sip-tuntas-actions mt-4">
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
    </ModalDialog>
</template>
