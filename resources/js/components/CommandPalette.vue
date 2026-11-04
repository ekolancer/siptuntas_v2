<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import WorkspacePageSearch from '@/components/sip-tuntas/WorkspacePageSearch.vue';
import {
    Activity,
    BookOpen,
    Building2,
    FileText,
    FolderOpen,
    GraduationCap,
    LayoutGrid,
    Mail,
    Search,
    ShieldCheck,
    Settings,
    Users,
} from '@lucide/vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useAccess } from '@/composables/useAccess';

const { can } = useAccess();
const page = usePage();
const modern = computed(
    () =>
        page.component !== 'Dashboard' &&
        !page.component.startsWith('Reports/') &&
        !page.component.startsWith('Findings/'),
);
const open = ref(false);
const query = ref('');
const searchInput = ref<HTMLInputElement | null>(null);

const destinations = [
    {
        title: 'Dashboard',
        href: '/dasbor',
        group: 'Ringkasan',
        icon: LayoutGrid,
        permission: '',
    },
    {
        title: 'Laporan dan temuan',
        href: '/laporan',
        group: 'Pengawasan',
        icon: FileText,
        permission: 'reports.view',
    },
    {
        title: 'Organisasi',
        href: '/administrasi/organizations',
        group: 'Data master',
        icon: Building2,
        permission: 'organizational_units.view',
    },
    {
        title: 'Pegawai',
        href: '/administrasi/employees',
        group: 'Data master',
        icon: Users,
        permission: 'employees.view',
    },
    {
        title: 'Diklat',
        href: '/administrasi/trainings',
        group: 'Data master',
        icon: GraduationCap,
        permission: 'trainings.view',
    },
    {
        title: 'Akun pengguna',
        href: '/administrasi/users',
        group: 'Administrasi sistem',
        icon: Users,
        permission: 'users.view',
    },
    {
        title: 'Role dan permission',
        href: '/administrasi/roles',
        group: 'Administrasi sistem',
        icon: ShieldCheck,
        permission: 'roles.view',
    },
    {
        title: 'Berita',
        href: '/konten/news',
        group: 'Konten dan persuratan',
        icon: BookOpen,
        permission: 'news.view',
    },
    {
        title: 'Dokumen',
        href: '/konten/documents',
        group: 'Konten dan persuratan',
        icon: FolderOpen,
        permission: 'documents.view',
    },
    {
        title: 'Persuratan',
        href: '/konten/correspondence',
        group: 'Konten dan persuratan',
        icon: Mail,
        permission: 'correspondence.view',
    },
    {
        title: 'Disposisi surat',
        href: '/konten/dispositions',
        group: 'Konten dan persuratan',
        icon: Mail,
        permission: 'correspondence.view',
    },
    {
        title: 'Audit aktivitas',
        href: '/operasional/audit',
        group: 'Administrasi sistem',
        icon: ShieldCheck,
        permission: 'audit_logs.view',
    },
    {
        title: 'Monitoring',
        href: '/operasional',
        group: 'Administrasi sistem',
        icon: Activity,
        permission: 'monitoring.view',
    },
    {
        title: 'Log operasional',
        href: '/operasional/log',
        group: 'Administrasi sistem',
        icon: FileText,
        permission: 'system_logs.view',
    },
];

const settingsPermissions = [
    'settings.site.manage',
    'settings.theme.manage',
    'settings.smtp.manage',
    'security_policy.manage',
    'log_retention.manage',
    'monitoring.manage',
];

const visibleDestinations = computed(() => {
    const items = destinations.filter(
        (item) => !item.permission || can(item.permission),
    );
    if (settingsPermissions.some(can)) {
        items.push({
            title: 'Pengaturan aplikasi',
            href: '/pengaturan/aplikasi',
            group: 'Administrasi sistem',
            icon: Settings,
            permission: '',
        });
    }
    const normalizedQuery = query.value.trim().toLocaleLowerCase('id-ID');
    if (!normalizedQuery) return items;
    return items.filter((item) =>
        `${item.title} ${item.group} ${item.href}`
            .toLocaleLowerCase('id-ID')
            .includes(normalizedQuery),
    );
});

