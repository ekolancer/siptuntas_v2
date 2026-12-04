<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Masuk" />

    <div v-if="status" class="login-status" role="status" aria-live="polite">
        {{ status }}
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="login-form"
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

            <div class="flex items-center justify-between">
                <Label for="remember" class="login-remember">
                    <Checkbox
                        id="remember"
                        name="remember"
                        class="login-checkbox"
                    />
                    <span>Ingat saya</span>
                </Label>
            </div>

            <Button
                type="submit"
                class="login-submit"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                {{ processing ? 'Memverifikasi…' : 'Masuk' }}
            </Button>
        </div>
    </Form>
</template>
