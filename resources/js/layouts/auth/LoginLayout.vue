<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
const page = usePage();
import WorkspaceValidation from '@/components/shared/WorkspaceValidation.vue';
import { Toaster } from '@/components/ui/sonner';
import '../../../css/auth-login.css';

const props = defineProps<{
    title?: string;
    description?: string;
}>();

const heading = computed(() => page.component === 'auth/Login'
    ? `${props.title || 'Masuk'} ke ${page.props.name}`
    : props.title);

/* Tambahan: lambang dan awan bergeser halus mengikuti kursor */
const stage = ref<HTMLElement>();
function tilt(event: PointerEvent) {
    const el = stage.value;
    if (!el) return;
    const box = el.getBoundingClientRect();
    el.style.setProperty('--tx', ((event.clientX - box.left) / box.width - 0.5).toFixed(3));
    el.style.setProperty('--ty', ((event.clientY - box.top) / box.height - 0.5).toFixed(3));
}
function resetTilt() {
    stage.value?.style.setProperty('--tx', '0');
    stage.value?.style.setProperty('--ty', '0');
}
</script>

<template>
    <main class="auth">
        <div class="auth-card">
            <!-- Panel visual -->
            <section ref="stage" class="auth-visual" :aria-label="'Tentang ' + page.props.name" @pointermove="tilt" @pointerleave="resetTilt">
                <span class="cloud cloud-a" aria-hidden="true" />
                <span class="cloud cloud-b" aria-hidden="true" />
                <span class="cloud cloud-c" aria-hidden="true" />
                <span class="cloud cloud-d" aria-hidden="true" />

                <div class="auth-emblem" aria-hidden="true">
                    <svg viewBox="0 0 290 300">
                        <defs>
                            <linearGradient id="glass-edge" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#fff" stop-opacity="0.95" />
                                <stop offset="0.45" stop-color="#fff" stop-opacity="0.15" />
                                <stop offset="1" stop-color="#fff" stop-opacity="0.7" />
                            </linearGradient>
                            <linearGradient id="glass-fill" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#fff" stop-opacity="0.34" />
                                <stop offset="1" stop-color="#fff" stop-opacity="0.04" />
                            </linearGradient>
                        </defs>
                        <path fill="url(#glass-fill)" stroke="url(#glass-edge)" stroke-width="5" stroke-linejoin="round" d="M145 18 246 56V150C246 216 203 262 145 284 87 262 44 216 44 150V56Z" />
                        <path fill="none" stroke="url(#glass-edge)" stroke-width="3" stroke-linejoin="round" opacity="0.6" d="M145 46 222 74V150C222 202 190 240 145 258 100 240 68 202 68 150V74Z" />
                        <path class="check" fill="none" stroke="#fff" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" d="m104 152 30 30 58-64" />
                        <circle class="spark s1" cx="78" cy="70" r="5" />
                        <circle class="spark s2" cx="232" cy="104" r="3.5" />
                        <circle class="spark s3" cx="212" cy="238" r="4" />
                    </svg>
                </div>

                <div class="auth-visual-copy">
                    <h2>Pengawasan bergerak <span class="auth-emphasis">dalam satu alur.</span></h2>
                    <p class="auth-lead">
                        Ruang kerja untuk mengelola laporan, temuan, bukti, dan
                        tindak lanjut sesuai cakupan akses Anda.
                    </p>

                    <div class="auth-process">
                        <div class="auth-process-heading">
                            <span>Alur kerja</span>
                            <span>01 <i aria-hidden="true"></i> 03</span>
                        </div>
                        <ol :aria-label="'Alur kerja ' + page.props.name">
                            <li>
                                <span class="auth-step">01</span>
                                <span class="auth-step-copy"><strong>Laporan &amp; temuan</strong><small>Catat informasi pengawasan</small></span>
                            </li>
                            <li>
                                <span class="auth-step">02</span>
                                <span class="auth-step-copy"><strong>Bukti pemeriksaan</strong><small>Kelola dokumen pendukung</small></span>
                            </li>
                            <li>
                                <span class="auth-step">03</span>
                                <span class="auth-step-copy"><strong>Tindak lanjut</strong><small>Pantau penyelesaian temuan</small></span>
                            </li>
                        </ol>
                    </div>
                </div>

                <p class="auth-footnote">&copy; {{ new Date().getFullYear() }} Badan Nasional Penanggulangan Bencana</p>
            </section>

            <!-- Panel formulir -->
            <section class="auth-form" aria-labelledby="auth-title">
                <Link href="/login" class="auth-brand" :aria-label="page.props.name + ', ke halaman masuk'">
                    <img class="auth-brand-logo" src="/BNPB.png" alt="" width="44" height="44" />
                    <span>
                        <strong>{{ page.props.name }}</strong>
                        <small>{{ page.props.siteDescription }}</small>
                    </span>
                </Link>

                <div class="auth-form-body">
                    <header class="auth-heading">
                        <h1 id="auth-title">{{ heading }}</h1>
                        <p v-if="description">{{ description }}</p>
                    </header>
                    <div class="auth-slot"><WorkspaceValidation><slot /></WorkspaceValidation></div>
                </div>
            </section>
        </div>
        <Toaster />
    </main>
