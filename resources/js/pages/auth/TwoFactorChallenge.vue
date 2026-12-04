<script setup lang="ts">
import FormInput from '@/components/shared/FormInput.vue';
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { KeyRound, Smartphone } from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { store } from '@/routes/two-factor/login';
import type { TwoFactorConfigContent } from '@/types';

const showRecoveryInput = ref<boolean>(false);
const code = ref<string>('');

const authConfigContent = computed<TwoFactorConfigContent>(() => {
    if (showRecoveryInput.value) {
        return {
            title: 'Kode pemulihan',
            description:
                'Masukkan salah satu kode pemulihan yang Anda simpan saat mengaktifkan autentikasi dua faktor.',
            buttonText: 'Gunakan kode authenticator',
        };
    }

    return {
        title: 'Verifikasi dua faktor',
        description:
            'Masukkan kode enam digit dari aplikasi authenticator Anda.',
        buttonText: 'Gunakan kode pemulihan',
    };
});

watchEffect(() => {
    setLayoutProps({
        title: authConfigContent.value.title,
        description: authConfigContent.value.description,
    });
});

const toggleRecoveryMode = (clearErrors: () => void): void => {
    showRecoveryInput.value = !showRecoveryInput.value;
    clearErrors();
    code.value = '';
};
</script>

<template>
    <Head title="Verifikasi dua faktor" />

    <div class="space-y-4">
        <template v-if="!showRecoveryInput">
            <Form
                v-bind="store.form()"
                class="otp-pane space-y-4"
                reset-on-error
                @error="code = ''"
                #default="{ errors, processing, clearErrors }"
            >
                <FormInput type="hidden" name="code" :value="code" />
                <div class="otp-slots" :class="{ 'is-error': errors.code }">
                    <div class="otp-box">
                        <InputOTP
                            id="otp"
                            aria-label="Kode autentikasi enam digit"
                            v-model="code"
                            :maxlength="6"
                            :disabled="processing"
                            autofocus
                        >
                            <InputOTPGroup>
                                <InputOTPSlot
                                    v-for="index in 6"
                                    :key="index"
                                    :index="index - 1"
                                    :class="{
                                        'is-filled': code.length >= index,
                                    }"
                                />
                            </InputOTPGroup>
                        </InputOTP>
                    </div>
                    <p class="otp-count" aria-hidden="true">
                        <b>{{ code.length }}</b> dari 6 digit
                    </p>
                    <InputError :message="errors.code" />
                </div>
                <Button
                    type="submit"
                    class="otp-submit w-full"
                    :disabled="processing"
                    >{{ processing ? 'Memverifikasi…' : 'Verifikasi' }}</Button
                >
                <div class="otp-switch">
                    <button
                        type="button"
                        class="otp-toggle"
                        @click="() => toggleRecoveryMode(clearErrors)"
                    >
                        <KeyRound class="otp-toggle-icon" aria-hidden="true" />
                        {{ authConfigContent.buttonText }}
                    </button>
                </div>
            </Form>
        </template>

        <template v-else>
            <Form
                v-bind="store.form()"
                class="otp-pane space-y-4"
                reset-on-error
                #default="{ errors, processing, clearErrors }"
            >
                <div class="otp-field">
                    <label for="recovery-code" class="otp-label"
                        >Kode pemulihan</label
                    >
                    <div
                        class="otp-control"
                        :class="{ 'is-error': errors.recovery_code }"
                    >
                        <KeyRound class="otp-icon" aria-hidden="true" />
                        <Input
                            id="recovery-code"
                            name="recovery_code"
                            type="text"
                            placeholder="Masukkan kode pemulihan"
                            v-focus
                            required
                            :aria-invalid="!!errors.recovery_code"
                        />
                    </div>
                    <InputError :message="errors.recovery_code" />
                </div>
                <Button
                    type="submit"
                    class="otp-submit w-full"
                    :disabled="processing"
                    >{{ processing ? 'Memverifikasi…' : 'Verifikasi' }}</Button
                >

                <div class="otp-switch">
                    <button
                        type="button"
                        class="otp-toggle"
                        @click="() => toggleRecoveryMode(clearErrors)"
                    >
                        <Smartphone
                            class="otp-toggle-icon"
                            aria-hidden="true"
                        />
                        {{ authConfigContent.buttonText }}
                    </button>
                </div>
            </Form>
        </template>
    </div>
</template>

<style scoped>
.otp-pane {
    animation: otp-in 0.45s cubic-bezier(0.16, 1, 0.3, 1) both;
}