function handleShortcut(event: KeyboardEvent) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        open.value = !open.value;
    }
}

watch(open, async (isOpen) => {
    if (isOpen) {
        query.value = '';
        await nextTick();
        searchInput.value?.focus();
    }
});

onMounted(() => window.addEventListener('keydown', handleShortcut));
onUnmounted(() => window.removeEventListener('keydown', handleShortcut));
</script>

<template>
    <button
        type="button"
        class="inline-flex h-9 items-center gap-2 rounded-lg border border-border/70 bg-background/80 px-3 text-sm font-medium text-muted-foreground shadow-sm transition-colors hover:border-border hover:bg-muted/70 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        aria-label="Buka command palette"
        @click="open = true"
    >
        <Search class="size-4" />
        <span class="hidden sm:inline">Cari halaman</span>
        <kbd
            class="hidden rounded border border-border/70 bg-muted/60 px-1.5 py-0.5 font-mono text-[10px] leading-none text-muted-foreground sm:inline"
            >⌘ K</kbd
        >
    </button>

    <WorkspacePageSearch
        v-if="modern"
        v-model:open="open"
        v-model:query="query"
        :destinations="visibleDestinations"
    />
    <Dialog v-else v-model:open="open">
        <DialogContent
            class="top-[18%] max-w-xl translate-y-0 gap-0 overflow-hidden rounded-2xl border-border/70 p-0 shadow-2xl"
        >
            <DialogHeader class="sr-only">
                <DialogTitle>Command palette</DialogTitle>
                <DialogDescription
                    >Cari dan buka halaman yang tersedia untuk akun
                    Anda.</DialogDescription
                >
            </DialogHeader>
            <div
                class="flex items-center gap-3 border-b border-border/70 px-5 py-4"
            >
                <Search class="size-5 shrink-0 text-muted-foreground" />
                <input
                    ref="searchInput"
                    v-model="query"
                    type="search"
                    placeholder="Cari halaman atau menu..."
                    class="min-w-0 flex-1 bg-transparent text-sm text-foreground outline-none placeholder:text-muted-foreground"
                    aria-label="Cari halaman"
                />
                <kbd
                    class="rounded-md border border-border px-1.5 py-1 font-mono text-[10px] text-muted-foreground"
                    >ESC</kbd
                >
            </div>
            <div class="max-h-[min(60vh,28rem)] overflow-y-auto p-2">
                <p
                    v-if="visibleDestinations.length"
                    class="px-3 pt-1 pb-2 text-[11px] font-semibold tracking-[0.12em] text-muted-foreground uppercase"
                >
                    Halaman
                </p>
                <Link
                    v-for="item in visibleDestinations"
                    :key="item.href"
                    :href="item.href"
                    class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition-colors hover:bg-muted focus-visible:bg-muted focus-visible:outline-none"
                    @click="open = false"
                >
                    <span
                        class="grid size-9 shrink-0 place-items-center rounded-lg border border-border/60 bg-background text-muted-foreground transition-colors group-hover:border-primary/20 group-hover:bg-primary/5 group-hover:text-primary"
                    >
                        <component :is="item.icon" class="size-4" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-medium text-foreground">{{
                            item.title
                        }}</span>
                        <span class="block text-xs text-muted-foreground">{{
                            item.group
                        }}</span>
                    </span>
                    <span
                        class="text-xs text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100"
                        >Buka ↵</span
                    >
                </Link>
                <p
                    v-if="!visibleDestinations.length"
                    class="px-3 py-8 text-center text-sm text-muted-foreground"
                >
                    Tidak ada halaman yang cocok.
                </p>
            </div>
            <div
                class="flex items-center justify-between border-t border-border/70 bg-muted/20 px-5 py-3 text-xs text-muted-foreground"
            >
                <span>Gunakan pencarian untuk berpindah halaman</span>
                <span
                    ><kbd
                        class="rounded border border-border px-1 py-0.5 font-mono"
                        >Ctrl</kbd
                    >
                    +
                    <kbd
                        class="rounded border border-border px-1 py-0.5 font-mono"
                        >K</kbd
                    ></span
                >
            </div>
        </DialogContent>
    </Dialog>
</template>
