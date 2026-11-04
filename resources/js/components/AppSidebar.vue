<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    LayoutGrid,
    FileText,
    Users,
    Building2,
    ShieldCheck,
    Activity,
    Settings,
    BookOpen,
    Mail,
    GraduationCap,
    FolderOpen,
    ChevronDown,
    ArrowUpRight,
    Compass,
    BriefcaseBusiness,
    Send,
    KeyRound,
} from '@lucide/vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    useSidebar,
} from '@/components/ui/sidebar';
import { useAccess } from '@/composables/useAccess';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';
const { can } = useAccess();
const page = usePage();
const { isCurrentUrl, currentUrl } = useCurrentUrl();
const { state, isMobile, openMobile, setOpen } = useSidebar();
const compact = computed(() => !isMobile.value && state.value === 'collapsed');
const expandedGroups = ref<string[]>([]);
watch(openMobile, (value) => {
    if (value) expandedGroups.value = [];
});
function toggleGroup(id: string) {
    if (compact.value) {
        setOpen(true);
        expandedGroups.value = [id];
        return;
    }
    expandedGroups.value = expandedGroups.value.includes(id)
        ? expandedGroups.value.filter((item) => item !== id)
        : [...expandedGroups.value, id];
}
function isActive(href: NavItem['href']) {
    const path = String(href);
    if (path === '/laporan')
        return (
            currentUrl.value.startsWith('/laporan') ||
            currentUrl.value.startsWith('/temuan/')
        );
    return isCurrentUrl(href);
}
const entries = [
    {
        title: 'Dashboard',
        href: '/dasbor',
        icon: LayoutGrid,
        permission: '',
    },
    {
        title: 'Laporan dan temuan',
        href: '/laporan',
        icon: FileText,
        permission: 'reports.view',
    },
    {
        title: 'Organisasi',
        href: '/administrasi/organizations',
        icon: Building2,
        permission: 'organizational_units.view',
    },
    {
        title: 'Pegawai',
        href: '/administrasi/employees',
        icon: Users,
        permission: 'employees.view',
    },
    {
        title: 'Diklat',
        href: '/administrasi/trainings',
        icon: GraduationCap,
        permission: 'trainings.view',
    },
    {
        title: 'Akun pengguna',
        href: '/administrasi/users',
        icon: Users,
        permission: 'users.view',
    },
    {
        title: 'Role dan permission',
        href: '/administrasi/roles',
        icon: ShieldCheck,
        permission: 'roles.view',
    },
    {
        title: 'Berita',
        href: '/konten/news',
        icon: BookOpen,
        permission: 'news.view',
    },
    {
        title: 'Dokumen',
        href: '/konten/documents',
        icon: FolderOpen,
        permission: 'documents.view',
    },
    {
        title: 'Persuratan',
        href: '/konten/correspondence',
        icon: Mail,
        permission: 'correspondence.view',
    },
    {
        title: 'Disposisi surat',
        href: '/konten/dispositions',
        icon: Mail,
        permission: 'correspondence.view',
    },
    {
        title: 'Audit aktivitas',
        href: '/operasional/audit',
        icon: ShieldCheck,
        permission: 'audit_logs.view',
    },
    {
        title: 'Monitoring',
        href: '/operasional',
        icon: Activity,
        permission: 'monitoring.view',
    },
    {
        title: 'Log operasional',
        href: '/operasional/log',
        icon: FileText,
        permission: 'system_logs.view',
    },
];
const navigationGroups = [
    {
        id: 'oversight',
        label: 'Pengawasan audit',
        description: 'Ringkasan dan tindak lanjut',
        icon: Compass,
        paths: ['/dasbor', '/laporan'],
    },
    {
        id: 'people',
        label: 'Organisasi & SDM',
        description: 'Unit, pegawai, dan kompetensi',
        icon: BriefcaseBusiness,
        paths: [
            '/administrasi/organizations',
            '/administrasi/employees',
            '/administrasi/trainings',
        ],
    },
    {
        id: 'publication',
        label: 'Publikasi',
        description: 'Berita dan dokumen',
        icon: BookOpen,
        paths: ['/konten/news', '/konten/documents'],
    },
    {
        id: 'correspondence',
        label: 'Persuratan',
        description: 'Surat dan alur disposisi',
        icon: Send,
        paths: ['/konten/correspondence', '/konten/dispositions'],
    },
    {
        id: 'access',
        label: 'Akun & kewenangan',
        description: 'Pengguna, role, dan permission',
        icon: KeyRound,
        paths: ['/administrasi/users', '/administrasi/roles'],
    },
    {
        id: 'operations',
        label: 'Operasional & audit',
        description: 'Monitoring dan jejak aktivitas',
        icon: Activity,
        paths: ['/operasional', '/operasional/audit', '/operasional/log'],
    },
    {
        id: 'configuration',
        label: 'Konfigurasi aplikasi',
        description: 'Identitas dan kebijakan sistem',
        icon: Settings,
        paths: ['/pengaturan/aplikasi'],
    },
];
const visibleNavigationGroups = computed(() => {
    const available: NavItem[] = entries.filter(
        (entry) => !entry.permission || can(entry.permission),
    );
    if (settingsPermissions.some((permission) => can(permission)))
        available.push({
            title: 'Pengaturan aplikasi',
            href: '/pengaturan/aplikasi',
            icon: Settings,
        });
    return navigationGroups
        .map((group) => ({
            ...group,
            items: group.paths.flatMap((path) =>
                available.filter((item) => item.href === path),
            ),
        }))
        .filter((group) => group.items.length);
});
const settingsPermissions = [
    'settings.site.manage',
    'settings.theme.manage',
    'settings.smtp.manage',
    'security_policy.manage',
    'log_retention.manage',
    'monitoring.manage',
];
</script>
<template>
    <Sidebar
        modern-mobile
        collapsible="icon"
        variant="inset"
        class="workspace-sidebar"
        :class="{ 'workspace-sidebar-compact': compact }"
    >
        <SidebarHeader class="workspace-sidebar-header">
            <div class="workspace-sidebar-brand-row">
                <Link
                    href="/dasbor"
                    class="workspace-sidebar-brand"
                    :aria-label="
                        String(page.props.name ?? 'SIP-TUNTAS') + ' · Dashboard'
                    "
                >
                    <img
                        class="workspace-sidebar-logo"
                        src="/BNPB.png"
                        alt="BNPB"
                        width="42"
                        height="42"
                    />
                    <span v-if="!compact" class="workspace-sidebar-brand-copy"
                        ><strong>{{ page.props.name ?? 'SIP-TUNTAS' }}</strong
                        ><small>Pengawasan & tindak lanjut</small></span
                    >
                </Link>
            </div>
            <div v-if="!compact" class="workspace-sidebar-section-label">
                <span>Ruang kerja</span
                ><span>{{ visibleNavigationGroups.length }} grup menu</span>
            </div>
        </SidebarHeader>
        <SidebarContent class="workspace-sidebar-content">
            <nav
                aria-label="Navigasi utama"
                class="workspace-sidebar-nav"
                :class="{ 'is-compact': compact }"
            >
                <section
                    v-for="group in visibleNavigationGroups"
                    :key="group.id"
                    class="workspace-nav-group"
                    :class="{
                        'is-current': group.items.some((item) =>
                            isActive(item.href),
                        ),
                        'is-expanded':
                            expandedGroups.includes(group.id) && !compact,
                    }"
                >
                    <button
                        :id="'workspace-nav-trigger-' + group.id"
                        type="button"
                        class="workspace-nav-trigger"
                        :aria-expanded="
                            expandedGroups.includes(group.id) && !compact
                        "
                        :aria-controls="'workspace-nav-panel-' + group.id"
                        :aria-label="compact ? group.label : undefined"
                        :title="compact ? group.label : undefined"
                        @click="toggleGroup(group.id)"
                    >
                        <span class="workspace-nav-group-icon"
                            ><component
                                :is="group.icon"
                                :size="19"
                                aria-hidden="true"
                        /></span>
                        <span v-if="!compact" class="workspace-nav-group-copy"
                            ><strong>{{ group.label }}</strong
                            ><small>{{ group.description }}</small></span
                        >
                        <span
                            v-if="
                                group.items.some((item) => isActive(item.href))
                            "
                            class="sr-only"
                            >Memuat halaman aktif.</span
                        >
                        <ChevronDown
                            v-if="!compact"
                            :size="15"
                            class="workspace-nav-chevron"
                            aria-hidden="true"
                        />
                    </button>
                    <div
                        v-show="expandedGroups.includes(group.id) && !compact"
                        :id="'workspace-nav-panel-' + group.id"
                        role="region"
                        :aria-labelledby="'workspace-nav-trigger-' + group.id"
                        class="workspace-nav-panel"
                    >
                        <ul>
                            <li v-for="item in group.items" :key="item.title">
                                <Link
                                    :href="item.href"
                                    :aria-current="
                                        isActive(item.href) ? 'page' : undefined
                                    "
                                    class="workspace-nav-link"
                                    :class="{
                                        'is-active': isActive(item.href),
                                    }"
                                    ><component
                                        :is="item.icon"
                                        :size="17"
                                        aria-hidden="true" /><span>{{
                                        item.title
                                    }}</span
                                    ><span
                                        v-if="isActive(item.href)"
                                        class="workspace-nav-current-mark"
                                        aria-hidden="true"
                                /></Link>
                            </li>
                        </ul>
                    </div>
                </section>
            </nav>
        </SidebarContent>
        <SidebarFooter class="workspace-sidebar-footer">
            <Link
                href="/"
                class="workspace-sidebar-portal"
                :aria-label="compact ? 'Portal publik' : undefined"
                :title="compact ? 'Portal publik' : undefined"
                ><ArrowUpRight :size="18" aria-hidden="true" /><span
                    v-if="!compact"
                    >Portal publik</span
                ></Link
            >
            <div class="workspace-sidebar-account"><NavUser /></div>
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
<style scoped>
:global(.workspace-sidebar) {
    --sidebar-background: #f8f9fd;
    --sidebar: #f8f9fd;
    --sidebar-foreground: #30364b;
    --sidebar-border: #e0e3ee;
    --sidebar-accent: #eee9f8;
    --sidebar-accent-foreground: #4e287c;
    --sidebar-primary: var(--primary);
    --sidebar-ring: var(--primary);
}
:global(.dark .workspace-sidebar) {
    --sidebar-background: #202439;
    --sidebar: #202439;
    --sidebar-foreground: #e8ecfa;
    --sidebar-border: #3b4157;
    --sidebar-accent: #35304e;
    --sidebar-accent-foreground: #eee5ff;
    --sidebar-primary: #d8baff;
    --sidebar-ring: #bd98f5;
}
:global(.workspace-sidebar > [data-sidebar='sidebar']) {
    border: 1px solid var(--sidebar-border);
    border-radius: 16px;
    overflow: hidden;
}

