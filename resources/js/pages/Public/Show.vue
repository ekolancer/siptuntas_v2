<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dateTime } from '@/composables/useAccess';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { ArrowLeft, Download, ExternalLink } from '@lucide/vue';
import { index as portalIndex } from '@/routes/portal';
defineProps<{
    resource: string;
    record: {
        id: number;
        title: string;
        body?: string;
        description?: string;
        published_at?: string;
        file_asset_id?: number;
        external_url?: string;
    };
}>();
</script>
<template>
    <Head :title="record.title" />
    <PublicLayout>
        <Link class="workspace-back" :href="portalIndex(resource)"
            ><ArrowLeft :size="15" aria-hidden="true" />Kembali ke
            {{ resource === 'news' ? 'berita' : 'dokumen' }}</Link
        >
        <article class="workspace-article">
            <time
                v-if="record.published_at"
                :datetime="record.published_at"
                class="workspace-article-date"
                >{{ dateTime(record.published_at) }}</time
            >
            <h1>
                {{ record.title }}
            </h1>
            <p class="workspace-article-body">
                {{ record.body ?? record.description }}
            </p>
            <a
                v-if="record.file_asset_id"
                :href="'/berkas/' + record.file_asset_id"
                class="sip-tuntas-button mt-6"
                ><Download :size="16" class="mr-2" aria-hidden="true" />Unduh
                dokumen</a
            ><a
                v-else-if="record.external_url"
                :href="record.external_url"
                target="_blank"
                rel="noopener noreferrer"
                class="sip-tuntas-button mt-6"
                ><ExternalLink :size="16" class="mr-2" aria-hidden="true" />Buka
                tautan dokumen</a
            >
        </article>
    </PublicLayout>
</template>
