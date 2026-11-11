<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/sip-tuntas/WorkspaceAppearance.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Tampilan',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Tampilan" />

    <div class="appearance-compact space-y-4">
        <Heading
            variant="small"
            surface
            title="Tampilan ruang kerja"
            description="Aplikasi menggunakan mode terang untuk seluruh pengguna."
        />
        <AppearanceTabs />
    </div>
</template>
