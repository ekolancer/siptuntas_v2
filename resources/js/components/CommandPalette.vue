<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import WorkspacePageSearch from '@/components/sip-tuntas/WorkspacePageSearch.vue';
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

const { can } = useAccess();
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
        title: 'Pegawai',
        href: '/administrasi/employees',
        group: 'Data master',
        icon: Users,
        permission: 'employees.view',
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

function openSearch() {
    if (open.value) return;

    query.value = '';
    open.value = true;
}

function handleShortcut(event: KeyboardEvent) {
    if (!(event.metaKey || event.ctrlKey) || event.key.toLowerCase() !== 'k') return;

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
        class="inline-flex h-9 items-center gap-2 rounded-lg border border-border/70 bg-background/80 px-3 text-sm font-medium text-muted-foreground shadow-sm transition-colors hover:border-border hover:bg-muted/70 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        aria-label="Buka command palette"
        @click="openSearch"
    >
        <Search class="size-4" />
        <span class="hidden sm:inline">Cari halaman</span>
        <kbd
            class="hidden rounded border border-border/70 bg-muted/60 px-1.5 py-0.5 font-mono text-xs leading-none text-muted-foreground sm:inline"
            >⌘ K</kbd
        >
    </button>

    <WorkspacePageSearch
        v-model:open="open"
        v-model:query="query"
        :destinations="visibleDestinations"
    />
</template>
