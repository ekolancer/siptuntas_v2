<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LockKeyhole, RefreshCw } from '@lucide/vue';
import { nextTick, ref, useTemplateRef } from 'vue';
import AlertError from '@/components/AlertError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { usePasswordConfirmation } from '@/composables/usePasswordConfirmation';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { regenerateRecoveryCodes } from '@/routes/two-factor';

const { recoveryCodesList, fetchRecoveryCodes, errors } = useTwoFactorAuth();
const isRecoveryCodesVisible = ref<boolean>(false);
const recoveryCodeSectionRef = useTemplateRef('recoveryCodeSectionRef');

const { run: withPasswordConfirmation, busy: confirming } =
    usePasswordConfirmation();
const regenerate = useForm({});

function toggleRecoveryCodesVisibility() {
    if (isRecoveryCodesVisible.value) {
        isRecoveryCodesVisible.value = false;
        return;
    }
    void withPasswordConfirmation(async () => {
        if (!recoveryCodesList.value.length) await fetchRecoveryCodes();
        isRecoveryCodesVisible.value = true;
        await nextTick();
        recoveryCodeSectionRef.value?.scrollIntoView({ behavior: 'smooth' });
    });
}

function regenerateCodes() {
    void withPasswordConfirmation(() =>
        regenerate.post(regenerateRecoveryCodes().url, {
            preserveScroll: true,
            onSuccess: fetchRecoveryCodes,
        }),
    );
}
</script>

<template>
    <Card class="w-full">
        <CardHeader>
            <CardTitle class="flex gap-3">
                <LockKeyhole class="size-4" />Kode pemulihan akun
            </CardTitle>
            <CardDescription>
                Gunakan kode pemulihan jika perangkat authenticator tidak
                tersedia. Simpan kode di pengelola password yang aman.
            </CardDescription>
        </CardHeader>
        <CardContent>
            <div
                class="flex flex-col gap-3 select-none sm:flex-row sm:items-center sm:justify-between"
            >
                <Button
                    @click="toggleRecoveryCodesVisibility"
                    class="w-fit"
                    :disabled="confirming"
                >
                    <component
                        :is="isRecoveryCodesVisible ? EyeOff : Eye"
                        class="size-4"
                    />
                    {{
                        isRecoveryCodesVisible
                            ? 'Sembunyikan kode'
                            : 'Lihat kode pemulihan'
                    }}
                </Button>

                <Button
                    v-if="isRecoveryCodesVisible && recoveryCodesList.length"
                    variant="secondary"
                    :disabled="regenerate.processing || confirming"
                    @click="regenerateCodes"
                >
                    <RefreshCw /> Buat kode baru
                </Button>
            </div>
            <div v-if="isRecoveryCodesVisible">
                <div v-if="errors?.length" class="mt-6">
                    <AlertError :errors="errors" />
                </div>
                <div v-else class="mt-3 space-y-3">
                    <div
                        ref="recoveryCodeSectionRef"
                        class="grid gap-1 rounded-lg bg-muted p-4 font-mono text-sm"
                    >
                        <div v-if="!recoveryCodesList.length" class="space-y-2">
                            <div
                                v-for="n in 8"
                                :key="n"
                                class="h-4 animate-pulse rounded bg-muted-foreground/20"
                            ></div>
                        </div>
                        <div
                            v-else
                            v-for="(code, index) in recoveryCodesList"
                            :key="index"
                        >
                            {{ code }}
                        </div>
                    </div>
                    <p class="text-xs text-muted-foreground select-none">
                        Setiap kode hanya dapat digunakan sekali. Pilih
                        <span class="font-bold">Buat kode baru</span> jika Anda
                        memerlukan pengganti.
                    </p>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
