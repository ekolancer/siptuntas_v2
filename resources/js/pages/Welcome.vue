<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { FileText, ArrowUpRight, FolderOpen } from '@lucide/vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { dateTime } from '@/composables/useAccess';
import { index as portalIndex, show as portalShow } from '@/routes/portal';
withDefaults(
    defineProps<{
        articles?: {
            id: number;
            title: string;
            slug?: string;
            excerpt?: string;
            body?: string;
            published_at?: string;
        }[];
        documents?: {
            id: number;
            title: string;
            description?: string;
            external_url?: string;
            file_asset_id?: number;
        }[];
    }>(),
    { articles: () => [], documents: () => [] },
);
const page = usePage();
</script>

<template>
    <Head title="Portal informasi" />
    <PublicLayout>
        <section class="workspace-portal-hero">
            <div>
                <h1>Informasi pengawasan dalam satu tempat.</h1>
                <p>
                    Akses berita dan dokumen publik SIP-TUNTAS. Ikuti informasi
                    yang diterbitkan dan temukan referensi yang Anda perlukan.
                </p>
            </div>
            <aside class="workspace-portal-access">
                <FolderOpen aria-hidden="true" />
                <h2>Ruang kerja pegawai</h2>
                <p>
                    Kelola laporan, bukti tindak lanjut, dan pemantauan sesuai
                    role serta cakupan akses Anda.
                </p>
                <Link
                    :href="page.props.auth?.user ? '/dasbor' : '/login'"
                    class="sip-tuntas-link inline-flex min-h-11 items-center"
                    >{{ page.props.auth?.user ? 'Ruang kerja' : 'Masuk pegawai'
                    }}<ArrowUpRight :size="16" class="ml-2" aria-hidden="true"
                /></Link>
            </aside>
        </section>
        <div class="workspace-portal-columns">
            <section id="berita" class="workspace-portal-section">
                <header>
                    <h2>Berita dan informasi</h2>
                    <Link :href="portalIndex('news')">Semua berita</Link>
                </header>
                <p v-if="!articles.length" class="sip-tuntas-empty">
                    Belum ada berita yang diterbitkan. Informasi terbaru akan
                    tampil di sini.
                </p>
                <div v-else>
                    <article
                        v-for="article in articles.slice(0, 4)"
                        :key="article.id"
                        class="workspace-news-item"
                    >
                        <time
                            v-if="article.published_at"
                            :datetime="article.published_at"
                            >{{ dateTime(article.published_at) }}</time
                        >
                        <h3>
                            <Link
                                :href="
                                    portalShow({
                                        resource: 'news',
                                        id: article.id,
                                    })
                                "
                                >{{ article.title }}</Link
                            >
                        </h3>
                        <p>
                            {{ article.excerpt || article.body?.slice(0, 240) }}
                        </p>
                    </article>
                </div>
            </section>
            <section id="dokumen" class="workspace-portal-section">
                <header>
                    <h2>Dokumen publik</h2>
                    <Link :href="portalIndex('documents')">Semua dokumen</Link>
                </header>
                <p v-if="!documents.length" class="sip-tuntas-empty">
                    Belum ada dokumen publik. Dokumen akan tampil setelah
                    diterbitkan.
                </p>
                <article
                    v-for="document in documents.slice(0, 5)"
                    :key="document.id"
                    class="workspace-document-item"
                >
                    <FileText aria-hidden="true" />
                    <div>
                        <h3>{{ document.title }}</h3>
                        <p>{{ document.description }}</p>
                        <Link
                            :href="
                                portalShow({
                                    resource: 'documents',
                                    id: document.id,
                                })
                            "
                            >Lihat dokumen<ArrowUpRight
                                :size="14"
                                class="ml-1"
                                aria-hidden="true"
                        /></Link>
                    </div>
                </article>
            </section>
        </div>
    </PublicLayout>
</template>
