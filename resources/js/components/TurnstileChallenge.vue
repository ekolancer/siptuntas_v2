<script setup lang="ts">
import { onMounted, onBeforeUnmount, ref } from 'vue';

type Turnstile = {
    render: (element: HTMLElement, options: Record<string, unknown>) => string;
    reset: (id: string) => void;
    remove: (id: string) => void;
};
const props = defineProps<{ siteKey?: string }>();
const emit = defineEmits<{ verified: [value: boolean] }>();
const container = ref<HTMLElement>();
const error = ref('');
let widget: string | undefined;
let disposed = false;
const api = () => (window as Window & { turnstile?: Turnstile }).turnstile;
function reset() {
    emit('verified', false);
    if (widget !== undefined) api()?.reset(widget);
}
defineExpose({ reset });
onMounted(async () => {
    try {
        if (!props.siteKey) throw new Error();
        if (!api()) {
            await new Promise<void>((resolve, reject) => {
                let script = document.querySelector<HTMLScriptElement>('script[data-turnstile]');
                if (!script) {
                    script = document.createElement('script');
                    script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
                    script.dataset.turnstile = 'true';
                    script.async = true;
                    document.head.append(script);
                }
                script.addEventListener('load', () => resolve(), { once: true });
                script.addEventListener('error', () => reject(), { once: true });
            });
        }
        if (disposed || !container.value) return;
        widget = api()!.render(container.value, {
            sitekey: props.siteKey,
            action: 'login',
            size: 'flexible',
            callback: () => { error.value = ''; emit('verified', true); },
            'expired-callback': () => emit('verified', false),
            'error-callback': () => { emit('verified', false); error.value = 'Verifikasi keamanan tidak tersedia. Muat ulang halaman untuk mencoba lagi.'; },
        });
    } catch {
        error.value = 'Verifikasi keamanan tidak tersedia. Muat ulang halaman untuk mencoba lagi.';
    }
});
onBeforeUnmount(() => {
    disposed = true;
    if (widget !== undefined) api()?.remove(widget);
});
</script>

<template>
    <div>
        <div ref="container" aria-label="Verifikasi keamanan" />
        <p v-if="error" role="alert" class="login-form-error">{{ error }}</p>
    </div>
</template>
