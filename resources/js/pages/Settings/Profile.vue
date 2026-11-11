<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';

import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profil akun',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Profil akun" />

    <div class="profile-compact flex flex-col space-y-4">
        <Heading
            variant="small"
            surface
            title="Profil akun"
            description="Nama dan alamat email yang digunakan pada akun Anda."
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-4"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nama lengkap</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Nama lengkap Anda"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Alamat email</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="Alamat email Anda"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div class="workspace-save">
                <p>Periksa kembali data sebelum menyimpan.</p>
                <Button
                    :disabled="processing"
                    data-test="update-profile-button"
                    >{{ processing ? 'Menyimpan…' : 'Simpan profil' }}</Button
                >
            </div>
        </Form>
    </div>
</template>
