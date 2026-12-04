<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
const page = usePage();
import { ArrowLeft, FileCheck2, FolderCheck, ShieldCheck } from '@lucide/vue';
import { ref } from 'vue';
import '../../../css/premium-workspace.css';
import WorkspaceValidation from '@/components/shared/WorkspaceValidation.vue';

defineProps<{
    title?: string;
    description?: string;
}>();

/* Tambahan: lambang dan awan bergeser halus mengikuti kursor */
const stage = ref<HTMLElement>();
function tilt(event: PointerEvent) {
    const el = stage.value;
    if (!el) return;
    const box = el.getBoundingClientRect();
    el.style.setProperty(
        '--tx',
        ((event.clientX - box.left) / box.width - 0.5).toFixed(3),
    );
    el.style.setProperty(
        '--ty',
        ((event.clientY - box.top) / box.height - 0.5).toFixed(3),
    );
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
            <aside
                ref="stage"
                class="auth-visual"
                aria-label="Tentang ruang kerja"
                @pointermove="tilt"
                @pointerleave="resetTilt"
            >
                <span class="cloud cloud-a" aria-hidden="true" />
                <span class="cloud cloud-b" aria-hidden="true" />
                <span class="cloud cloud-c" aria-hidden="true" />
                <span class="cloud cloud-d" aria-hidden="true" />

                <div class="auth-emblem" aria-hidden="true">
                    <svg viewBox="0 0 290 300">
                        <defs>
                            <linearGradient
                                id="ws-edge"
                                x1="0"
                                y1="0"
                                x2="1"
                                y2="1"
                            >
                                <stop
                                    offset="0"
                                    stop-color="var(--auth-visual-foreground)"
                                    stop-opacity="0.95"
                                />
                                <stop
                                    offset="0.45"
                                    stop-color="var(--auth-visual-foreground)"
                                    stop-opacity="0.15"
                                />
                                <stop
                                    offset="1"
                                    stop-color="var(--auth-visual-foreground)"
                                    stop-opacity="0.7"
                                />
                            </linearGradient>
                            <linearGradient
                                id="ws-fill"
                                x1="0"
                                y1="0"
                                x2="0"
                                y2="1"
                            >
                                <stop
                                    offset="0"
                                    stop-color="var(--auth-visual-foreground)"
                                    stop-opacity="0.34"
                                />
                                <stop
                                    offset="1"
                                    stop-color="var(--auth-visual-foreground)"
                                    stop-opacity="0.04"
                                />
                            </linearGradient>
                        </defs>
                        <path
                            fill="url(#ws-fill)"
                            stroke="url(#ws-edge)"
                            stroke-width="5"
                            stroke-linejoin="round"
                            d="M145 18 246 56V150C246 216 203 262 145 284 87 262 44 216 44 150V56Z"
                        />
                        <path
                            fill="none"
                            stroke="url(#ws-edge)"
                            stroke-width="3"
                            stroke-linejoin="round"
                            opacity="0.6"
                            d="M145 46 222 74V150C222 202 190 240 145 258 100 240 68 202 68 150V74Z"
                        />
                        <path
                            class="check"
                            fill="none"
                            stroke="var(--auth-visual-foreground)"
                            stroke-width="12"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="m104 152 30 30 58-64"
                        />
                        <circle class="spark s1" cx="78" cy="70" r="5" />
                        <circle class="spark s2" cx="232" cy="104" r="3.5" />
                        <circle class="spark s3" cx="212" cy="238" r="4" />
                    </svg>
                </div>

                <div class="auth-visual-copy">
                    <h2>
                        Pengawasan yang
                        <span class="auth-emphasis">terhubung.</span>
                    </h2>
                    <p class="auth-lead">
                        Kelola laporan, bukti, dan tindak lanjut dalam satu
                        ruang kerja sesuai kewenangan Anda.
                    </p>
                    <ul class="auth-points">
                        <li>
                            <span class="auth-point-icon"
                                ><FileCheck2 aria-hidden="true"
                            /></span>
                            Laporan dan temuan yang tercatat
                        </li>
                        <li>
                            <span class="auth-point-icon"
                                ><FolderCheck aria-hidden="true"
                            /></span>
                            Bukti dan riwayat tindak lanjut
                        </li>
                        <li>
                            <span class="auth-point-icon"
                                ><ShieldCheck aria-hidden="true"
                            /></span>
                            Akses sesuai role dan cakupan
                        </li>
                    </ul>
                </div>

                <p class="auth-footnote">
                    Ruang kerja pegawai {{ page.props.name }}
                </p>
            </aside>

            <!-- Panel formulir -->
            <section class="auth-form">
                <Link href="/login" class="auth-brand">
                    <span class="auth-brand-mark" aria-hidden="true">S</span>
                    <span class="auth-brand-text"
                        >{{ page.props.name
                        }}<small>{{ page.props.siteDescription }}</small></span
                    >
                </Link>

                <div class="auth-form-body">
                    <header class="auth-heading">
                        <h1>{{ title }}</h1>
                        <p>{{ description }}</p>
                    </header>
                    <div class="auth-slot">
                        <WorkspaceValidation><slot /></WorkspaceValidation>
                    </div>
                    <Link href="/login" class="auth-return">
                        <ArrowLeft :size="15" aria-hidden="true" />Halaman masuk
                        {{ page.props.name }}
                    </Link>
                </div>
            </section>
        </div>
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
        radial-gradient(
            60rem 28rem at 50% -10%,
            var(--primary),
            transparent 70%
        ),
        linear-gradient(
            180deg,
            var(--primary) 0%,
            color-mix(in srgb, var(--primary) 55%, var(--background)) 38%,
            color-mix(in srgb, var(--primary) 14%, var(--background)) 72%,
            var(--background) 100%
        );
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
    box-shadow:
        0 40px 90px -30px color-mix(in srgb, var(--foreground) 55%, transparent),
        0 0 0 1px color-mix(in srgb, var(--card) 60%, transparent);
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
    color: var(--auth-visual-foreground);
    background:
        radial-gradient(
            40rem 24rem at 80% 0%,
            color-mix(in srgb, var(--primary) 40%, var(--auth-visual-sky)),
            transparent 70%
        ),
        linear-gradient(
            180deg,
            color-mix(
                    in srgb,
                    var(--primary) 78%,
                    var(--auth-visual-foreground)
                )
                0%,
            var(--primary) 40%,
            color-mix(in srgb, var(--primary) 52%, var(--auth-visual-depth))
                100%
        );
}
.cloud {
    position: absolute;
    z-index: -1;
    border-radius: 50%;
    background: radial-gradient(
        closest-side,
        color-mix(in srgb, var(--auth-visual-foreground) 85%, transparent),
        transparent 72%
    );
    filter: blur(6px);
    transform: translate3d(
        calc(var(--tx) * var(--m, 10) * 1px),
        calc(var(--ty) * var(--m, 10) * 1px),
        0
    );
    transition: transform 0.6s var(--ease);
    animation: cloud-drift var(--t, 24s) ease-in-out infinite alternate;
}
.cloud-a {
    --m: 22;
    --t: 22s;
    top: 22%;
    left: -6%;
    width: 11rem;
    height: 7rem;
}
.cloud-b {
    --m: -16;
    --t: 28s;
    top: 40%;
    right: -8%;
    width: 12rem;
    height: 6rem;
    opacity: 0.8;
}
.cloud-c {
    --m: 12;
    --t: 30s;
    top: 4%;
    right: 14%;
    width: 8rem;
    height: 4rem;
    opacity: 0.5;
}
.cloud-d {
    --m: -26;
    --t: 26s;
    bottom: 12%;
    left: 6%;
    width: 16rem;
    height: 6rem;
    opacity: 0.45;
}

