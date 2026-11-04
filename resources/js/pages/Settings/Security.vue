<script setup lang="ts">
import { usePage, Form, Head } from '@inertiajs/vue3';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/security';

/* @chisel-2fa */
import type { Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';
/* @end-chisel-2fa */

// oxfmt-ignore
type Props = {
    passwordRules: string;
}  /* @chisel-2fa */ &
    ManageTwoFactorProps; /* @end-chisel-2fa */

const props = defineProps<Props>();
const security = usePage().props.security as
    | { totp_required?: boolean; enrollment_required?: boolean }
    | undefined;

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Keamanan akun',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Keamanan akun" />

    <p
        v-if="security?.enrollment_required"
        class="sip-tuntas-notice"
        role="alert"
    >
        Kebijakan aplikasi mewajibkan TOTP. Aktifkan authenticator dan
        konfirmasikan kode sebelum melanjutkan ke aplikasi.
    </p>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Ubah password"
            description="Gunakan password unik untuk akun Anda."
        />

        <Form
            v-bind="SecurityController.update.form()"
            :options="{
                preserveScroll: true,
            }"
            reset-on-success
            :reset-on-error="[
                'password',
                'password_confirmation',
                'current_password',
            ]"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="current_password">Password saat ini</Label>
                <PasswordInput
                    id="current_password"
                    name="current_password"
                    class="mt-1 block w-full"
                    autocomplete="current-password"
                    placeholder="Password saat ini"
                />
                <InputError :message="errors.current_password" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Password baru</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    class="mt-1 block w-full"
                    autocomplete="new-password"
                    placeholder="Password baru"
                    :passwordrules="props.passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Konfirmasi password</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    class="mt-1 block w-full"
                    autocomplete="new-password"
                    placeholder="Konfirmasi password"
                    :passwordrules="props.passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <div class="workspace-save">
                <p>Gunakan password yang tidak dipakai pada layanan lain.</p>
                <Button
                    :disabled="processing"
                    data-test="update-password-button"
                >
                    {{ processing ? 'Menyimpan…' : 'Simpan password' }}
                </Button>
            </div>
        </Form>
    </div>

    <!-- @chisel-2fa -->
    <ManageTwoFactor
        :canManageTwoFactor="canManageTwoFactor"
        :requiresConfirmation="requiresConfirmation"
        :twoFactorEnabled="twoFactorEnabled"
    />
    <!-- @end-chisel-2fa -->
</template>
