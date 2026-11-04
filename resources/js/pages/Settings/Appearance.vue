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

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Tampilan ruang kerja"
            description="Pilih tema yang nyaman. Pilihan langsung diterapkan dan disimpan pada perangkat ini."
        />
        <AppearanceTabs />
    </div>
</template>
