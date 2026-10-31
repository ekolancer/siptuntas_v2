<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { dateTime } from '@/composables/useAccess';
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
    <div class="min-h-dvh">
        <header class="border-b border-border bg-card">
            <div
                class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-5"
            >
                <Link href="/" class="text-xl font-bold tracking-tight"
                    >SIP-TUNTAS<span
                        class="mt-1 block text-xs font-normal tracking-normal text-muted-foreground"
                        >Sistem informasi pengawasan dan tindak lanjut</span
                    ></Link
                >
                <nav aria-label="Navigasi portal" class="sip-tuntas-actions">
                    <a href="#berita" class="sip-tuntas-button secondary"
                        >Berita</a
                    ><a href="#dokumen" class="sip-tuntas-button secondary"
                        >Dokumen</a
                    ><Link
                        :href="page.props.auth?.user ? '/dashboard' : '/login'"
                        class="sip-tuntas-button"
                        >{{
                            page.props.auth?.user
                                ? 'Buka ruang kerja'
                                : 'Masuk pegawai'
                        }}</Link
                    >
                </nav>
            </div>
        </header>
        <main class="mx-auto max-w-6xl px-5 py-10">
            <section class="border-b border-border pb-10">
                <p class="sip-tuntas-eyebrow">PORTAL INFORMASI</p>
                <h1
                    class="max-w-3xl text-3xl leading-tight font-bold tracking-tight sm:text-4xl"
                >
                    Pengawasan yang tercatat.<br />Tindak lanjut yang dapat
                    ditelusuri.
                </h1>
                <p class="mt-5 max-w-2xl leading-relaxed text-muted-foreground">
                    Akses informasi dan dokumen yang diterbitkan. Pegawai dapat
                    masuk ke ruang kerja untuk mengelola laporan pemeriksaan,
                    bukti tindak lanjut, dan pemantauan sesuai kewenangan.
                </p>
            </section>
            <section id="berita" class="py-8">
                <div class="sip-tuntas-heading">
                    <h2 class="text-xl font-semibold">Berita dan informasi</h2>
                    <Link class="sip-tuntas-link" href="/portal/news"
                        >Semua berita</Link
                    >
                </div>
                <div
                    v-if="!articles.length"
                    class="sip-tuntas-section sip-tuntas-empty"
                >
                    Belum ada berita yang diterbitkan.
                </div>
                <article
                    v-for="article in articles"
                    :key="article.id"
                    class="border-b border-border py-6"
                >
                    <p class="sip-tuntas-muted">
                        {{ dateTime(article.published_at) }}
                    </p>
                    <h3 class="mt-2 text-lg font-semibold">
                        <Link
                            class="sip-tuntas-link"
                            :href="'/portal/news/' + article.id"
                            >{{ article.title }}</Link
                        >
                    </h3>
                    <p
                        class="mt-3 max-w-3xl leading-relaxed text-muted-foreground"
                    >
                        {{ article.excerpt || article.body?.slice(0, 240) }}
                    </p>
                </article>
            </section>
            <section id="dokumen" class="py-8">
                <div class="sip-tuntas-heading">
                    <h2 class="text-xl font-semibold">Dokumen publik</h2>
                    <Link class="sip-tuntas-link" href="/portal/documents"
                        >Semua dokumen</Link
                    >
                </div>
                <div class="sip-tuntas-section">
                    <p v-if="!documents.length" class="sip-tuntas-empty">
                        Belum ada dokumen publik yang diterbitkan.
                    </p>
                    <article
                        v-for="document in documents"
                        :key="document.id"
                        class="sip-tuntas-item first:mt-0 first:border-0 first:pt-0"
                    >
                        <h3>{{ document.title }}</h3>
                        <p class="sip-tuntas-muted">
                            {{ document.description }}
                        </p>
                        <Link
                            :href="'/portal/documents/' + document.id"
                            class="sip-tuntas-link inline-flex min-h-11 items-center"
                            >Lihat dokumen</Link
                        >
                    </article>
                </div>
            </section>
        </main>
        <footer
            class="border-t border-border px-5 py-6 text-center text-sm text-muted-foreground"
        >
            SIP-TUNTAS · Portal informasi dan ruang kerja pegawai
        </footer>
    </div>
</template>
