import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

export function initializeFlashToast(): void {
    let pending: string | undefined;
    let settled = false;
    const messages = new Map<string, string>();
    const active = new Set<string>();
    const key = (visit: { method: string; url: URL }) => `${visit.method}:${visit.url.pathname}`;

    function show(type: FlashToast['type'], message: string, description?: string): void {
        const signature = `${type}:${message}`;
        const previous = messages.get(signature);
        const id = pending ?? previous ?? `message:${signature}`;
        if (previous && previous !== id) toast.dismiss(previous);
        messages.delete(signature);
        messages.set(signature, id);
        if (messages.size > 100) messages.delete(messages.keys().next().value!);
        toast[type](message, { id, description, duration: 5000 });
        settled = true;
    }

    router.on('before', (event) => {
        const visit = event.detail.visit;
        if (visit.method !== 'get' && active.has(key(visit))) event.preventDefault();
    });
    router.on('start', (event) => {
        const visit = event.detail.visit;
        if (visit.method === 'get') return;
        active.add(key(visit));
        pending = `request:${key(visit)}`;
        settled = false;
        toast.loading('Permintaan sedang diproses…', { id: pending });
    });
    router.on('success', (event) => {
        const flash = event.detail.page.props.flash as Record<string, unknown> | undefined;
        let shown = settled;
        for (const type of ['success', 'error', 'warning', 'info'] as const) {
            if (typeof flash?.[type] === 'string' && flash[type]) {
                show(type, flash[type]);
                shown = true;
            }
        }
        if (pending && !shown) show('success', 'Permintaan Anda selesai diproses.');
    });
    router.on('error', () => show('error', 'Perubahan belum dapat disimpan.', 'Periksa pesan pada formulir, lalu coba lagi.'));
    router.on('networkError', () => show('error', 'Tidak dapat terhubung ke server.', 'Periksa koneksi Anda, lalu coba lagi.'));
    router.on('finish', (event) => {
        active.delete(key(event.detail.visit));
        if (pending && !settled) toast.dismiss(pending);
        pending = undefined;
        settled = false;
    });
    router.on('flash', (event) => {
        const data = (event as CustomEvent).detail?.flash?.toast as FlashToast | undefined;
        if (data) show(data.type, data.message);
    });
}