.auth-emblem {
    position: absolute;
    top: 7%;
    left: 50%;
    width: clamp(8.5rem, 18vw, 12.5rem);
    transform: translate3d(-50%, 0, 0);
    perspective: 900px;
}
.auth-emblem svg {
    display: block;
    width: 100%;
    overflow: visible;
    filter: drop-shadow(0 24px 40px var(--auth-emblem-shadow));
    transform: translate3d(calc(var(--tx) * 16px), calc(var(--ty) * 16px), 0)
        rotateX(calc(var(--ty) * -10deg)) rotateY(calc(var(--tx) * 12deg));
    transition: transform 0.5s var(--ease);
    animation: emblem-float 7s ease-in-out infinite;
}
.check {
    stroke-dasharray: 150;
    stroke-dashoffset: 150;
    animation: draw 1s var(--ease) 0.6s forwards;
}
.spark {
    fill: var(--auth-visual-foreground);
    animation: twinkle 3.2s ease-in-out infinite;
}
.s2 {
    animation-delay: 1s;
}
.s3 {
    animation-delay: 2s;
}

.auth-visual-copy {
    position: relative;
    display: grid;
    gap: 0.875rem;
    margin-top: clamp(10rem, 24vw, 14rem);
}
.auth-visual-copy h2 {
    margin: 0;
    font-size: clamp(1.75rem, 3vw, 2.5rem);
    font-weight: 600;
    letter-spacing: -0.035em;
    line-height: 1.1;
    text-wrap: balance;
}
.auth-emphasis {
    display: inline-block;
    background: linear-gradient(
        100deg,
        var(--auth-visual-foreground),
        color-mix(
            in srgb,
            var(--brand-accent) 55%,
            var(--auth-visual-foreground)
        )
    );
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}
.auth-lead {
    max-width: 30rem;
    margin: 0;
    color: color-mix(in srgb, var(--auth-visual-foreground) 82%, transparent);
    font-size: 0.9375rem;
    line-height: 1.6;
}
.auth-points {
    display: grid;
    gap: 0.25rem;
    margin: 0.5rem 0 0;
    padding: 0.625rem;
    list-style: none;
    border: 1px solid
        color-mix(in srgb, var(--auth-visual-foreground) 20%, transparent);
    border-radius: 1.25rem;
    background: color-mix(
        in srgb,
        var(--auth-visual-foreground) 10%,
        transparent
    );
    backdrop-filter: blur(10px);
}
.auth-points li {
    display: flex;
    align-items: center;
    gap: 0.875rem;
    padding: 0.5rem 0.625rem;
    border-radius: 0.875rem;
    font-size: 0.875rem;
    font-weight: 500;
    transition:
        background-color 0.25s ease,
        transform 0.3s var(--ease);
}
.auth-points li:hover {
    background: color-mix(
        in srgb,
        var(--auth-visual-foreground) 12%,
        transparent
    );
    transform: translateX(4px);
}
.auth-point-icon {
    display: grid;
    flex: none;
    place-items: center;
    width: 2rem;
    height: 2rem;
    border-radius: 0.625rem;
    background: var(--auth-visual-foreground);
    color: color-mix(in srgb, var(--primary) 70%, var(--auth-visual-depth));
    transition: transform 0.35s var(--ease);
}
.auth-points li:hover .auth-point-icon {
    transform: rotate(-8deg) scale(1.08);
}
.auth-point-icon :deep(svg) {
    width: 1.0625rem;
    height: 1.0625rem;
}
.auth-footnote {
    margin: 0;
    color: color-mix(in srgb, var(--auth-visual-foreground) 62%, transparent);
    font-size: 0.6875rem;
    line-height: 1.5;
}

