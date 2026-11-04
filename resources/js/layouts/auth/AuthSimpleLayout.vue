<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, FileCheck2, FolderCheck, ShieldCheck } from '@lucide/vue';
import '../../../css/premium-workspace.css';
import WorkspaceValidation from '@/components/sip-tuntas/WorkspaceValidation.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <main class="premium-surface workspace-auth">
        <aside class="workspace-auth-story" aria-label="Tentang ruang kerja">
            <Link :href="home()" class="workspace-brand"
                ><span class="workspace-brand-mark" aria-hidden="true">S</span
                ><span
                    >SIP-TUNTAS<small>Pengawasan dan tindak lanjut</small></span
                ></Link
            >
            <div>
                <h2>Pengawasan yang terhubung.</h2>
                <p>
                    Kelola laporan, bukti, dan tindak lanjut dalam satu ruang
                    kerja sesuai kewenangan Anda.
                </p>
                <ul>
                    <li>
                        <FileCheck2 aria-hidden="true" /> Laporan dan temuan
                        yang tercatat
                    </li>
                    <li>
                        <FolderCheck aria-hidden="true" /> Bukti dan riwayat
                        tindak lanjut
                    </li>
                    <li>
                        <ShieldCheck aria-hidden="true" /> Akses sesuai role dan
                        cakupan
                    </li>
                </ul>
            </div>
            <p class="text-xs">Ruang kerja pegawai SIP-TUNTAS</p>
        </aside>
        <section class="workspace-auth-panel">
            <div class="workspace-auth-form">
                <Link
                    :href="home()"
                    class="workspace-brand workspace-auth-mobile-brand"
                    ><span class="workspace-brand-mark" aria-hidden="true"
                        >S</span
                    ><span
                        >SIP-TUNTAS<small
                            >Pengawasan dan tindak lanjut</small
                        ></span
                    ></Link
                >
                <header>
                    <h1>{{ title }}</h1>
                    <p>{{ description }}</p>
                </header>
                <WorkspaceValidation><slot /></WorkspaceValidation>
                <Link :href="home()" class="workspace-auth-return"
                    ><ArrowLeft :size="15" aria-hidden="true" />Kembali ke
                    portal informasi</Link
                >
            </div>
        </section>
    </main>
</template>
