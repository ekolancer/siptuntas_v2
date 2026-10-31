<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Pagination from '@/components/sip-tuntas/Pagination.vue';
import { dateTime } from '@/composables/useAccess';
defineProps<{
    resource: string;
    title: string;
    records: {
        data: {
            id: number;
            title: string;
            excerpt?: string;
            description?: string;
            published_at?: string;
        }[];
        links: [];
    };
}>();
</script>
<template>
    <Head :title="title" />
    <main class="mx-auto max-w-4xl px-5 py-8">
        <div class="sip-tuntas-heading">
            <div>
                <Link class="sip-tuntas-link" href="/"
                    >SIP-TUNTAS · Portal informasi</Link
                >
                <h1 class="mt-5">{{ title }}</h1>
            </div>
            <Link href="/login" class="sip-tuntas-button">Masuk pegawai</Link>
        </div>
        <article
            v-for="record in records.data"
            :key="record.id"
            class="sip-tuntas-section"
        >
            <p class="sip-tuntas-muted">{{ dateTime(record.published_at) }}</p>
            <h2 class="mt-3">
                <Link
                    class="sip-tuntas-link"
                    :href="'/portal/' + resource + '/' + record.id"
                    >{{ record.title }}</Link
                >
            </h2>
            <p class="sip-tuntas-muted">
                {{ record.excerpt ?? record.description }}
            </p>
        </article>
        <p v-if="!records.data.length" class="sip-tuntas-empty">
            Belum ada informasi yang diterbitkan.
        </p>
        <Pagination :links="records.links" />
    </main>
</template>