.workspace-sidebar-header {
    padding: 1.1rem 0.85rem 0.7rem;
    gap: 0;
}
.workspace-sidebar-brand-row {
    display: flex;
    align-items: center;
    gap: 0.35rem;
}
.workspace-sidebar-brand {
    display: flex;
    flex: 1;
    gap: 0.7rem;
    align-items: center;
    min-width: 0;
    border-radius: 10px;
}
.workspace-sidebar-logo {
    display: block;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    object-fit: contain;
    border-radius: 50%;
}
.workspace-sidebar-brand-copy {
    display: grid;
    min-width: 0;
    gap: 0.2rem;
}
.workspace-sidebar-brand-copy strong {
    font-size: 0.9rem;
    font-weight: 750;
    letter-spacing: -0.035em;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
}
.workspace-sidebar-brand-copy small {
    font-size: 0.64rem;
    opacity: 0.7;
    white-space: nowrap;
}
.workspace-sidebar-section-label {
    display: flex;
    justify-content: space-between;
    gap: 0.5rem;
    margin-top: 1.7rem;
    padding-inline: 0.35rem;
    color: var(--sidebar-foreground);
    opacity: 0.75;
    font-size: 0.65rem;
}
.workspace-sidebar-section-label > span:first-child {
    font-weight: 650;
}
.workspace-sidebar-content {
    gap: 0;
    padding: 0 0.65rem 1rem;
    scrollbar-width: thin;
}
.workspace-sidebar-nav {
    display: grid;
    gap: 0.3rem;
}
.workspace-nav-group {
    min-width: 0;
    border: 1px solid transparent;
    border-radius: 12px;
}
.workspace-nav-group.is-expanded {
    border-color: var(--sidebar-border);
    background: color-mix(in srgb, var(--sidebar-accent) 35%, transparent);
}
.workspace-nav-trigger {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    width: 100%;
    min-height: 64px;
    padding: 0.65rem;
    text-align: left;
    border-radius: 11px;
}
.workspace-nav-trigger:hover {
    background: var(--sidebar-accent);
}
.workspace-nav-group-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 32px;
    height: 32px;
    color: var(--sidebar-foreground);
    opacity: 0.75;
}
.workspace-nav-group-copy {
    display: grid;
    gap: 0.2rem;
    flex: 1;
    min-width: 0;
}
.workspace-nav-group-copy strong {
    font-size: 0.8rem;
    font-weight: 600;
    line-height: 1.4;
}
.workspace-nav-group-copy small {
    font-size: 0.64rem;
    opacity: 0.75;
    line-height: 1.5;
}
.workspace-nav-chevron {
    opacity: 0.5;
    flex-shrink: 0;
    transition: transform 160ms ease;
}
.is-expanded .workspace-nav-chevron {
    transform: rotate(180deg);
}
.is-current > .workspace-nav-trigger .workspace-nav-group-icon {
    color: var(--sidebar-primary);
    opacity: 1;
    background: var(--sidebar-accent);
    border-radius: 9px;
}
.is-current > .workspace-nav-trigger .workspace-nav-group-copy strong {
    color: var(--sidebar-primary);
}
.workspace-nav-panel {
    padding: 0 0.5rem 0.55rem 0.8rem;
}
.workspace-nav-panel ul {
    display: grid;
    gap: 0.25rem;
    padding-left: 0.65rem;
    margin-left: 0.75rem;
    border-left: 1px solid var(--sidebar-border);
}
.workspace-nav-link {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    min-height: 42px;
    padding: 0.6rem 0.7rem;
    border-radius: 8px;
    font-size: 0.75rem;
    line-height: 1.5;
}
.workspace-nav-link > svg {
    flex-shrink: 0;
    opacity: 0.65;
}
.workspace-nav-link > span:first-of-type {
    flex: 1;
}
.workspace-nav-link:hover {
    background: var(--sidebar-accent);
}
.workspace-nav-link.is-active {
    background: var(--sidebar-accent);
    color: var(--sidebar-accent-foreground);
    font-weight: 650;
}
.workspace-nav-current-mark {
    width: 4px;
    height: 16px;
    border-radius: 2px;
    background: var(--sidebar-primary);
    flex-shrink: 0;
}
.workspace-sidebar-footer {
    padding: 0.7rem 0.85rem;
    gap: 0.7rem;
    border-top: 1px solid var(--sidebar-border);
}
.workspace-sidebar-portal {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    min-height: 40px;
    padding: 0.6rem;
    border-radius: 9px;
    font-size: 0.75rem;
    opacity: 0.75;
}
.workspace-sidebar-portal:hover {
    background: var(--sidebar-accent);
    opacity: 1;
}
.workspace-sidebar-account {
    border: 1px solid var(--sidebar-border);
    border-radius: 12px;
    padding: 0.2rem;
}
.workspace-sidebar-brand:focus-visible,
.workspace-nav-trigger:focus-visible,
.workspace-nav-link:focus-visible,
.workspace-sidebar-portal:focus-visible {
    outline: 2px solid var(--sidebar-ring);
    outline-offset: 2px;
}
.is-compact .workspace-nav-trigger {
    justify-content: center;
    min-height: 44px;
    padding: 0;
}
.is-compact .workspace-nav-group-icon {
    width: 30px;
    height: 34px;
}
:global(.workspace-sidebar-compact .workspace-sidebar-header) {
    padding: 0.5rem 0.25rem;
}
:global(.workspace-sidebar-compact .workspace-sidebar-logo) {
    width: 32px;
    height: 32px;
}
:global(.workspace-sidebar-compact .workspace-sidebar-content) {
    padding: 0 0.2rem;
}
:global(.workspace-sidebar-compact .workspace-sidebar-footer) {
    padding: 0.5rem 0.25rem;
}
:global(.workspace-sidebar-compact .workspace-sidebar-portal) {
    justify-content: center;
    padding: 0.5rem 0;
}
:global(.workspace-sidebar-compact .workspace-sidebar-account) {
    border: 0;
    padding: 0;
}
@media (prefers-reduced-motion: reduce) {
    .workspace-nav-chevron {
        transition: none;
    }
}
@media (max-width: 767px) {
    .workspace-sidebar-header {
        padding-top: 0.9rem;
    }
    .workspace-sidebar-section-label {
        margin-top: 1rem;
    }
    .workspace-nav-trigger {
        min-height: 60px;
    }
}
</style>
