<script setup lang="ts">
import { onUnmounted, provide, readonly, ref, useId } from 'vue';
import { toast } from 'vue-sonner';
import PasswordInput from '@/components/PasswordInput.vue';
import WorkspaceDialog from '@/components/shared/WorkspaceDialog.vue';
import { passwordConfirmationKey } from '@/composables/usePasswordConfirmation';
import { confirmation } from '@/routes/password';
import { store } from '@/routes/password/confirm';

const dialog = ref<InstanceType<typeof WorkspaceDialog>>();
const inputId = useId();
const password = ref('');
const error = ref('');
const busy = ref(false);
const verifying = ref(false);
let resolveConfirmation: ((confirmed: boolean) => void) | undefined;

function requestHeaders() {
    return {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN':
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
                ?.content ?? '',
    };
}

function finish(confirmed: boolean) {
    const resolve = resolveConfirmation;
    resolveConfirmation = undefined;
    password.value = '';
    error.value = '';
    resolve?.(confirmed);
}

async function run(action: () => void | Promise<void>) {
    if (busy.value || verifying.value) return;
    busy.value = true;
    try {
        const response = await fetch(confirmation().url, {
            headers: requestHeaders(),
            cache: 'no-store',
        });
        if (!response.ok) throw new Error('Password confirmation unavailable');
        const { confirmed } = await response.json();
        if (!confirmed) {
            if (!dialog.value) return;
            const allowed = await new Promise<boolean>((resolve) => {
                resolveConfirmation = resolve;
                dialog.value?.showModal();
                document.getElementById(inputId)?.focus();
            });
            if (!allowed) return;
        }
        await action();
    } catch {
        toast.error('Aksi tidak dapat dilanjutkan', {
            description:
                'Sesi tidak dapat diverifikasi. Muat ulang halaman dan coba lagi.',
        });
    } finally {
        busy.value = false;
    }
}

async function verify() {
    if (verifying.value || !resolveConfirmation) return;
    verifying.value = true;
    error.value = '';
    try {
        const response = await fetch(store().url, {
            method: 'POST',
            headers: requestHeaders(),
            body: JSON.stringify({ password: password.value }),
        });
        if (!response.ok || response.redirected) {
            error.value =
                response.status === 422
                    ? 'Password tidak sesuai. Coba lagi.'
                    : 'Konfirmasi gagal. Periksa sesi Anda dan coba lagi.';
            return;
        }
        finish(true);
        dialog.value?.close();
    } catch {
        error.value = 'Konfirmasi gagal. Periksa koneksi dan coba lagi.';
    } finally {
        password.value = '';
        verifying.value = false;
    }
}

provide(passwordConfirmationKey, { busy: readonly(busy), run });
onUnmounted(() => finish(false));
</script>

<template>
    <slot />
    <WorkspaceDialog
        ref="dialog"
        title="Konfirmasi password"
        description="Masukkan password akun untuk melanjutkan. Isian di halaman ini tetap tersedia."
        compact
        @close="finish(false)"
    >
        <form class="space-y-4" @submit.prevent="verify">
            <label :for="inputId">Password akun</label>
            <PasswordInput
                :id="inputId"
                v-model="password"
                required
                autocomplete="current-password"
            />
            <p v-if="error" class="text-sm text-destructive" role="alert">
                {{ error }}
            </p>
            <button class="sip-tuntas-button" :disabled="verifying">
                {{ verifying ? 'Memverifikasi…' : 'Konfirmasi dan lanjutkan' }}
            </button>
        </form>
    </WorkspaceDialog>
</template>
