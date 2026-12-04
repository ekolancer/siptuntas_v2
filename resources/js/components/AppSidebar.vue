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
    ChevronDown,
    Compass,
    BriefcaseBusiness,
    KeyRound,
    Phone,
} from '@lucide/vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    useSidebar,
} from '@/components/ui/sidebar';
import CommandPalette from '@/components/CommandPalette.vue';
import { useAccess } from '@/composables/useAccess';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';
const { can } = useAccess();
const page = usePage();
const { isCurrentUrl, currentUrl } = useCurrentUrl();
const { state, isMobile, openMobile, setOpen } = useSidebar();
const compact = computed(() => !isMobile.value && state.value === 'collapsed');
const clinicPhone = '081231231231';
const expandedGroup = ref<string | null>(null);
watch(openMobile, (value) => {
    if (value) expandedGroup.value = null;
});
function toggleGroup(id: string) {
    if (compact.value) {
        setOpen(true);
        expandedGroup.value = id;
        return;
    }
    expandedGroup.value = expandedGroup.value === id ? null : id;
}
function isActive(href: NavItem['href']) {
    const path = String(href);
    if (path.startsWith('/laporan?source=')) {
        const source = new URL(path, 'http://localhost').searchParams.get(
            'source',
        );
        const current = new URL(page.url, 'http://localhost');
        const pageProps = page.props as Record<string, any>;
        const activeSource =
            current.searchParams.get('source') ||
            pageProps.filters?.source ||
            pageProps.report?.source ||
            pageProps.finding?.report?.source ||
            pageProps.reports?.data?.[0]?.source;
        return (
            source === activeSource &&
            (current.pathname.startsWith('/laporan') ||
                current.pathname.startsWith('/temuan/'))
        );
    }
    if (path === '/laporan')
        return (
            currentUrl.value.startsWith('/laporan') ||
            currentUrl.value.startsWith('/temuan/')
        );
    return isCurrentUrl(href);
}
const dashboardEntry = {
    title: 'Dashboard',
    href: '/dasbor',
    icon: LayoutGrid,
    permission: '',
};
const entries = [
    {
        title: 'APIP',
        href: '/laporan?source=APIP',
        icon: FileText,
        permission: 'reports.view',
    },
    {
        title: 'BPK',
        href: '/laporan?source=BPK',
        icon: FileText,
        permission: 'reports.view',
    },
    {
        title: 'BPKP',
        href: '/laporan?source=BPKP',
        icon: FileText,
        permission: 'reports.view',
    },
    {
        title: 'Unit Kerja / Organisasi',
        href: '/administrasi/organizations',
        icon: Building2,
        permission: 'organizational_units.view',
    },
    {
        title: 'Akun Pengguna',
        href: '/administrasi/users',
        icon: Users,
        permission: 'users.view',
    },
    {
        title: 'Tim Verifikator',
        href: '/administrasi/tim-verif',
        icon: Users,
        permission: 'verifier_teams.view',
    },
    {
        title: 'Role dan Permission',
        href: '/administrasi/roles',
        icon: ShieldCheck,
        permission: 'roles.view',
    },
    {
        title: 'Audit Aktivitas',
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
        title: 'Log Operasional',
        href: '/operasional/log',
        icon: FileText,
        permission: 'system_logs.view',
    },
];
const navigationGroups = [
    {
        id: 'oversight',
        label: 'Pengawasan Audit',
        description: 'Laporan dan temuan menurut sumber',
        icon: Compass,
        paths: [
            '/laporan?source=APIP',
            '/laporan?source=BPK',
            '/laporan?source=BPKP',
        ],
    },
    {
        id: 'organization',
        label: 'Organisasi',
        description: 'Unit kerja',
        icon: BriefcaseBusiness,
        paths: ['/administrasi/organizations', '/administrasi/tim-verif'],
    },
    {
        id: 'access',
        label: 'Akun & Kewenangan',
        description: 'Pengguna, Role, dan Permission',
        icon: KeyRound,
        paths: ['/administrasi/users', '/administrasi/roles'],
    },
    {
        id: 'operations',
        label: 'Operasional & Audit',
        description: 'Monitoring dan Jejak Aktivitas',
        icon: Activity,
        paths: ['/operasional', '/operasional/audit', '/operasional/log'],
    },
];
const visibleNavigationGroups = computed(() => {
    const available: NavItem[] = entries.filter(
        (entry) => !entry.permission || can(entry.permission),
    );
    return navigationGroups
        .map((group) => ({
            ...group,
            items: group.paths.flatMap((path) =>
                available.filter((item) => item.href === path),
            ),
        }))
        .filter((group) => group.items.length);
});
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
                        ><strong>{{
                            page.props.name ?? 'SIP-TUNTAS'
                        }}</strong></span
                    >
                </Link>
            </div>
            <div
                class="workspace-sidebar-search"
                :class="{ 'is-compact': compact }"
            >
                <CommandPalette />
            </div>
            <div v-if="!compact" class="workspace-sidebar-section-label">
                <span>Ruang kerja</span>
            </div>
        </SidebarHeader>
        <SidebarContent class="workspace-sidebar-content">
            <nav
                aria-label="Navigasi utama"
                class="workspace-sidebar-nav"
                :class="{ 'is-compact': compact }"
            >
                <Link
                    :href="dashboardEntry.href"
                    :aria-current="
                        isActive(dashboardEntry.href) ? 'page' : undefined
                    "
                    :aria-label="compact ? dashboardEntry.title : undefined"
                    :title="compact ? dashboardEntry.title : undefined"
                    class="workspace-nav-trigger workspace-nav-direct"
                    :class="{ 'is-active': isActive(dashboardEntry.href) }"
                    @click="expandedGroup = null"
                >
                    <span class="workspace-nav-group-icon">
                        <component
                            :is="dashboardEntry.icon"
                            :size="19"
                            aria-hidden="true"
                        />
                    </span>
                    <span v-if="!compact" class="workspace-nav-group-copy"
                        ><strong>{{ dashboardEntry.title }}</strong></span
                    >
                </Link>
                <section
                    v-for="group in visibleNavigationGroups"
                    :key="group.id"
                    class="workspace-nav-group"
                    :class="{
                        'is-current': group.items.some((item) =>
                            isActive(item.href),
                        ),
                        'is-expanded': expandedGroup === group.id && !compact,
                    }"
                >
                    <button
                        :id="'workspace-nav-trigger-' + group.id"
                        type="button"
                        class="workspace-nav-trigger"
                        :aria-expanded="expandedGroup === group.id && !compact"
                        :aria-controls="'workspace-nav-panel-' + group.id"
                        :aria-label="compact ? group.label : undefined"
                        :title="compact ? group.label : undefined"
                        @click="toggleGroup(group.id)"
                    >
                        <span class="workspace-nav-group-icon">
                            <component
                                :is="group.icon"
                                :size="19"
                                aria-hidden="true"
                            />
                        </span>
                        <span v-if="!compact" class="workspace-nav-group-copy"
                            ><strong>{{ group.label }}</strong>
                            <!-- <small>{{ group.description }}</small> -->
                        </span>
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
                    <Transition name="workspace-nav-panel">
                        <div
                            v-if="expandedGroup === group.id && !compact"
                            :id="'workspace-nav-panel-' + group.id"
                            role="region"
                            :aria-labelledby="
                                'workspace-nav-trigger-' + group.id
                            "
                            class="workspace-nav-panel"
                        >
                            <div class="workspace-nav-panel-inner">
                                <ul>
                                    <li
                                        v-for="item in group.items"
                                        :key="item.title"
                                    >
                                        <Link
                                            :href="item.href"
                                            :aria-current="
                                                isActive(item.href)
                                                    ? 'page'
                                                    : undefined
                                            "
                                            class="workspace-nav-link"
                                            :class="{
                                                'is-active': isActive(
                                                    item.href,
                                                ),
                                            }"
                                        >
                                            <component
                                                :is="item.icon"
                                                :size="17"
                                                aria-hidden="true"
                                            />
                                            <span>{{ item.title }}</span>
                                        </Link>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </Transition>
                </section>
            </nav>
        </SidebarContent>
        <div
            class="workspace-sidebar-sticky-note"
            :class="{ 'is-compact': compact }"
        >
            <aside
                v-if="!compact"
                class="workspace-sidebar-note"
                aria-labelledby="sidebar-clinic-title"
            >
                <div class="workspace-sidebar-note-copy">
                    <h2
                        id="sidebar-clinic-title"
                        class="workspace-sidebar-note-title"
                    >
                        Klinik Katalis
                    </h2>
                    <p>Layanan konsultasi tindak lanjut hasil audit.</p>
                </div>
                <a
                    class="workspace-sidebar-note-phone"
                    :href="'tel:' + clinicPhone"
                >
                    <Phone :size="16" aria-hidden="true" />
                    <span>
                        <strong>Hubungi</strong>
                        <span class="workspace-sidebar-note-number">{{
                            clinicPhone
                        }}</span>
                    </span>
                </a>
            </aside>
            <a
                v-else
                class="workspace-sidebar-note-shortcut"
                :href="'tel:' + clinicPhone"
                :aria-label="'Telepon Klinik Katalis di ' + clinicPhone"
                :title="'Klinik Katalis · ' + clinicPhone"
            >
                <Phone :size="17" aria-hidden="true" />
            </a>
        </div>
        <SidebarFooter class="workspace-sidebar-footer">
            <div class="workspace-sidebar-account">
                <NavUser />
            </div>
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
<style scoped>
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
    color: var(--brand-accent);
    -webkit-text-stroke: 0.25px var(--primary-foreground);
    font-size: 1.35rem;
    font-weight: 750;
    letter-spacing: -0.035em;
    white-space: nowrap;
}