/* ---------- Panel formulir ---------- */
.auth-form {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 0;
    padding: clamp(1.5rem, 3vw, 2.5rem) clamp(1.25rem, 4vw, 3rem);
}
.auth-brand {
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    max-width: 100%;
    text-decoration: none;
    color: var(--foreground);
    animation: rise 0.7s var(--ease) 0.15s both;
}
.auth-brand-mark {
    display: grid;
    flex: none;
    place-items: center;
    width: 2.75rem;
    height: 2.75rem;
    border-radius: 0.875rem;
    background: linear-gradient(
        135deg,
        var(--primary),
        color-mix(in srgb, var(--primary) 60%, var(--foreground))
    );
    color: var(--primary-foreground);
    font-size: 1.25rem;
    font-weight: 700;
    box-shadow: 0 10px 20px -10px var(--primary);
    transition: transform 0.4s var(--ease);
}
.auth-brand:hover .auth-brand-mark {
    transform: rotate(-8deg) scale(1.06);
}
.auth-brand-text {
    font-size: 1.125rem;
    font-weight: 700;
    letter-spacing: -0.01em;
    line-height: 1.2;
}
.auth-brand-text small {
    display: block;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 400;
    letter-spacing: 0;
    line-height: 1.35;
}
.auth-form-body {
    display: flex;
    flex: 1;
    flex-direction: column;
    justify-content: center;
    width: 100%;
    max-width: 26rem;
    padding-block: 2rem;
}
.auth-heading {
    margin-bottom: 1.75rem;
    text-align: center;
    animation: rise 0.7s var(--ease) 0.25s both;
}
.auth-heading h1 {
    margin: 0;
    font-size: clamp(1.625rem, 3vw, 2.25rem);
    font-weight: 600;
    letter-spacing: -0.035em;
    line-height: 1.15;
    text-wrap: balance;
}
.auth-heading p {
    margin: 0.75rem 0 0;
    color: var(--muted-foreground);
    font-size: 0.9375rem;
    line-height: 1.6;
}
.auth-slot {
    animation: rise 0.7s var(--ease) 0.35s both;
}
.auth-slot :deep([data-slot='input']) {
    height: 3rem;
    border-radius: 0.875rem;
    font-size: 0.9375rem;
    transition:
        border-color 0.16s ease,
        box-shadow 0.16s ease;
}
.auth-slot :deep([data-slot='button']) {
    height: 3rem;
    border-radius: 0.875rem;
    font-weight: 600;
    transition:
        transform 0.2s var(--ease),
        box-shadow 0.2s ease;
}
.auth-slot :deep([data-slot='button']:active) {
    transform: scale(0.985);
}

