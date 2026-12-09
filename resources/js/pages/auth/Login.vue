<script setup lang="ts">
import TurnstileChallenge from '@/components/TurnstileChallenge.vue';
import { ref } from 'vue';
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { AtSign, KeyRound } from '@lucide/vue';

import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    inheritAttrs: false,
    layout: {
        title: 'Masuk',
        description: 'Gunakan akun yang telah diberikan akses.',
    },
});

const challenge = ref<InstanceType<typeof TurnstileChallenge>>();
const verified = ref(false);
defineProps<{
    turnstile: { enabled: boolean; siteKey?: string };
    status?: string;
    loginLimitMessage?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Masuk" />

    <div
        v-if="status"
        class="login-status"
        :class="{ 'login-warning': status.startsWith('Sesi') }"
        role="status"
        aria-live="polite"
    >
        {{ status }}
    </div>

    <div
        v-if="loginLimitMessage"
        class="login-status login-warning"
        role="alert"
    >
        {{ loginLimitMessage }}
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="login-form"
        @finish="challenge?.reset()"
    >
        <div class="login-fields">
            <div class="login-field">
                <Label for="email" class="login-label"
                    >Email atau Username</Label
                >
                <div class="login-field-wrap">
                    <AtSign :size="17" aria-hidden="true" />
                    <Input
                        id="email"
                        :aria-invalid="errors.email ? true : undefined"
                        :aria-describedby="
                            errors.email ? 'login-email-error' : undefined
                        "
                        type="text"
                        name="email"
                        required
                        v-focus
                        autocomplete="username"
                        placeholder="Email atau Username"
                        class="login-input"
                    />
                </div>
                <InputError
                    id="login-email-error"
                    :message="errors.email"
                    class="login-form-error"
                />
            </div>

            <div class="login-field">
                <div class="login-label-row">
                    <Label for="password" class="login-label">Password</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="login-link"
                    >
                        Lupa password?
                    </TextLink>
                </div>
                <div class="login-field-wrap">
                    <KeyRound :size="17" aria-hidden="true" />
                    <PasswordInput
                        id="password"
                        :aria-invalid="errors.password ? true : undefined"
                        :aria-describedby="
                            errors.password ? 'login-password-error' : undefined
                        "
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Password"
                        class="login-input"
                    />
                </div>
                <InputError
                    id="login-password-error"
                    :message="errors.password"
                    class="login-form-error"
                />
            </div>

            <TurnstileChallenge v-if="turnstile.enabled" ref="challenge" :site-key="turnstile.siteKey" @verified="verified = $event" />
            <InputError :message="errors['cf-turnstile-response']" class="login-form-error" />

            <Button
                type="submit"
                class="login-submit"
                :disabled="processing || (turnstile.enabled && !verified)"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                {{ processing ? 'Memverifikasi…' : 'Masuk' }}
            </Button>
        </div>
    </Form>
</template>
