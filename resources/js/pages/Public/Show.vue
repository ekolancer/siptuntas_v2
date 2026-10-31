<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dateTime } from '@/composables/useAccess';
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
    <main class="mx-auto max-w-3xl px-5 py-10">
        <Link class="sip-tuntas-link" :href="'/portal/' + resource"
            >Kembali ke {{ resource === 'news' ? 'berita' : 'dokumen' }}</Link
        >
        <article class="sip-tuntas-section mt-6">
            <p class="sip-tuntas-muted">{{ dateTime(record.published_at) }}</p>
            <h1 class="mt-4 text-3xl leading-tight font-bold">
                {{ record.title }}
            </h1>
            <p class="mt-6 leading-relaxed whitespace-pre-wrap">
                {{ record.body ?? record.description }}
            </p>
            <a
                v-if="record.file_asset_id"
                :href="'/content/files/' + record.file_asset_id"
                class="sip-tuntas-button mt-6"
                >Unduh dokumen</a
            ><a
                v-else-if="record.external_url"
                :href="record.external_url"
                target="_blank"
                rel="noopener noreferrer"
                class="sip-tuntas-button mt-6"
                >Buka tautan dokumen</a
            >
        </article>
        <Link class="sip-tuntas-link inline-flex min-h-11 items-center" href="/"
            >Portal SIP-TUNTAS</Link
        >
    </main>
</template>
