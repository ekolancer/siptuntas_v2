<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Bell, CheckCheck } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { usePage } from '@inertiajs/vue3';
const page = usePage();
const readOnly = computed(() => !!page.props.impersonation);
type Item = { id: string; data: { title?: string; message?: string; url?: string }; read_at: string | null; created_at: string };
const items = ref<Item[]>([]);
const unread = ref(0);
const busy = ref(false);
const error = ref('');
const count = computed(() => unread.value > 99 ? '99+' : unread.value);
async function refresh() {
    try {
        const response = await fetch('/notifikasi', { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        if (response.ok) { const data = await response.json(); items.value = data.items; unread.value = data.unread; error.value = ''; }
        else error.value = 'Notifikasi tidak dapat dimuat. Coba lagi.';
    } catch { error.value = 'Koneksi bermasalah. Notifikasi belum dapat dimuat.'; }
}
async function markRead(id: string) {
    if (readOnly.value) return;
    if (busy.value) return;
    busy.value = true;
    try {
        const response = await fetch(`/notifikasi/${id}/dibaca`, { method: 'PATCH', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name=csrf-token]')?.content ?? '' } });
        if (response.ok) await refresh();
        else error.value = 'Status notifikasi belum berubah. Coba lagi.';
    } catch { error.value = 'Koneksi terputus. Muat ulang notifikasi untuk memeriksa statusnya.';
    } finally { busy.value = false; }
}
async function markAllRead() {
    if (readOnly.value) return;
    if (busy.value) return;
    busy.value = true;
    try {
        const response = await fetch('/notifikasi/baca-semua', { method: 'PATCH', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name=csrf-token]')?.content ?? '' } });
        if (response.ok) await refresh();
        else error.value = 'Notifikasi belum dapat ditandai sudah dibaca. Coba lagi.';
    } catch { error.value = 'Koneksi terputus. Muat ulang notifikasi untuk memeriksa statusnya.';
    } finally { busy.value = false; }
}
let timer: ReturnType<typeof setInterval>;
onMounted(() => { void refresh(); timer = setInterval(() => void refresh(), 30000); });
onUnmounted(() => clearInterval(timer));
</script>
<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child><Button variant="ghost" size="icon" :aria-label="unread ? `Notifikasi, ${count} belum dibaca` : 'Notifikasi'" class="relative">
            <Bell class="size-5" aria-hidden="true" /><span v-if="unread" aria-hidden="true" class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full border-2 border-background bg-destructive px-1 text-[10px] leading-none font-semibold tabular-nums text-on-destructive">{{ count }}</span>
        </Button></DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-[min(24rem,calc(100vw-2rem))] p-0">
            <p v-if="error" role="alert" class="px-4 py-3 text-sm text-destructive">{{ error }} <button class="underline" @click="refresh">Coba lagi</button></p>
            <header class="flex items-center justify-between border-b px-4 py-3"><strong>Notifikasi</strong><Button v-if="unread && !readOnly" variant="ghost" size="sm" :disabled="busy" @click="markAllRead"><CheckCheck class="mr-1 size-4" /> Tandai dibaca</Button></header>
            <ul v-if="items.length" class="max-h-96 divide-y overflow-y-auto"><li v-for="item in items" :key="item.id" class="p-3" :class="{ 'bg-muted/50': !item.read_at }">
                <a v-if="item.data.url && !readOnly" :href="item.data.url" class="block" @click="!item.read_at && markRead(item.id)"><strong class="block text-sm">{{ item.data.title ?? 'Pemberitahuan' }}</strong><span class="text-sm text-muted-foreground">{{ item.data.message }}</span></a>
                <div v-else class="block text-left"><strong class="block text-sm">{{ item.data.title ?? 'Pemberitahuan' }}</strong><span class="text-sm text-muted-foreground">{{ item.data.message }}</span></div>
            </li></ul>
            <p v-else-if="!error" class="p-6 text-center text-sm text-muted-foreground">Belum ada notifikasi.</p>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
