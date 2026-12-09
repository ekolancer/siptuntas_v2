<script setup lang="ts">
import { wibDateKey } from '@/lib/dateTime';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
const page = usePage();
import WorkspaceValidation from '@/components/shared/WorkspaceValidation.vue';
import { Toaster } from '@/components/ui/sonner';
import '../../../css/auth-login.css';

const props = defineProps<{
    title?: string;
    description?: string;
}>();

const heading = computed(() =>
    page.component === 'auth/Login'
        ? `${props.title || 'Masuk'} ke ${page.props.name}`
        : props.title,
);

const formBody = ref<HTMLElement>();
watch(
    [() => page.component, () => props.title],
    () => {
        const element = formBody.value;
        if (
            !element ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        )
            return;
        element.getAnimations().forEach((animation) => animation.cancel());
        element.animate(
            [
                { opacity: 0.65, transform: 'translateY(8px)' },
                { opacity: 1, transform: 'translateY(0)' },
            ],
            { duration: 220, easing: 'cubic-bezier(0.16, 1, 0.3, 1)' },
        );
    },
    { flush: 'post' },
);

const stage = ref<HTMLElement>();
function tilt(event: PointerEvent) {
    const el = stage.value;
    if (
        !el ||
        event.pointerType !== 'mouse' ||
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    )
        return;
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
            <section
                ref="stage"
                class="auth-visual"
                :aria-label="'Tentang ' + page.props.name"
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
                                id="glass-edge"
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
                                id="glass-fill"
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
                            fill="url(#glass-fill)"
                            stroke="url(#glass-edge)"
                            stroke-width="5"
                            stroke-linejoin="round"
                            d="M145 18 246 56V150C246 216 203 262 145 284 87 262 44 216 44 150V56Z"
                        />
                        <path
                            fill="none"
                            stroke="url(#glass-edge)"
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
                        Pengawasan bergerak
                        <span class="auth-emphasis">dalam satu alur.</span>
                    </h2>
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
                                <span class="auth-step-copy"
                                    ><strong>Laporan &amp; temuan</strong
                                    ><small
                                        >Catat informasi pengawasan</small
                                    ></span
                                >
                            </li>
                            <li>
                                <span class="auth-step">02</span>
                                <span class="auth-step-copy"
                                    ><strong>Bukti pemeriksaan</strong
                                    ><small
                                        >Kelola dokumen pendukung</small
                                    ></span
                                >
                            </li>
                            <li>
                                <span class="auth-step">03</span>
                                <span class="auth-step-copy"
                                    ><strong>Tindak lanjut</strong
                                    ><small
                                        >Pantau penyelesaian temuan</small
                                    ></span
                                >
                            </li>
                        </ol>
                    </div>
                </div>

                <p class="auth-footnote">
                    &copy; {{ wibDateKey().slice(0, 4) }} Badan Nasional
                    Penanggulangan Bencana
                </p>
            </section>

            <!-- Panel formulir -->
            <section class="auth-form" aria-labelledby="auth-title">
                <Link
                    href="/login"
                    class="auth-brand"
                    :aria-label="page.props.name + ', ke halaman masuk'"
                >
                    <img
                        class="auth-brand-logo"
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

                <div ref="formBody" class="auth-form-body">
                    <header class="auth-heading">
                        <h1 id="auth-title">{{ heading }}</h1>
                        <p v-if="description">{{ description }}</p>
                    </header>
                    <div class="auth-slot">
                        <WorkspaceValidation><slot /></WorkspaceValidation>
                    </div>
                </div>
            </section>
        </div>
    </main>
    <Toaster />
</template>

<style scoped>
.auth {
    --ease: cubic-bezier(0.16, 1, 0.3, 1);
    display: grid;
    place-items: center;
    min-height: 100svh;
    padding: clamp(0.75rem, 2.5vw, 2rem);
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
    grid-template-columns: repeat(2, minmax(0, 1fr));
    width: min(100%, 72rem);
    min-height: min(38rem, calc(100svh - 2rem));
    align-items: stretch;
    padding: 0.75rem;
    border-radius: 2.25rem;
    background: var(--card);
    box-shadow:
        0 40px 90px -30px color-mix(in srgb, var(--foreground) 55%, transparent),
        0 0 0 1px color-mix(in srgb, var(--card) 60%, transparent);
    animation: auth-in 320ms var(--ease);
}

/* ---------- Panel visual ---------- */
.auth-visual {
    --tx: 0;
    --ty: 0;
    position: relative;
    isolation: isolate;
    display: flex;
    flex-direction: column;
    justify-content: center;
    min-width: 0;
    gap: 1.25rem;
    overflow: hidden;
    padding: clamp(1.5rem, 2.5vw, 2rem);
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
    transition: transform 300ms var(--ease);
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
    position: relative;
    flex: none;
    align-self: center;
    width: clamp(7rem, 11vw, 9rem);
    perspective: 900px;
}
.auth-emblem svg {
    display: block;
    width: 100%;
    overflow: visible;
    filter: drop-shadow(0 24px 40px var(--auth-emblem-shadow));
    transform: translate3d(calc(var(--tx) * 16px), calc(var(--ty) * 16px), 0)
        rotateX(calc(var(--ty) * -10deg)) rotateY(calc(var(--tx) * 12deg));
    transition: transform 300ms var(--ease);
}
.check {
    stroke-dasharray: 150;
    stroke-dashoffset: 0;
    animation: draw 450ms var(--ease);
}
.spark {
    fill: var(--auth-visual-foreground);
}

.auth-visual-copy {
    position: relative;
    display: grid;
    gap: 0.875rem;
    width: 100%;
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
    color: inherit;
}
.auth-lead {
    max-width: 30rem;
    margin: 0;
    color: color-mix(in srgb, var(--auth-visual-foreground) 82%, transparent);
    font-size: 0.9375rem;
    line-height: 1.6;
}

/* alur kerja: garis vertikal yang menyambung antar langkah */
.auth-process {
    margin-top: 0.5rem;
    padding: 1rem 1.125rem;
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
.auth-process-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.75rem;
    color: color-mix(in srgb, var(--auth-visual-foreground) 75%, transparent);
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}
.auth-process-heading i {
    display: inline-block;
    width: 1.5rem;
    height: 1px;
    margin-inline: 0.375rem;
    vertical-align: middle;
    background: currentColor;
    opacity: 0.6;
}
.auth-process ol {
    display: grid;
    gap: 0.25rem;
    margin: 0;
    padding: 0;
    list-style: none;
}
.auth-process li {
    position: relative;
    display: flex;
    align-items: center;
    gap: 0.875rem;
    padding: 0.5rem 0.625rem;
    border-radius: 0.875rem;
    transition:
        background-color 0.25s ease,
        transform 0.3s var(--ease);
}
.auth-process li:not(:last-child)::after {
    content: '';
    position: absolute;
    left: 1.4rem;
    top: 2.5rem;
    width: 2px;
    height: calc(100% - 1.5rem);
    background: repeating-linear-gradient(
        180deg,
        color-mix(in srgb, var(--auth-visual-foreground) 50%, transparent) 0 3px,
        transparent 3px 7px
    );
}
.auth-process li:hover {
    background: color-mix(
        in srgb,
        var(--auth-visual-foreground) 12%,
        transparent
    );
    transform: translateX(4px);
}
.auth-step {
    display: grid;
    flex: none;
    place-items: center;
    width: 1.75rem;
    height: 1.75rem;
    border-radius: 50%;
    background: var(--auth-visual-foreground);
    color: color-mix(in srgb, var(--primary) 70%, var(--auth-visual-depth));
    font-size: 0.6875rem;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.auth-step-copy {
    display: grid;
    gap: 0.0625rem;
}
.auth-step-copy strong {
    font-size: 0.875rem;
    font-weight: 650;
}
.auth-step-copy small {
    color: color-mix(in srgb, var(--auth-visual-foreground) 72%, transparent);
    font-size: 0.75rem;
}
.auth-footnote {
    margin: 0;
    color: color-mix(in srgb, var(--auth-visual-foreground) 62%, transparent);
    font-size: 0.6875rem;
    line-height: 1.5;
    align-items: center;
    text-align: center;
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
    width: 100%;
    max-width: 22rem;
    text-decoration: none;
    color: var(--foreground);
}
.auth-brand > span {
    min-width: 0;
    overflow-wrap: anywhere;
}
.auth-brand:focus-visible {
    outline: 3px solid var(--ring);
    outline-offset: 5px;
    border-radius: 0.25rem;
}
.auth-brand-logo {
    flex: none;
    width: 2.75rem;
    height: 2.75rem;
    object-fit: contain;
    transition: transform 0.4s var(--ease);
}
.auth-brand:hover .auth-brand-logo {
    transform: rotate(-6deg) scale(1.06);
}
.auth-brand strong {
    display: block;
    font-size: 1.125rem;
    font-weight: 700;
    letter-spacing: -0.01em;
    line-height: 1.2;
}
.auth-brand small {
    display: block;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    line-height: 1.35;
}
.auth-form-body {
    display: flex;
    flex: 1;
    flex-direction: column;
    justify-content: center;
    width: 100%;
    max-width: 22rem;
    padding-block: 1.25rem;
}
.auth-heading {
    margin-bottom: 1.25rem;
    text-align: center;
    overflow-wrap: anywhere;
}
.auth-heading h1 {
    margin: 0;
    font-size: clamp(1.375rem, 2vw, 1.625rem);
    font-weight: 600;
    letter-spacing: -0.035em;
    line-height: 1.15;
    text-wrap: balance;
}
.auth-heading p {
    margin: 0.5rem 0 0;
    color: var(--muted-foreground);
    font-size: 0.875rem;
    line-height: 1.6;
}
.auth-slot {
    min-width: 0;
}
.auth-slot :deep([data-slot='input']) {
    height: 2.75rem;
    border-radius: 0.625rem;
    font-size: 0.9375rem;
    transition:
        border-color 0.16s ease,
        box-shadow 0.16s ease;
}
.auth-slot :deep([data-slot='button']) {
    height: 2.75rem;
    border-radius: 0.625rem;
    font-weight: 600;
    transition:
        transform 0.2s var(--ease),
        box-shadow 0.2s ease;
}
.auth-slot :deep([data-slot='button']:active) {
    transform: scale(0.985);
}

@keyframes auth-in {
    from {
        opacity: 0.7;
        transform: translateY(8px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes draw {
    from {
        stroke-dashoffset: 150;
    }
    to {
        stroke-dashoffset: 0;
    }
}

/* ---------- Responsif ---------- */
@media (width < 1024px) {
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
@media (width <= 480px) {
    .auth {
        padding: 0.75rem;
    }
    .auth-card {
        padding: 0.5rem;
        border-radius: 1.5rem;
    }
    .auth-form {
        padding: 1.25rem 0.75rem;
    }
    .auth-slot :deep([data-slot='input']) {
        font-size: 1rem;
    }
}
@media (481px <= width < 768px) {
    .auth {
        padding: 1rem;
    }
    .auth-card {
        max-width: 28rem;
    }
    .auth-form {
        padding: 1.5rem;
    }
}
@media (768px <= width < 1024px) {
    .auth-card {
        max-width: 30rem;
    }
    .auth-form {
        padding: 2rem;
    }
}
@media (1024px <= width < 1280px) {
    .auth {
        padding: 1rem;
    }
    .auth-card {
        max-width: 64rem;
    }
    .auth-form {
        padding-inline: 1.5rem;
    }
    .auth-visual {
        padding: 1.5rem;
    }
    .auth-visual-copy h2 {
        font-size: 1.875rem;
    }
}
@media (width >= 1280px) {
    .auth-card {
        max-width: 72rem;
    }
}
/* Keep the two-panel composition inside short desktop and tablet viewports. */
@media (max-height: 48rem) and (width >= 1024px) {
    .auth {
        padding-block: 0.5rem;
    }
    .auth-card {
        min-height: min(38rem, calc(100svh - 1rem));
        padding: 0.5rem;
        border-radius: 1.75rem;
    }
    .auth-visual {
        gap: 0.75rem;
        padding: 1.25rem;
    }
    .auth-emblem {
        width: clamp(5rem, 15vh, 7rem);
    }
    .auth-visual-copy {
        gap: 0.5rem;
    }
    .auth-visual-copy h2 {
        font-size: clamp(1.5rem, 4vh, 2rem);
    }
    .auth-lead {
        font-size: 0.875rem;
        line-height: 1.45;
    }
    .auth-process {
        margin-top: 0.125rem;
        padding: 0.625rem 0.875rem;
    }
    .auth-process-heading {
        margin-bottom: 0.25rem;
    }
    .auth-process li {
        gap: 0.625rem;
        padding-block: 0.3rem;
    }
    .auth-step {
        width: 1.5rem;
        height: 1.5rem;
    }
    .auth-step-copy strong {
        font-size: 0.8125rem;
    }
    .auth-step-copy small {
        font-size: 0.6875rem;
    }
    .auth-footnote {
        font-size: 0.625rem;
    }
    .auth-form {
        padding-block: 1rem;
    }
    .auth-form-body {
        padding-block: 1rem;
    }
    .auth-heading {
        margin-bottom: 1rem;
    }
    .auth-heading h1 {
        font-size: clamp(1.375rem, 3vh, 1.625rem);
    }
}
@media (max-height: 48rem) and (width < 1024px) {
    .auth {
        padding-block: 0.75rem;
    }
    .auth-card {
        min-height: 0;
    }
    .auth-form {
        padding-block: 1rem;
    }
    .auth-form-body {
        padding-block: 1.25rem;
    }
    .auth-heading {
        margin-bottom: 1.125rem;
    }
}
@media (1024px <= width < 1440px) and (600px <= height <= 800px) {
    .auth {
        padding: 1.5rem;
    }
    .auth-card {
        width: min(100%, 62rem);
        min-height: 35rem;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        border-radius: 1.5rem;
    }
    .auth-visual {
        padding: 1.5rem;
        border-radius: 1.125rem;
    }
    .auth-form {
        justify-content: center;
        gap: 2.5rem;
        padding: 2rem;
    }
    .auth-brand,
    .auth-form-body {
        max-width: 21rem;
    }
    .auth-form-body {
        flex: none;
        padding-block: 0;
    }
    .auth-heading {
        text-align: left;
    }
    .auth-heading h1 {
        font-size: 1.5rem;
    }
    .auth-brand-logo {
        width: 2.5rem;
        height: 2.5rem;
    }
}
@media (prefers-reduced-motion: reduce) {
    .auth-card,
    .auth-brand,
    .auth-heading,
    .auth-slot,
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
    .auth-emblem svg,
    .auth-brand-logo,
    .auth-process li,
    .auth-slot :deep([data-slot='button']),
    .auth-slot :deep([data-slot='input']) {
        transition: none;
        transform: none;
    }
}
</style>
