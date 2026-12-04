<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
const page = usePage();

defineProps<{
    status: number;
    title: string;
    description: string;
    reference: string | null;
}>();
</script>

<template>
    <Head :title="title">
        <link
            head-key="http-error-style"
            rel="stylesheet"
            href="/http-error.css"
        />
    </Head>
    <main class="sip-error" lang="id" aria-labelledby="error-title">
        <div class="sip-error__frame">
            <div class="sip-error__content">
                <div class="sip-error__brand">
                    <img src="/BNPB.png" alt="" width="36" height="36" />
                    <span>{{ page.props.name }}</span>
                </div>
                <div class="sip-error__message">
                    <h1 id="error-title">{{ title }}</h1>
                    <p class="sip-error__description">{{ description }}</p>
                    <p v-if="reference" class="sip-error__reference">
                        Kode referensi <code>{{ reference }}</code>
                    </p>
                </div>
                <a
                    class="sip-error__action"
                    :href="status === 419 ? '/login' : '/'"
                >
                    {{
                        status === 419
                            ? 'Masuk kembali'
                            : 'Kembali ke halaman utama'
                    }}
                    <span aria-hidden="true">↗</span>
                </a>
            </div>
            <div class="sip-error__plate">
                <span class="sip-error__code">{{ status }}</span>
            </div>
        </div>
    </main>
</template>
