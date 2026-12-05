<script setup lang="ts">
import { formatInstant, formatInstantPart, wibDayOffset } from '@/lib/dateTime';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Bell } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { router, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { redirectedToLogin } from '@/lib/apiError';
import { csrfHeaders } from '@/lib/csrf';

const page = usePage();
const readOnly = computed(() => !!page.props.impersonation);

type Item = {
    id: string;
    data: { title?: string; message?: string; url?: string };
    read_at: string | null;
    created_at: string;
};

const items = ref<Item[]>([]);
const unread = ref(0);
const busy = ref(false);
const loading = ref(true);
const error = ref('');
const filter = ref<'all' | 'unread'>('all');
const now = ref(Date.now());

const filters = [
    { key: 'all', label: 'Semua' },
    { key: 'unread', label: 'Belum dibaca' },
] as const;

const count = computed(() => (unread.value > 99 ? '99+' : unread.value));

// Notifikasi belum dibaca terbaru menjadi satu-satunya kartu utama.
const featured = computed(
    () => items.value.find((item) => !item.read_at) ?? null,
);

const groups = computed(() => {
    const rest = items.value.filter(
        (item) =>
            item !== featured.value &&
            (filter.value === 'all' || !item.read_at),
    );
    const result: { label: string; items: Item[] }[] = [];
    for (const item of rest) {
        const label = groupLabel(item.created_at);
        const last = result[result.length - 1];
        if (last && last.label === label) last.items.push(item);
        else result.push({ label, items: [item] });
    }
    return result;
});

function requestError(response: Response, operation: 'load' | 'update') {
    if (response.status === 401 || response.status === 419)
        return 'Sesi berakhir. Masuk kembali, lalu muat ulang notifikasi.';
    if (response.status === 403)
        return operation === 'update'
            ? 'Notifikasi tidak dapat diubah pada konteks akses saat ini.'
            : 'Notifikasi tidak dapat dimuat pada konteks akses saat ini.';
    if (response.status === 404 && operation === 'update')
        return 'Notifikasi tidak ditemukan atau tidak lagi tersedia. Muat ulang daftar.';
    if (response.status === 422 && operation === 'update')
        return 'Perubahan notifikasi ditolak. Muat ulang daftar untuk memeriksa statusnya.';
    if (response.status === 429)
        return 'Terlalu banyak permintaan. Tunggu sebentar sebelum mencoba lagi.';
    return undefined;
}

function dayOffset(iso: string) {
    const days = wibDayOffset(iso, now.value);
    return days === 0 ? 0 : days === 1 ? 1 : 2;
}
function groupLabel(iso: string) {
    return ['Hari ini', 'Kemarin', 'Sebelumnya'][dayOffset(iso)];
}
function clock(iso: string) {
    return dayOffset(iso) < 2
        ? `${formatInstantPart(iso, { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })} WIB`
        : formatInstantPart(iso, { day: 'numeric', month: 'short' });
}
const fullDate = (iso: string) => formatInstant(iso);

let sessionExpired = false;
function handleExpiredSession(response: Response): boolean {
    const loginExpired = response.status === 401 || redirectedToLogin(response);
    if (!loginExpired && response.status !== 419) return false;
    error.value = loginExpired
        ? 'Sesi login berakhir. Masuk kembali untuk melanjutkan. Perubahan yang belum dikirim tidak disimpan.'
        : 'Sesi halaman berakhir. Muat ulang halaman sebelum mencoba lagi. Permintaan sebelumnya tidak diproses.';
    if (!sessionExpired) {
        sessionExpired = true;
        clearInterval(timer);
        if (loginExpired) {
            router.visit('/login', { replace: true });
            return true;
        }
        toast.warning('Sesi halaman berakhir', {
            id: 'session-expired',
            description: error.value,
            duration: Infinity,
            action: {
                label: 'Muat ulang',
                onClick: () => window.location.reload(),
            },
        });
    }
    return true;
}

async function refresh() {
    if (sessionExpired) return;
    try {
        const response = await fetch('/notifikasi', {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        if (handleExpiredSession(response)) return;
        if (!response.ok) {
            error.value =
                requestError(response, 'load') ??
                'Notifikasi belum dapat dimuat. Coba lagi.';
            return;
        }
        try {
            const data = await response.json();
            if (!Array.isArray(data.items) || typeof data.unread !== 'number')
                throw new Error('Invalid notifications response');
            items.value = data.items;
            unread.value = data.unread;
            error.value = '';
        } catch {
            error.value =
                'Respons notifikasi tidak dapat dibaca. Coba muat ulang.';
        }
    } catch {
        error.value = 'Koneksi bermasalah. Notifikasi belum dapat dimuat.';
    } finally {
        now.value = Date.now();
        loading.value = false;
    }
}

async function patch(url: string, failure: string) {
    if (readOnly.value || busy.value) return;
    busy.value = true;
    try {
        const response = await fetch(url, {
            method: 'PATCH',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...csrfHeaders(),
            },
        });
        if (handleExpiredSession(response)) return;
        if (response.ok) {
            await refresh();
        } else {
            error.value = requestError(response, 'update') ?? failure;
        }
    } catch {
        error.value =
            'Koneksi terputus. Status perubahan belum dapat dipastikan. Muat ulang notifikasi untuk memeriksa statusnya.';
    } finally {
        busy.value = false;
    }
}

const markAllRead = () =>
    patch(
        '/notifikasi/baca-semua',
        'Notifikasi belum dapat ditandai sudah dibaca. Coba lagi.',
    );

const isLink = (item: Item) => !readOnly.value && !!item.data.url;
const actionable = (item: Item) =>
    !readOnly.value && (!!item.data.url || !item.read_at);

// Tautan menutup menu dan berpindah halaman. Tanpa tautan, menu tetap terbuka dan item hanya ditandai dibaca.
function onSelect(item: Item, event: Event) {
    if (!isLink(item)) event.preventDefault();
    if (!item.read_at)
        void patch(
            `/notifikasi/${item.id}/dibaca`,
            'Status notifikasi belum berubah. Coba lagi.',
        );
}

function onOpenChange(value: boolean) {
    if (value) void refresh();
}

function retry() {
    if (sessionExpired) window.location.reload();
    else void refresh();
}

let timer: ReturnType<typeof setInterval>;
onMounted(() => {
    void refresh();
    timer = setInterval(() => void refresh(), 30000);
});
onUnmounted(() => clearInterval(timer));
</script>

<template>
    <DropdownMenu @update:open="onOpenChange">
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="relative"
                :aria-label="
                    unread ? `Notifikasi, ${count} belum dibaca` : 'Notifikasi'
                "
            >
                <Bell class="size-5" aria-hidden="true" />
                <span
                    v-if="unread"
                    aria-hidden="true"
                    class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full border-2 border-background bg-destructive px-1 text-[10px] leading-none font-semibold text-on-destructive tabular-nums"
                    >{{ count }}</span
                >
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent
            align="end"
            class="w-[min(26.5rem,calc(100vw-2rem))] overflow-hidden rounded-2xl p-0"
        >
            <header class="px-5 pt-5 pb-3">
                <div class="flex items-end justify-between gap-3">
                    <h2
                        class="font-serif text-[28px] leading-[1.1] font-medium"
                    >
                        Notifikasi
                    </h2>
                    <div v-if="unread" class="text-right" aria-live="polite">
                        <div
                            class="font-serif text-[40px] leading-none font-medium tabular-nums"
                        >
                            {{ unread }}
                        </div>
                        <div class="mt-1 text-xs text-muted-foreground">
                            belum dibaca
                        </div>
                    </div>
                    <p
                        v-else
                        class="pb-0.5 text-sm text-muted-foreground"
                        aria-live="polite"
                    >
                        Semua sudah dibaca
                    </p>
                </div>

                <div
                    class="mt-3.5 flex items-center justify-between gap-3 border-b"
                >
                    <div
                        role="group"
                        aria-label="Filter notifikasi"
                        class="flex gap-4"
                    >
                        <DropdownMenuItem
                            v-for="option in filters"
                            :key="option.key"
                            :aria-current="
                                filter === option.key ? 'true' : undefined
                            "
                            class="min-h-11 w-auto cursor-pointer rounded-none border-b-[1.5px] px-0 text-sm sm:min-h-9"
                            :class="
                                filter === option.key
                                    ? 'border-foreground font-medium text-foreground'
                                    : 'border-transparent text-muted-foreground'
                            "
                            @select.prevent="filter = option.key"
                            >{{ option.label }}</DropdownMenuItem
                        >
                    </div>
                    <DropdownMenuItem
                        v-if="unread && !readOnly"
                        :disabled="busy"
                        class="min-h-11 w-auto cursor-pointer px-2 text-sm text-muted-foreground underline underline-offset-4 sm:min-h-9"
                        @select.prevent="markAllRead"
                        >Tandai semua dibaca</DropdownMenuItem
                    >
                </div>
            </header>

            <div
                v-if="error"
                role="alert"
                class="flex items-center justify-between gap-3 px-5 pb-3 text-sm text-destructive"
            >
                <span>{{ error }}</span>
                <DropdownMenuItem
                    class="min-h-11 w-auto shrink-0 cursor-pointer px-2 font-medium underline underline-offset-4 sm:min-h-9"
                    @select.prevent="retry"
                    >{{
                        sessionExpired ? 'Muat ulang' : 'Coba lagi'
                    }}</DropdownMenuItem
                >
            </div>

            <div v-if="loading" aria-busy="true" class="pb-2">
                <span class="sr-only">Memuat notifikasi</span>
                <div
                    class="mx-4 mt-1 mb-3 h-32 rounded-xl bg-muted motion-safe:animate-pulse"
                    aria-hidden="true"
                />
                <div
                    v-for="n in 2"
                    :key="n"
                    class="grid grid-cols-[2.75rem_0.875rem_minmax(0,1fr)] gap-x-2.5 px-5 py-2.5 motion-safe:animate-pulse"
                    aria-hidden="true"
                >
                    <span /><span />
                    <div class="space-y-2">
                        <div class="h-3.5 w-2/5 rounded bg-muted" />
                        <div class="h-3 w-4/5 rounded bg-muted" />
                    </div>
                </div>
            </div>

            <div
                v-else-if="featured || groups.length"
                class="max-h-[min(30rem,60vh)] overflow-y-auto overscroll-contain pb-2"
            >
                <article
                    v-if="featured"
                    class="mx-4 mt-1 mb-2 rounded-xl bg-foreground p-[18px] text-background"
                >
                    <div
                        class="flex justify-between text-xs text-background/70"
                    >
                        <span>Terbaru</span>
                        <time
                            :datetime="featured.created_at"
                            :title="fullDate(featured.created_at)"
                            class="tabular-nums"
                            >{{
                                dayOffset(featured.created_at) === 0
                                    ? 'Hari ini, '
                                    : ''
                            }}{{ clock(featured.created_at) }}</time
                        >
                    </div>
                    <h3
                        class="mt-2.5 font-serif text-[22px] leading-[1.25] font-medium"
                    >
                        <span class="sr-only">Belum dibaca. </span
                        >{{ featured.data.title ?? 'Pemberitahuan' }}
                    </h3>
                    <p
                        v-if="featured.data.message"
                        class="mt-1.5 text-sm leading-relaxed text-background/70"
                    >
                        {{ featured.data.message }}
                    </p>
                    <div v-if="!readOnly" class="mt-4">
                        <DropdownMenuItem
                            v-if="featured.data.url"
                            as-child
                            :disabled="busy"
                            @select="onSelect(featured, $event)"
                        >
                            <a
                                :href="featured.data.url"
                                class="inline-flex min-h-11 w-auto cursor-pointer items-center rounded-lg bg-background px-3.5 text-sm font-medium text-foreground focus:bg-background focus:text-foreground focus:ring-2 focus:ring-background focus:ring-offset-2 focus:ring-offset-foreground sm:min-h-9"
                                >Buka</a
                            >
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            v-else
                            :disabled="busy"
                            class="inline-flex min-h-11 w-auto cursor-pointer items-center rounded-lg bg-background px-3.5 text-sm font-medium text-foreground focus:bg-background focus:text-foreground focus:ring-2 focus:ring-background focus:ring-offset-2 focus:ring-offset-foreground sm:min-h-9"
                            @select="onSelect(featured, $event)"
                            >Tandai dibaca</DropdownMenuItem
                        >
                    </div>
                </article>

                <section v-for="group in groups" :key="group.label">
                    <div
                        class="flex items-center gap-3 px-5 pt-3 pb-1 text-xs text-muted-foreground"
                    >
                        <h3>{{ group.label }}</h3>
                        <span
                            class="h-px flex-1 bg-border"
                            aria-hidden="true"
                        />
                    </div>
                    <ul>
                        <li
                            v-for="item in group.items"
                            :key="item.id"
                            class="group/row"
                        >
                            <DropdownMenuItem
                                as-child
                                :disabled="!actionable(item)"
                                @select="onSelect(item, $event)"
                            >
                                <component
                                    :is="isLink(item) ? 'a' : 'div'"
                                    :href="
                                        isLink(item) ? item.data.url : undefined
                                    "
                                    class="grid w-full grid-cols-[2.75rem_0.875rem_minmax(0,1fr)] items-start gap-x-2.5 rounded-none px-5 py-2.5 text-left data-[disabled]:opacity-100"
                                    :class="
                                        actionable(item) && 'cursor-pointer'
                                    "
                                >
                                    <time
                                        :datetime="item.created_at"
                                        :title="fullDate(item.created_at)"
                                        class="pt-0.5 text-right text-xs text-muted-foreground tabular-nums"
                                        >{{ clock(item.created_at) }}</time
                                    >
                                    <span
                                        class="relative self-stretch before:absolute before:top-3.5 before:-bottom-[15px] before:left-1/2 before:w-px before:bg-border group-last/row:before:hidden"
                                        aria-hidden="true"
                                    >
                                        <span
                                            class="absolute top-[5px] left-1/2 size-[9px] -translate-x-1/2 rounded-full border-[1.5px]"
                                            :class="
                                                item.read_at
                                                    ? 'border-foreground/30 bg-popover'
                                                    : 'border-foreground bg-foreground'
                                            "
                                        />
                                    </span>
                                    <span class="min-w-0">
                                        <span
                                            class="block text-sm leading-snug break-words"
                                            :class="
                                                item.read_at
                                                    ? 'text-muted-foreground'
                                                    : 'font-medium text-foreground'
                                            "
                                        >
                                            <span
                                                v-if="!item.read_at"
                                                class="sr-only"
                                                >Belum dibaca. </span
                                            >{{
                                                item.data.title ??
                                                'Pemberitahuan'
                                            }}
                                        </span>
                                        <span
                                            v-if="item.data.message"
                                            class="mt-0.5 line-clamp-2 block text-[13px] leading-normal text-muted-foreground"
                                            >{{ item.data.message }}</span
                                        >
                                    </span>
                                </component>
                            </DropdownMenuItem>
                        </li>
                    </ul>
                </section>
            </div>

            <div v-else-if="!error" class="px-7 pt-10 pb-12 text-center">
                <template v-if="items.length">
                    <p class="font-serif text-xl font-medium">
                        Tidak ada yang belum dibaca
                    </p>
                    <p class="mt-1.5 text-sm text-muted-foreground">
                        Semua notifikasi sudah Anda baca.
                    </p>
                    <DropdownMenuItem
                        class="mx-auto mt-3 min-h-11 w-auto cursor-pointer justify-center px-2 text-sm underline underline-offset-4 sm:min-h-9"
                        @select.prevent="filter = 'all'"
                        >Tampilkan semua</DropdownMenuItem
                    >
                </template>
                <template v-else>
                    <p class="font-serif text-xl font-medium">
                        Belum ada notifikasi
                    </p>
                    <p
                        class="mt-1.5 text-sm leading-relaxed text-muted-foreground"
                    >
                        Pemberitahuan tentang akun dan aktivitas Anda akan
                        muncul di sini.
                    </p>
                </template>
            </div>

            <p
                v-if="readOnly"
                class="border-t bg-muted/40 px-5 py-2.5 text-xs text-muted-foreground"
            >
                Mode lihat saja. Notifikasi tidak ditandai dibaca selama
                impersonasi.
            </p>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
