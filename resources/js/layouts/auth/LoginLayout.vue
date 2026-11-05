<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import WorkspaceValidation from '@/components/sip-tuntas/WorkspaceValidation.vue';
import { home } from '@/routes';
import '../../../css/auth-login.css';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <main class="login-screen">
        <section class="login-identity" aria-label="Tentang SIP-TUNTAS">
            <div class="login-identity-inner">
                <Link
                    :href="home()"
                    class="login-brand"
                    aria-label="SIP-TUNTAS, kembali ke portal informasi"
                >
                    <img
                        class="login-brand-logo"
                        src="/BNPB.png"
                        alt=""
                        width="44"
                        height="44"
                    />
                    <span>
                        <strong>SIP-TUNTAS</strong>
                        <small>Pengawasan dan tindak lanjut</small>
                    </span>
                </Link>

                <div class="login-identity-content">
                    <p class="login-identity-kicker">
                        Sistem informasi pengawasan
                    </p>
                    <h2>Pengawasan bergerak dalam satu alur.</h2>
                    <p class="login-identity-description">
                        Ruang kerja untuk mengelola laporan, temuan, bukti, dan
                        tindak lanjut sesuai cakupan akses Anda.
                    </p>

                    <div class="login-process">
                        <div class="login-process-heading">
                            <span>Alur kerja</span>
                            <span>01 <i aria-hidden="true"></i> 03</span>
                        </div>
                        <ol aria-label="Alur kerja SIP-TUNTAS">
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
                    Badan Nasional Penanggulangan Bencana
                </p>
            </div>
        </section>

        <section class="login-access" aria-label="Form masuk">
            <div class="login-access-inner">
                <Link
                    :href="home()"
                    class="login-brand login-mobile-brand"
                    aria-label="SIP-TUNTAS, kembali ke portal informasi"
                >
                    <img
                        class="login-brand-logo"
                        src="/BNPB.png"
                        alt=""
                        width="44"
                        height="44"
                    />
                    <span>
                        <strong>SIP-TUNTAS</strong>
                        <small>Pengawasan dan tindak lanjut</small>
                    </span>
                </Link>

                <div class="login-card">
                    <header class="login-card-heading">
                        <p class="login-card-kicker">Akses pegawai</p>
                        <h1>{{ title }}</h1>
                        <p>{{ description }}</p>
                    </header>
                    <WorkspaceValidation><slot /></WorkspaceValidation>
                </div>

                <Link :href="home()" class="login-return">
                    <ArrowLeft :size="16" aria-hidden="true" />
                    <span>Kembali ke portal informasi</span>
                </Link>
            </div>
        </section>
    </main>
</template>
