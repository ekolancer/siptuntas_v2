<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import { useForm } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { Check, Copy, ScanLine } from '@lucide/vue';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import AlertError from '@/components/AlertError.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import WorkspaceDialog from '@/components/sip-tuntas/WorkspaceDialog.vue';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { usePasswordConfirmation } from '@/composables/usePasswordConfirmation';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { confirm } from '@/routes/two-factor';
import type { TwoFactorConfigContent } from '@/types';

type Props = {
    requiresConfirmation: boolean;
    twoFactorEnabled: boolean;
};

const props = defineProps<Props>();
const isOpen = defineModel<boolean>('isOpen');
const setupDialog = ref<InstanceType<typeof WorkspaceDialog>>();

const { copy, copied } = useClipboard();
const { qrCodeSvg, manualSetupKey, clearSetupData, fetchSetupData, errors } =
    useTwoFactorAuth();

const showVerificationStep = ref(false);
const verification = useForm({ code: '' });
const { run: withPasswordConfirmation, busy: confirming } =
    usePasswordConfirmation();

function submitVerification() {
    if (verification.code.length !== 6 || verification.processing) return;
    void withPasswordConfirmation(() =>
        verification.post(confirm().url, {
            errorBag: 'confirmTwoFactorAuthentication',
            preserveScroll: true,
            onSuccess: () => {
                isOpen.value = false;
            },
            onFinish: () => verification.reset('code'),
        }),
    );
}

const pinInputContainerRef = useTemplateRef('pinInputContainerRef');

const modalConfig = computed<TwoFactorConfigContent>(() => {
    if (props.twoFactorEnabled) {
        return {
            title: 'Autentikasi dua faktor aktif',
            description:
                'Autentikasi dua faktor sudah aktif. Gunakan aplikasi authenticator Anda saat masuk.',
            buttonText: 'Tutup',
        };
    }

    if (showVerificationStep.value) {
        return {
            title: 'Verifikasi kode authenticator',
            description:
                'Masukkan kode enam digit dari aplikasi authenticator Anda.',
            buttonText: 'Lanjutkan',
        };
    }

    return {
        title: 'Hubungkan aplikasi authenticator',
        description:
            'Pindai kode QR atau masukkan kunci penyiapan di aplikasi authenticator, lalu lanjutkan verifikasi.',
        buttonText: 'Lanjutkan',
    };
});

const handleModalNextStep = () => {
    if (props.requiresConfirmation) {
        showVerificationStep.value = true;

        nextTick(() => {
            pinInputContainerRef.value?.querySelector('input')?.focus();
        });

        return;
    }

    clearSetupData();
    isOpen.value = false;
};

const resetModalState = () => {
    if (props.twoFactorEnabled) {
        clearSetupData();
    }

    showVerificationStep.value = false;
    verification.resetAndClearErrors();
};

watch(
    () => isOpen.value,
    async (open) => {
        if (!open) {
            setupDialog.value?.close();
            resetModalState();

            return;
        }

        await nextTick();
        setupDialog.value?.showModal();

        if (!qrCodeSvg.value) {
            await withPasswordConfirmation(fetchSetupData);
            if (!qrCodeSvg.value && !errors.value.length) isOpen.value = false;
        }
    },
);
</script>

<template>
    <WorkspaceDialog
        ref="setupDialog"
        compact
        :title="modalConfig.title"
        :description="modalConfig.description"
        eyebrow="Keamanan akun"
        id-prefix="account-authenticator-setup"
        @close="isOpen = false"
    >
        <template #icon><ScanLine :size="22" aria-hidden="true" /></template>

        <div
            class="relative flex w-auto flex-col items-center justify-center space-y-5"
        >
            <template v-if="!showVerificationStep">
                <AlertError v-if="errors?.length" :errors="errors" />
                <template v-else>
                    <div
                        class="relative mx-auto flex max-w-md items-center overflow-hidden"
                    >
                        <div
                            class="relative mx-auto aspect-square w-64 overflow-hidden rounded-lg border border-border"
                        >
                            <div
                                v-if="!qrCodeSvg"
                                class="absolute inset-0 z-10 flex aspect-square h-auto w-full animate-pulse items-center justify-center bg-background"
                            >
                                <Spinner class="size-6" />
                            </div>
                            <div
                                v-else
                                class="relative z-10 overflow-hidden border p-5"
                            >
                                <div
                                    v-html="qrCodeSvg"
                                    class="flex aspect-square size-full items-center justify-center"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="flex w-full items-center space-x-5">
                        <Button class="w-full" @click="handleModalNextStep">
                            {{ modalConfig.buttonText }}
                        </Button>
                    </div>

                    <div
                        class="relative flex w-full items-center justify-center"
                    >
                        <div
                            class="absolute inset-0 top-1/2 h-px w-full bg-border"
                        />
                        <span class="relative bg-card px-2 py-1"
                            >atau masukkan kunci secara manual</span
                        >
                    </div>

                    <div
                        class="flex w-full items-center justify-center space-x-2"
                    >
                        <div
                            class="flex w-full items-stretch overflow-hidden rounded-xl border border-border"
                        >
                            <div
                                v-if="!manualSetupKey"
                                class="flex h-full w-full items-center justify-center bg-muted p-3"
                            >
                                <Spinner />
                            </div>
                            <template v-else>
                                <FormInput
                                    aria-label="Kunci penyiapan authenticator"
                                    type="text"
                                    readonly
                                    :value="manualSetupKey"
                                    class="h-full w-full bg-background p-3 text-foreground"
                                />
                                <button
                                    type="button"
                                    :aria-label="
                                        copied
                                            ? 'Kunci tersalin'
                                            : 'Salin kunci penyiapan'
                                    "
                                    @click="copy(manualSetupKey || '')"
                                    class="relative block h-auto border-l border-border px-3 hover:bg-muted"
                                >
                                    <Check
                                        v-if="copied"
                                        class="w-4 text-success"
                                    />
                                    <Copy v-else class="w-4" />
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </template>

            <template v-else>
                <form @submit.prevent="submitVerification">
                    <div
                        ref="pinInputContainerRef"
                        class="relative w-full space-y-3"
                    >
                        <div
                            class="flex w-full flex-col items-center justify-center space-y-3 py-2"
                        >
                            <InputOTP
                                id="otp"
                                aria-label="Kode autentikasi enam digit"
                                v-model="verification.code"
                                :maxlength="6"
                                :disabled="
                                    verification.processing || confirming
                                "
                                autofocus
                            >
                                <InputOTPGroup>
                                    <InputOTPSlot
                                        v-for="index in 6"
                                        :key="index"
                                        :index="index - 1"
                                    />
                                </InputOTPGroup>
                            </InputOTP>
                            <InputError :message="verification.errors.code" />
                        </div>

                        <div class="flex w-full items-center space-x-5">
                            <Button
                                type="button"
                                variant="outline"
                                class="w-auto flex-1"
                                @click="showVerificationStep = false"
                                :disabled="
                                    verification.processing || confirming
                                "
                            >
                                Kembali
                            </Button>
                            <Button
                                type="submit"
                                class="w-auto flex-1"
                                :disabled="
                                    verification.processing ||
                                    confirming ||
                                    verification.code.length < 6
                                "
                            >
                                {{
                                    verification.processing
                                        ? 'Memverifikasi…'
                                        : 'Verifikasi'
                                }}
                            </Button>
                        </div>
                    </div>
                </form>
            </template>
        </div>
    </WorkspaceDialog>
</template>
