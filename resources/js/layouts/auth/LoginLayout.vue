<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
const page = usePage();
import WorkspaceValidation from '@/components/sip-tuntas/WorkspaceValidation.vue';
import { Toaster } from '@/components/ui/sonner';
import '../../../css/auth-login.css';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <main class="login-screen">
        <section class="login-identity" :aria-label="'Tentang ' + page.props.name">
            <div class="login-identity-inner">
                <Link
                    href="/login"
                    class="login-brand"
                    :aria-label="page.props.name + ', ke halaman masuk'"
                >
                    <img
                        class="login-brand-logo"
                        src="/BNPB.png"
                        alt=""
                        width="44"
                        height="44"
                    />
                    <span>
                        <strong>{{ page.props.name }}</strong>
                        <small>{{ page.props.siteDescription }}</small>
                    </span>
                </Link>

                <div class="login-identity-content">
                    <h2>Pengawasan bergerak <span class="login-identity-emphasis">dalam satu alur.</span></h2>
                    <p class="login-identity-description">
                        Ruang kerja untuk mengelola laporan, temuan, bukti, dan
                        tindak lanjut sesuai cakupan akses Anda.
                    </p>

                    <div class="login-process">
                        <div class="login-process-heading">
                            <span>Alur kerja</span>
                            <span>01 <i aria-hidden="true"></i> 03</span>
                        </div>
                        <ol :aria-label="'Alur kerja ' + page.props.name">
                            <li>
                                <span class="login-process-number">01</span>
                                <span class="login-process-copy">
                                    <strong>Laporan &amp; temuan</strong>
                                    <small>Catat informasi pengawasan</small>
                                </span>
                            </li>
                            <li>
                                <span class="login-process-number">02</span>
                                <span class="login-process-copy">
                                    <strong>Bukti pemeriksaan</strong>
                                    <small>Kelola dokumen pendukung</small>
                                </span>
                            </li>
                            <li>
                                <span class="login-process-number">03</span>
                                <span class="login-process-copy">
                                    <strong>Tindak lanjut</strong>
                                    <small>Pantau penyelesaian temuan</small>
                                </span>
                            </li>
                        </ol>
                    </div>
                </div>

                <p class="login-identity-footer">
                    &copy; {{ new Date().getFullYear() }} Badan Nasional Penanggulangan Bencana
                </p>
            </div>
        </section>

        <section class="login-access" aria-label="Form masuk">
            <div class="login-access-inner">
                <Link
                    href="/login"
                    class="login-brand login-mobile-brand"
                    :aria-label="page.props.name + ', ke halaman masuk'"
                >
                    <img
                        class="login-brand-logo"
                        src="/BNPB.png"
                        alt=""
                        width="44"
                        height="44"
                    />
                    <span>
                        <strong>{{ page.props.name }}</strong>
                        <small>{{ page.props.siteDescription }}</small>
                    </span>
                </Link>

                <div class="login-card">
                    <header class="login-card-heading">
                        <h1>{{ title }} ke {{ page.props.name }}</h1>
                        <p>{{ description }}</p>
                    </header>
                    <WorkspaceValidation><slot /></WorkspaceValidation>
                </div>
            </div>
        </section>
        <Toaster />
    </main>
</template>