.auth-return {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    align-self: center;
    min-height: 2.5rem;
    margin-top: 1.5rem;
    padding: 0 1rem;
    border-radius: 999px;
    color: var(--muted-foreground);
    font-size: 0.875rem;
    font-weight: 600;
    text-decoration: none;
    transition:
        color 0.2s ease,
        background-color 0.2s ease;
    animation: rise 0.7s var(--ease) 0.45s both;
}
.auth-return:hover {
    background: var(--accent);
    color: var(--foreground);
}
.auth-return :deep(svg) {
    transition: transform 0.3s var(--ease);
}
.auth-return:hover :deep(svg) {
    transform: translateX(-4px);
}
.auth-return:focus-visible {
    outline: 3px solid var(--ring);
    outline-offset: 3px;
}

@keyframes auth-in {
    from {
        opacity: 0;
        transform: translateY(24px) scale(0.985);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes emblem-float {
    0%,
    100% {
        translate: 0 -6px;
    }
    50% {
        translate: 0 8px;
    }
}
@keyframes cloud-drift {
    to {
        translate: 2.5rem 0;
    }
}
@keyframes twinkle {
    0%,
    100% {
        opacity: 0.25;
    }
    50% {
        opacity: 1;
    }
}
@keyframes draw {
    to {
        stroke-dashoffset: 0;
    }
}

/* ---------- Responsif ---------- */
@media (max-width: 64rem) {
    .auth-card {
        grid-template-columns: minmax(0, 1fr);
        width: min(100%, 32rem);
        min-height: 0;
        border-radius: 1.75rem;
    }
    .auth-visual {
        display: none;
    }
    .auth-form {
        padding-block: 2rem;
    }
}
@media (max-width: 30rem) {
    .auth {
        padding: 0.75rem;
        align-items: start;
    }
    .auth-card {
        padding: 0.5rem;
        border-radius: 1.5rem;
    }
}
@media (prefers-reduced-motion: reduce) {
    .auth-card,
    .auth-brand,
    .auth-heading,
    .auth-slot,
    .auth-return,
    .cloud,
    .auth-emblem svg,
    .spark {
        animation: none;
    }
    .check {
        animation: none;
        stroke-dashoffset: 0;
    }
    .cloud,
    .auth-emblem svg {
        transition: none;
    }
}
</style>
