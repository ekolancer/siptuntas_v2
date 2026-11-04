<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Pagination from '@/components/sip-tuntas/Pagination.vue';
import { dateTime } from '@/composables/useAccess';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { ArrowLeft, FileText, ArrowUpRight } from '@lucide/vue';
import { show as portalShow } from '@/routes/portal';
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
    <PublicLayout>
        <Link href="/" class="workspace-back"
            ><ArrowLeft :size="15" aria-hidden="true" />Portal informasi</Link
        >
        <header class="workspace-public-heading">
            <h1>{{ title }}</h1>
            <p>
                {{
                    resource === 'news'
                        ? 'Berita dan informasi terbaru yang diterbitkan melalui SIP-TUNTAS.'
                        : 'Temukan dokumen dan referensi yang tersedia untuk publik.'
                }}
            </p>
        </header>
        <div class="workspace-public-list">
            <article
                v-for="record in records.data"
                :key="record.id"
                :class="
                    resource === 'news'
                        ? 'workspace-news-item'
                        : 'workspace-document-item'
                "
            >
                <FileText v-if="resource !== 'news'" aria-hidden="true" />
                <div>
                    <time
                        v-if="record.published_at"
                        :datetime="record.published_at"
                        >{{ dateTime(record.published_at) }}</time
                    >
                    <h2 class="mt-2 text-lg font-semibold">
                        <Link :href="portalShow({ resource, id: record.id })">{{
                            record.title
                        }}</Link>
                    </h2>
                    <p class="sip-tuntas-muted mt-2">
                        {{ record.excerpt ?? record.description }}
                    </p>
                    <Link
                        v-if="resource !== 'news'"
                        :href="portalShow({ resource, id: record.id })"
                        >Lihat dokumen
                        <ArrowUpRight
                            :size="14"
                            class="ml-1"
                            aria-hidden="true"
                    /></Link>
                </div>
            </article>
            <p v-if="!records.data.length" class="sip-tuntas-empty">
                Belum ada informasi yang diterbitkan. Informasi akan tersedia di
                halaman ini setelah dipublikasikan.
            </p>
            <Pagination :links="records.links" />
        </div>
    </PublicLayout>
</template>
