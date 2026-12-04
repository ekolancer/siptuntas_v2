<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import WorkspacePageSearch from '@/components/shared/WorkspacePageSearch.vue';
import {
    Activity,
    Building2,
    FileText,
    LayoutGrid,
    Search,
    ShieldCheck,
    Settings,
    Users,
} from '@lucide/vue';
import { useAccess } from '@/composables/useAccess';
import { useSidebar } from '@/components/ui/sidebar';

const { can } = useAccess();
const { isMobile, state } = useSidebar();
const compactSidebar = computed(
    () => !isMobile.value && state.value === 'collapsed',
);
const open = ref(false);
const query = ref('');

const destinations = [
    {
        title: 'Dashboard',
        href: '/dasbor',
        group: 'Ringkasan',
        icon: LayoutGrid,
        permission: '',
    },
    {
        title: 'Temuan APIP',
        href: '/laporan?source=APIP',
        group: 'Pengawasan',
        icon: FileText,
        permission: 'reports.view',
    },
    {
        title: 'Temuan BPK',
        href: '/laporan?source=BPK',
        group: 'Pengawasan',
        icon: FileText,
        permission: 'reports.view',
    },
    {
        title: 'Temuan BPKP',
        href: '/laporan?source=BPKP',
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
        title: 'Akun pengguna',
        href: '/administrasi/users',
        group: 'Administrasi sistem',
        icon: Users,
        permission: 'users.view',
    },
    {
        title: 'Tim Verifikator',
        href: '/administrasi/tim-verif',
        group: 'Administrasi sistem',
        icon: FileText,
        permission: 'verifier_teams.view',
    },
    {
        title: 'Role dan permission',
        href: '/administrasi/roles',
        group: 'Administrasi sistem',
        icon: ShieldCheck,
        permission: 'roles.view',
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
            title: 'Pengaturan Aplikasi',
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

function openSearch() {
    if (open.value) return;

    query.value = '';
    open.value = true;
}

function handleShortcut(event: KeyboardEvent) {
    if (!(event.metaKey || event.ctrlKey) || event.key.toLowerCase() !== 'k')
        return;

    event.preventDefault();
    if (event.repeat) return;

    if (open.value) {
        open.value = false;
    } else {
        openSearch();
    }
}

onMounted(() => window.addEventListener('keydown', handleShortcut));
onUnmounted(() => window.removeEventListener('keydown', handleShortcut));
</script>

<template>
    <button
        type="button"
        class="inline-flex h-10 items-center gap-2 rounded-lg border border-sidebar-border bg-sidebar px-3 text-sm font-medium text-sidebar-foreground transition-colors hover:border-sidebar-ring hover:bg-sidebar-accent focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
        :aria-label="compactSidebar ? 'Cari halaman' : 'Buka pencarian halaman'"
        :title="compactSidebar ? 'Cari halaman' : undefined"
        @click="openSearch"
    >
        <Search class="size-4 shrink-0" aria-hidden="true" />
        <span v-if="!compactSidebar" class="hidden sm:inline">Cari</span>
        <kbd
            class="ml-auto hidden rounded-md border border-sidebar-border bg-sidebar-accent/70 px-1.5 py-1 font-mono text-[0.7rem] leading-none text-sidebar-foreground/80 sm:inline"
            >⌘ K</kbd
        >
    </button>

    <WorkspacePageSearch
        v-model:open="open"
        v-model:query="query"
        :destinations="visibleDestinations"
    />
</template>
