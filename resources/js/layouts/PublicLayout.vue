<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { index as portalIndex } from '@/routes/portal';
import '../../css/premium-workspace.css';
const page = usePage();
</script>
<template>
    <div class="premium-surface workspace-portal">
        <header class="workspace-portal-header">
            <div class="workspace-portal-container">
                <Link href="/" class="workspace-brand"
                    ><span class="workspace-brand-mark" aria-hidden="true"
                        >S</span
                    ><span
                        >SIP-TUNTAS<small
                            >Portal informasi pengawasan</small
                        ></span
                    ></Link
                >
                <nav aria-label="Navigasi portal">
                    <Link :href="portalIndex('news')">Berita</Link
                    ><Link :href="portalIndex('documents')">Dokumen</Link
                    ><Link
                        :href="page.props.auth?.user ? '/dasbor' : '/login'"
                        class="sip-tuntas-button"
                        >{{
                            page.props.auth?.user
                                ? 'Ruang kerja'
                                : 'Masuk pegawai'
                        }}</Link
                    >
                </nav>
            </div>
        </header>
        <main class="workspace-portal-container"><slot /></main>
        <footer class="workspace-portal-footer">
            <div class="workspace-portal-container">
                SIP-TUNTAS · Portal informasi dan ruang kerja pegawai
            </div>
        </footer>
    </div>
</template>