</template>

<style scoped>
.auth {
    --ease: cubic-bezier(0.16, 1, 0.3, 1);
    display: grid;
    place-items: center;
    min-height: 100svh;
    padding: clamp(1rem, 4vw, 3.5rem);
    background:
        radial-gradient(60rem 28rem at 50% -10%, var(--primary), transparent 70%),
        linear-gradient(180deg, var(--primary) 0%, color-mix(in srgb, var(--primary) 55%, var(--background)) 38%, color-mix(in srgb, var(--primary) 14%, var(--background)) 72%, var(--background) 100%);
    color: var(--foreground);
}
.auth-card {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr);
    width: min(100%, 72rem);
    min-height: min(44rem, calc(100svh - 2rem));
    padding: 0.75rem;
    border-radius: 2.25rem;
    background: var(--card);
    box-shadow: 0 40px 90px -30px color-mix(in srgb, var(--foreground) 55%, transparent), 0 0 0 1px color-mix(in srgb, var(--card) 60%, transparent);
    animation: auth-in 0.8s var(--ease) both;
}

/* ---------- Panel visual ---------- */
.auth-visual {
    --tx: 0;
    --ty: 0;
    position: relative;
    isolation: isolate;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    gap: 1.25rem;
    overflow: hidden;
    padding: clamp(1.5rem, 3vw, 2.5rem);
    border-radius: 1.6rem;
    color: #fff;
    background:
        radial-gradient(40rem 24rem at 80% 0%, color-mix(in srgb, var(--primary) 40%, #001a4d), transparent 70%),
        linear-gradient(180deg, color-mix(in srgb, var(--primary) 78%, #fff) 0%, var(--primary) 40%, color-mix(in srgb, var(--primary) 52%, #001233) 100%);
}
.cloud { position: absolute; z-index: -1; border-radius: 50%; background: radial-gradient(closest-side, rgb(255 255 255 / 0.85), rgb(255 255 255 / 0) 72%); filter: blur(6px); transform: translate3d(calc(var(--tx) * var(--m, 10) * 1px), calc(var(--ty) * var(--m, 10) * 1px), 0); transition: transform 0.6s var(--ease); animation: cloud-drift var(--t, 24s) ease-in-out infinite alternate; }
.cloud-a { --m: 22; --t: 22s; top: 22%; left: -6%; width: 11rem; height: 7rem; }
.cloud-b { --m: -16; --t: 28s; top: 40%; right: -8%; width: 12rem; height: 6rem; opacity: 0.8; }
.cloud-c { --m: 12; --t: 30s; top: 4%; right: 14%; width: 8rem; height: 4rem; opacity: 0.5; }
.cloud-d { --m: -26; --t: 26s; bottom: 12%; left: 6%; width: 16rem; height: 6rem; opacity: 0.45; }

.auth-emblem { position: absolute; top: 6%; left: 50%; width: clamp(8.5rem, 18vw, 12.5rem); transform: translate3d(-50%, 0, 0); perspective: 900px; }
.auth-emblem svg { display: block; width: 100%; overflow: visible; filter: drop-shadow(0 24px 40px rgb(0 20 80 / 0.45)); transform: translate3d(calc(var(--tx) * 16px), calc(var(--ty) * 16px), 0) rotateX(calc(var(--ty) * -10deg)) rotateY(calc(var(--tx) * 12deg)); transition: transform 0.5s var(--ease); animation: emblem-float 7s ease-in-out infinite; }
.check { stroke-dasharray: 150; stroke-dashoffset: 150; animation: draw 1s var(--ease) 0.6s forwards; }
.spark { fill: #fff; animation: twinkle 3.2s ease-in-out infinite; }
.s2 { animation-delay: 1s; } .s3 { animation-delay: 2s; }

.auth-visual-copy { position: relative; display: grid; gap: 0.875rem; margin-top: clamp(10rem, 24vw, 14rem); }
.auth-visual-copy h2 { margin: 0; font-size: clamp(1.75rem, 3vw, 2.5rem); font-weight: 600; letter-spacing: -0.035em; line-height: 1.1; text-wrap: balance; }
.auth-emphasis { display: inline-block; background: linear-gradient(100deg, #fff, color-mix(in srgb, var(--brand-accent) 55%, #fff)); -webkit-background-clip: text; background-clip: text; color: transparent; }
.auth-lead { max-width: 30rem; margin: 0; color: rgb(255 255 255 / 0.82); font-size: 0.9375rem; line-height: 1.6; }

/* alur kerja: garis vertikal yang menyambung antar langkah */
.auth-process { margin-top: 0.5rem; padding: 1rem 1.125rem; border: 1px solid rgb(255 255 255 / 0.2); border-radius: 1.25rem; background: rgb(255 255 255 / 0.1); backdrop-filter: blur(10px); }
.auth-process-heading { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; color: rgb(255 255 255 / 0.75); font-size: 0.6875rem; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; }
.auth-process-heading i { display: inline-block; width: 1.5rem; height: 1px; margin-inline: 0.375rem; vertical-align: middle; background: currentColor; opacity: 0.6; }
.auth-process ol { display: grid; gap: 0.25rem; margin: 0; padding: 0; list-style: none; }
.auth-process li { position: relative; display: flex; align-items: center; gap: 0.875rem; padding: 0.5rem 0.625rem; border-radius: 0.875rem; transition: background-color 0.25s ease, transform 0.3s var(--ease); }
.auth-process li:not(:last-child)::after { content: ''; position: absolute; left: 1.4rem; top: 2.5rem; width: 2px; height: calc(100% - 1.5rem); background: repeating-linear-gradient(180deg, rgb(255 255 255 / 0.5) 0 3px, transparent 3px 7px); }
.auth-process li:hover { background: rgb(255 255 255 / 0.12); transform: translateX(4px); }
.auth-step { display: grid; flex: none; place-items: center; width: 1.75rem; height: 1.75rem; border-radius: 50%; background: #fff; color: color-mix(in srgb, var(--primary) 70%, #001233); font-size: 0.6875rem; font-weight: 800; font-variant-numeric: tabular-nums; }
.auth-step-copy { display: grid; gap: 0.0625rem; }
.auth-step-copy strong { font-size: 0.875rem; font-weight: 650; }
.auth-step-copy small { color: rgb(255 255 255 / 0.72); font-size: 0.75rem; }
.auth-footnote { margin: 0; color: rgb(255 255 255 / 0.62); font-size: 0.6875rem; line-height: 1.5; }

/* ---------- Panel formulir ---------- */
.auth-form { display: flex; flex-direction: column; align-items: center; min-width: 0; padding: clamp(1.5rem, 3vw, 2.5rem) clamp(1.25rem, 4vw, 3rem); }
.auth-brand { display: inline-flex; align-items: center; gap: 0.75rem; max-width: 100%; text-decoration: none; color: var(--foreground); animation: rise 0.7s var(--ease) 0.15s both; }
.auth-brand-logo { flex: none; width: 2.75rem; height: 2.75rem; object-fit: contain; transition: transform 0.4s var(--ease); }
.auth-brand:hover .auth-brand-logo { transform: rotate(-6deg) scale(1.06); }
.auth-brand strong { display: block; font-size: 1.125rem; font-weight: 700; letter-spacing: -0.01em; line-height: 1.2; }
.auth-brand small { display: block; color: var(--muted-foreground); font-size: 0.75rem; line-height: 1.35; }
.auth-form-body { display: flex; flex: 1; flex-direction: column; justify-content: center; width: 100%; max-width: 26rem; padding-block: 2rem; }
.auth-heading { margin-bottom: 1.75rem; text-align: center; animation: rise 0.7s var(--ease) 0.25s both; }
.auth-heading h1 { margin: 0; font-size: clamp(1.625rem, 3vw, 2.25rem); font-weight: 600; letter-spacing: -0.035em; line-height: 1.15; text-wrap: balance; }
.auth-heading p { margin: 0.75rem 0 0; color: var(--muted-foreground); font-size: 0.9375rem; line-height: 1.6; }
.auth-slot { animation: rise 0.7s var(--ease) 0.35s both; }
.auth-slot :deep([data-slot='input']) { height: 3rem; border-radius: 0.875rem; font-size: 0.9375rem; transition: border-color 0.16s ease, box-shadow 0.16s ease; }
.auth-slot :deep([data-slot='button']) { height: 3rem; border-radius: 0.875rem; font-weight: 600; transition: transform 0.2s var(--ease), box-shadow 0.2s ease; }
.auth-slot :deep([data-slot='button']:active) { transform: scale(0.985); }

@keyframes auth-in { from { opacity: 0; transform: translateY(24px) scale(0.985); } to { opacity: 1; transform: none; } }
@keyframes rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
@keyframes emblem-float { 0%, 100% { translate: 0 -6px; } 50% { translate: 0 8px; } }
@keyframes cloud-drift { to { translate: 2.5rem 0; } }
@keyframes twinkle { 0%, 100% { opacity: 0.25; } 50% { opacity: 1; } }
@keyframes draw { to { stroke-dashoffset: 0; } }

/* ---------- Responsif ---------- */
@media (max-width: 64rem) {
    .auth-card { grid-template-columns: minmax(0, 1fr); width: min(100%, 32rem); min-height: 0; border-radius: 1.75rem; }
    .auth-visual { display: none; }
    .auth-form { padding-block: 2rem; }
}
@media (max-width: 30rem) {
    .auth { padding: 0.75rem; align-items: start; }
    .auth-card { padding: 0.5rem; border-radius: 1.5rem; }
}
@media (prefers-reduced-motion: reduce) {
    .auth-card, .auth-brand, .auth-heading, .auth-slot, .cloud, .auth-emblem svg, .spark { animation: none; }
    .check { animation: none; stroke-dashoffset: 0; }
    .cloud, .auth-emblem svg { transition: none; }
}
</style>