.workspace-sidebar-brand-copy small {
    font-size: 0.75rem;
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
    font-size: 0.75rem;
}

.workspace-sidebar-section-label > span:first-child {
    font-weight: 650;
}

.workspace-sidebar-content {
    gap: 0;
    padding: 0.55rem 0.65rem 1rem;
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
    background: var(--sidebar-accent);
}

.workspace-nav-trigger {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    width: 100%;
    min-height: 48px;
    padding: 0.25rem 0.45rem;
    text-align: left;
    border-radius: 11px;
}

.workspace-nav-direct {
    min-height: 48px;
    padding: 0.25rem 0.45rem;
}

.workspace-nav-trigger:hover {
    background: color-mix(in srgb, var(--sidebar-accent) 58%, transparent);
}

.workspace-nav-group-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 30px;
    height: 30px;
    color: var(--sidebar-foreground);
    opacity: 0.75;
}

.workspace-nav-group-copy {
    display: grid;
    gap: 0.2rem;
    flex: 1;
    min-width: 0;
    max-width: 100%;
}

.workspace-nav-group-copy strong {
    font-size: 0.8125rem;
    font-weight: 600;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.workspace-nav-group-copy small {
    font-size: 0.75rem;
    opacity: 0.75;
    line-height: 1.35;
    overflow-wrap: anywhere;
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

.workspace-nav-direct.is-active {
    background: var(--brand-accent);
    color: var(--inverse-foreground);
}

.workspace-nav-direct.is-active .workspace-nav-group-icon {
    color: var(--inverse-foreground);
    opacity: 1;
    background: var(--sidebar-accent);
    border-radius: 9px;
}

.workspace-nav-direct.is-active .workspace-nav-group-copy strong {
    color: var(--inverse-foreground);
}

.workspace-nav-panel {
    display: grid;
    grid-template-rows: 1fr;
    opacity: 1;
    transform: translateY(0);
}

.workspace-nav-panel-enter-active,
.workspace-nav-panel-leave-active {
    overflow: hidden;
    transition:
        grid-template-rows 220ms cubic-bezier(0.2, 0.7, 0.2, 1),
        opacity 180ms ease,
        transform 220ms ease;
}

.workspace-nav-panel-enter-from,
.workspace-nav-panel-leave-to {
    grid-template-rows: 0fr;
    opacity: 0;
    transform: translateY(-5px);
}

.workspace-nav-panel-inner {
    min-height: 0;
    overflow: hidden;
    padding: 0 0.25rem 0.55rem 0.5rem;
}

.workspace-nav-panel ul {
    display: grid;
    gap: 0.25rem;
    padding-left: 0.45rem;
    margin-left: 0.5rem;
    border-left: 1px solid var(--sidebar-border);
}

.workspace-nav-link {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    min-height: 42px;
    padding: 0.5rem 0.45rem;
    border-radius: 8px;
    font-size: 0.75rem;
    line-height: 1.35;
    white-space: nowrap;
}

.workspace-nav-link > svg {
    display: grid;
    width: 30px;
    height: 30px;
    padding: 6px;
    flex-shrink: 0;
    border-radius: 9px;
    opacity: 0.65;
}

.workspace-nav-link > span:first-of-type {
    flex: 1;
}

.workspace-nav-link:hover {
    background: color-mix(in srgb, var(--sidebar-accent) 58%, transparent);
}

.workspace-nav-link.is-active {
    background: var(--brand-accent);
    color: var(--inverse-foreground);
    font-weight: 650;
}

.workspace-nav-link.is-active > svg {
    color: var(--inverse-foreground);
    opacity: 1;
    background: color-mix(in srgb, var(--inverse-foreground) 24%, transparent);
}

.workspace-sidebar-footer {
    padding: 0.7rem 0.85rem;
    gap: 0.85rem;
    border-top: 1px solid var(--sidebar-border);
}

.workspace-sidebar-sticky-note {
    flex: none;
    padding: 0.65rem 0.85rem 1rem;
}

.workspace-sidebar-search {
    margin-top: 1rem;
}

.workspace-sidebar-search :deep(button) {
    width: 100%;
    min-height: 44px;
    justify-content: flex-start;
    border-color: color-mix(
        in srgb,
        var(--sidebar-foreground) 22%,
        transparent
    );
    background: color-mix(in srgb, var(--sidebar-foreground) 7%, transparent);
    color: var(--sidebar-foreground);
    box-shadow: 0 1px 2px color-mix(in srgb, var(--inverse) 18%, transparent);
    text-align: left;
}

.workspace-sidebar-search :deep(button:hover) {
    background: color-mix(in srgb, var(--sidebar-accent) 58%, transparent);
    color: var(--sidebar-foreground);
}

.workspace-sidebar-search :deep(button:focus-visible) {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}

.workspace-sidebar-note {
    display: grid;
    gap: 0.625rem;
    padding: 0.75rem;
    border: 1px solid var(--sidebar-border);
    border-radius: var(--radius-lg);
    background: color-mix(in srgb, var(--sidebar-foreground) 7%, transparent);
    color: var(--sidebar-foreground);
    overflow-wrap: anywhere;
}

.workspace-sidebar-note-copy {
    display: grid;
    gap: 0.1875rem;
}

.workspace-sidebar-note-title {
    font-size: 0.875rem;
    font-weight: 700;
    line-height: 1.3;
}

.workspace-sidebar-note p {
    color: var(--inverse-muted);
    font-size: 0.75rem;
    line-height: 1.45;
}

.workspace-sidebar-note-phone {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    min-height: 44px;
    padding: 0.375rem 0.625rem;
    border-radius: var(--radius-md);
    background: var(--primary-light);
    color: var(--primary-foreground);
    font-size: 0.75rem;
    line-height: 1.3;
}

.workspace-sidebar-note-phone > svg {
    flex: none;
    color: var(--sidebar-primary-foreground);
}

.workspace-sidebar-note-phone > span {
    display: grid;
    min-width: 0;
    gap: 0.125rem;
    color: var(--sidebar-primary-foreground);
}

.workspace-sidebar-note-phone strong {
    font-weight: 700;
}

.workspace-sidebar-note-number {
    font-variant-numeric: tabular-nums;
}

.workspace-sidebar-note-phone:focus-visible,
.workspace-sidebar-note-shortcut:focus-visible {
    outline: 2px solid var(--sidebar-ring);
    outline-offset: 2px;
}

.workspace-sidebar-sticky-note.is-compact {
    display: grid;
    justify-content: center;
    padding-inline: 0;
}

.workspace-sidebar-note-shortcut {
    display: grid;
    width: 44px;
    height: 44px;
    place-items: center;
    border-radius: 11px;
    background: var(--primary-light);
    color: var(--primary-foreground);
}

.workspace-sidebar-note-phone:hover,
.workspace-sidebar-note-shortcut:hover {
    background: color-mix(
        in srgb,
        var(--primary-light) 88%,
        var(--sidebar-background)
    );
}

.workspace-sidebar-account {
    border: 1px solid var(--sidebar-border);
    border-radius: 12px;
    padding: 0.2rem;
}

.workspace-sidebar-brand:focus-visible,
.workspace-nav-trigger:focus-visible,
.workspace-nav-link:focus-visible,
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
    display: flex;
    align-items: center;
    padding: 0.5rem 0;
}

:global(.workspace-sidebar-compact .workspace-sidebar-search) {
    display: grid;
    place-items: center;
    margin: 0.4rem 0 1.1rem;
}

:global(.workspace-sidebar-compact .workspace-sidebar-search button) {
    width: 42px;
    min-width: 42px;
    height: 42px;
    min-height: 42px;
    padding: 0;
    justify-content: center;
    border: 1px solid
        color-mix(in srgb, var(--sidebar-foreground) 22%, transparent);
    border-radius: 11px;
}

:global(.workspace-sidebar-compact .workspace-sidebar-search button kbd) {
    display: none;
}

:global(.workspace-sidebar-compact .workspace-sidebar-brand-row) {
    justify-content: center;
    width: 100%;
    margin: 0.5rem 0 2rem;
}

:global(.workspace-sidebar-compact .workspace-sidebar-brand) {
    flex: 0 0 100%;
    justify-content: center;
    width: 100%;
    gap: 0;
}

:global(.workspace-sidebar-compact .workspace-sidebar-logo) {
    margin-inline: 0;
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

:global(.workspace-sidebar-compact .workspace-sidebar-account) {
    border: 0;
    padding: 0;
}

:global(
    .workspace-sidebar-compact
        .workspace-sidebar-account
        [data-sidebar='menu-item']
) {
    display: flex;
    justify-content: center;
}

:global(
    .workspace-sidebar-compact
        .workspace-sidebar-account
        [data-sidebar='menu-button']
) {
    display: flex;
    justify-content: center;
    width: 100%;
    min-width: 0;
    padding: 0;
}

:global(
    .workspace-sidebar-compact
        .workspace-sidebar-account
        [data-sidebar='menu-button']
        > [data-slot='avatar']
) {
    flex: 0 0 2rem;
    margin: 0;
}

:global(
    .workspace-sidebar-compact
        .workspace-sidebar-account
        [data-sidebar='menu-button']
        > .grid
),
:global(
    .workspace-sidebar-compact
        .workspace-sidebar-account
        [data-sidebar='menu-button']
        > svg
) {
    display: none;
}

@media (prefers-reduced-motion: reduce) {
    .workspace-nav-chevron {
        transition: none;
    }

    .workspace-nav-panel-enter-active,
    .workspace-nav-panel-leave-active {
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
