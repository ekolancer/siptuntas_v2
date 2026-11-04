<script setup lang="ts">
import { computed } from 'vue';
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
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useAccess } from '@/composables/useAccess';
import type { NavItem } from '@/types';
const { can } = useAccess();
const page = usePage();
const modernMobile = computed(
    () =>
        page.component !== 'Dashboard' &&
        !page.component.startsWith('Reports/') &&
        !page.component.startsWith('Findings/'),
);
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
    { label: 'Ringkasan', paths: ['/dasbor'] },
    { label: 'Pengawasan', paths: ['/laporan'] },
    {
        label: 'Data master',
        paths: [
            '/administrasi/organizations',
            '/administrasi/employees',
            '/administrasi/trainings',
        ],
    },
    {
        label: 'Konten dan persuratan',
        paths: [
            '/konten/news',
            '/konten/documents',
            '/konten/correspondence',
            '/konten/dispositions',
        ],
    },
    {
        label: 'Administrasi sistem',
        paths: [
            '/administrasi/users',
            '/administrasi/roles',
            '/operasional/audit',
            '/operasional',
            '/operasional/log',
            '/pengaturan/aplikasi',
        ],
    },
];
const visibleNavigationGroups = computed(() => {
    const available: NavItem[] = entries.filter(
        (e) => !e.permission || can(e.permission),
    );
    if (settingsPermissions.some((permission) => can(permission))) {
        available.push({
            title: 'Pengaturan aplikasi',
            href: '/pengaturan/aplikasi',
            icon: Settings,
        });
    }
    return navigationGroups
        .map((group) => ({
            label: group.label,
            items: available.filter((item) =>
                group.paths.includes(item.href as string),
            ),
        }))
        .filter((group) => group.items.length > 0);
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
    <Sidebar :modern-mobile="modernMobile" collapsible="icon" variant="inset"
        ><SidebarHeader
            ><SidebarMenu
                ><SidebarMenuItem
                    ><SidebarMenuButton size="lg" as-child
                        ><Link href="/dasbor"
                            ><AppLogo /></Link></SidebarMenuButton></SidebarMenuItem></SidebarMenu></SidebarHeader
        ><SidebarContent
            ><NavMain
                v-for="group in visibleNavigationGroups"
                :key="group.label"
                :label="group.label"
                :items="group.items" /></SidebarContent
        ><SidebarFooter
            ><SidebarMenu
                ><SidebarMenuItem
                    ><SidebarMenuButton as-child
                        ><Link href="/"
                            ><BookOpen /><span>Portal publik</span></Link
                        ></SidebarMenuButton
                    ></SidebarMenuItem
                ></SidebarMenu
            ><NavUser /></SidebarFooter></Sidebar
    ><slot />
</template>
