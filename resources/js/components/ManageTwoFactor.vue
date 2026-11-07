<script setup lang="ts">
import { usePage, useForm } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import { onUnmounted, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import TwoFactorRecoveryCodes from '@/components/TwoFactorRecoveryCodes.vue';
import TwoFactorSetupModal from '@/components/TwoFactorSetupModal.vue';
import { Button } from '@/components/ui/button';
import { usePasswordConfirmation } from '@/composables/usePasswordConfirmation';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { disable, enable } from '@/routes/two-factor';

export type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

withDefaults(defineProps<Props>(), {
    canManageTwoFactor: false,
    requiresConfirmation: false,
    twoFactorEnabled: false,
});

const security = usePage().props.security as
    | { totp_required?: boolean }
    | undefined;

const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const showSetupModal = ref<boolean>(false);
const action = useForm({});
const { run: withPasswordConfirmation, busy: confirming } =
    usePasswordConfirmation();

function startSetup() {
    void withPasswordConfirmation(() => {
        if (hasSetupData.value) showSetupModal.value = true;
        else
            action.post(enable().url, {
                preserveScroll: true,
                onSuccess: () => {
                    showSetupModal.value = true;
                },
            });
    });
}

function disableTwoFactor() {
    void withPasswordConfirmation(() =>
        action.delete(disable().url, { preserveScroll: true }),
    );
}

onUnmounted(() => clearTwoFactorAuthData());
</script>

<template>
    <div v-if="canManageTwoFactor" class="space-y-6">
        <Heading
            variant="small"
            title="Autentikasi dua faktor (TOTP)"
            description="Kelola aplikasi authenticator dan kode pemulihan akun."
        />

        <div
            v-if="!twoFactorEnabled"
            class="flex flex-col items-start justify-start space-y-4"
        >
            <p class="text-sm text-muted-foreground">
                Tambahkan verifikasi saat masuk dengan kode dari aplikasi
                authenticator di ponsel Anda. Simpan kode pemulihan setelah
                aktivasi.
            </p>

            <div>
                <Button
                    :disabled="action.processing || confirming"
                    @click="startSetup"
                >
                    <ShieldCheck v-if="hasSetupData" />
                    {{ hasSetupData ? 'Lanjutkan aktivasi' : 'Aktifkan TOTP' }}
                </Button>
            </div>
        </div>

        <div v-else class="flex flex-col items-start justify-start space-y-4">
            <p class="text-sm text-muted-foreground">
                Autentikasi dua faktor aktif. Gunakan kode dari aplikasi
                authenticator setiap kali diminta saat masuk.
            </p>

            <p v-if="security?.totp_required" class="sip-tuntas-notice">
                TOTP diwajibkan oleh kebijakan aplikasi dan tidak dapat
                dinonaktifkan.
            </p>
            <div v-if="!security?.totp_required" class="relative inline">
                <Button
                    variant="destructive"
                    :disabled="action.processing || confirming"
                    @click="disableTwoFactor"
                >
                    Nonaktifkan TOTP
                </Button>
            </div>

            <TwoFactorRecoveryCodes />
        </div>

        <TwoFactorSetupModal
            v-model:isOpen="showSetupModal"
            :requiresConfirmation="requiresConfirmation"
            :twoFactorEnabled="twoFactorEnabled"
        />
    </div>
</template>