/* ---------- Kotak kode 6 digit ---------- */
.otp-slots {
    display: grid;
    justify-items: center;
    gap: 0.75rem;
    text-align: center;
}
.otp-box {
    width: 100%;
}
.otp-slots :deep([data-slot='input-otp-group']) {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 3.25rem));
    gap: 0.5rem;
    justify-content: center;
    width: 100%;
}
.otp-slots :deep([data-slot='input-otp-slot']) {
    width: 100%;
    height: auto;
    aspect-ratio: 1 / 1.1;
    border: 1.5px solid var(--input);
    border-radius: 0.875rem;
    background: var(--card);
    box-shadow: none;
    font-size: 1.375rem;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    transition:
        border-color 0.16s ease,
        box-shadow 0.16s ease,
        transform 0.25s cubic-bezier(0.16, 1, 0.3, 1),
        background-color 0.16s ease;
}
.otp-slots :deep([data-slot='input-otp-slot'].is-filled) {
    border-color: color-mix(in srgb, var(--primary) 45%, var(--input));
    background: var(--accent);
    animation: otp-pop 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.otp-slots :deep([data-slot='input-otp-slot'][data-active='true']) {
    z-index: 1;
    border-color: var(--primary);
    background: var(--card);
    box-shadow: 0 0 0 4px var(--focus-halo);
    transform: translateY(-2px);
}
.otp-slots.is-error :deep([data-slot='input-otp-group']) {
    animation: otp-shake 0.45s ease;
}
.otp-slots.is-error :deep([data-slot='input-otp-slot']) {
    border-color: var(--destructive);
    background: var(--destructive-surface);
}
.otp-count {
    margin: 0;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-variant-numeric: tabular-nums;
}
.otp-count b {
    color: var(--foreground);
}
.otp-slots :deep(p[role='alert']),
.otp-slots > :deep(p:last-child) {
    animation: otp-in 0.3s ease both;
}

/* ---------- Kode pemulihan ---------- */
.otp-field {
    display: grid;
    gap: 0.5rem;
}
.otp-label {
    font-size: 0.8125rem;
    font-weight: 650;
}
.otp-control {
    position: relative;
}
.otp-icon {
    position: absolute;
    top: 50%;
    left: 1rem;
    z-index: 1;
    width: 1.125rem;
    height: 1.125rem;
    color: var(--muted-foreground);
    transform: translateY(-50%);
    pointer-events: none;
    transition:
        color 0.2s ease,
        transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.otp-control:focus-within .otp-icon {
    color: var(--primary);
    transform: translateY(-50%) scale(1.1);
}
.otp-control.is-error .otp-icon {
    color: var(--destructive);
}
.otp-control :deep(input) {
    padding-left: 2.75rem;
    letter-spacing: 0.04em;
}
.otp-control.is-error :deep(input) {
    border-color: var(--destructive);
}

/* ---------- Tombol ---------- */
.otp-submit {
    box-shadow: 0 12px 24px -12px
        color-mix(in srgb, var(--primary) 85%, transparent);
    transition:
        transform 0.2s cubic-bezier(0.16, 1, 0.3, 1),
        box-shadow 0.2s ease;
}
.otp-submit:not(:disabled):hover {
    transform: translateY(-1px);
    box-shadow: 0 16px 28px -12px
        color-mix(in srgb, var(--primary) 90%, transparent);
}
.otp-switch {
    display: flex;
    justify-content: center;
}
.otp-toggle {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    min-height: 2.5rem;
    padding: 0 1rem;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: transparent;
    color: var(--muted-foreground);
    font: inherit;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition:
        color 0.2s ease,
        border-color 0.2s ease,
        background-color 0.2s ease,
        transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
.otp-toggle:hover {
    border-color: var(--border-accent);
    background: var(--accent);
    color: var(--foreground);
    transform: translateY(-1px);
}
.otp-toggle:focus-visible {
    outline: 3px solid var(--ring);
    outline-offset: 3px;
}
.otp-toggle-icon {
    width: 1rem;
    height: 1rem;
    transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.otp-toggle:hover .otp-toggle-icon {
    transform: rotate(-12deg) scale(1.1);
}

@keyframes otp-in {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes otp-pop {
    0% {
        transform: scale(0.88);
    }
    100% {
        transform: none;
    }
}
@keyframes otp-shake {
    0%,
    100% {
        transform: none;
    }
    20% {
        transform: translateX(-6px);
    }
    40% {
        transform: translateX(6px);
    }
    60% {
        transform: translateX(-4px);
    }
    80% {
        transform: translateX(4px);
    }
}
@media (prefers-reduced-motion: reduce) {
    .otp-pane,
    .otp-slots :deep([data-slot='input-otp-slot'].is-filled),
    .otp-slots.is-error :deep([data-slot='input-otp-group']) {
        animation: none;
    }
    .otp-icon,
    .otp-submit,
    .otp-toggle,
    .otp-toggle-icon,
    .otp-slots :deep([data-slot='input-otp-slot']) {
        transition: none;
    }
}
</style>
