<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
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
const entries = [
    {
        title: 'Dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
        permission: '',
    },
    {
        title: 'Laporan dan temuan',
        href: '/reports',
        icon: FileText,
        permission: 'reports.view',
    },
    {
        title: 'Organisasi',
        href: '/admin/organizations',
        icon: Building2,
        permission: 'organizational_units.view',
    },
    {
        title: 'Pegawai',
        href: '/admin/employees',
        icon: Users,
        permission: 'employees.view',
    },
    {
        title: 'Diklat',
        href: '/admin/trainings',
        icon: GraduationCap,
        permission: 'trainings.view',
    },
    {
        title: 'Akun pengguna',
        href: '/admin/users',
        icon: Users,
        permission: 'users.view',
    },
    {
        title: 'Role dan permission',
        href: '/admin/roles',
        icon: ShieldCheck,
        permission: 'roles.view',
    },
    {
        title: 'Berita',
        href: '/content/news',
        icon: BookOpen,
        permission: 'news.view',
    },
    {
        title: 'Dokumen',
        href: '/content/documents',
        icon: FolderOpen,
        permission: 'documents.view',
    },
    {
        title: 'Persuratan',
        href: '/content/correspondence',
        icon: Mail,
        permission: 'correspondence.view',
    },
    {
        title: 'Disposisi surat',
        href: '/content/dispositions',
        icon: Mail,
        permission: 'correspondence.view',
    },
    {
        title: 'Audit aktivitas',
        href: '/operations/audit',
        icon: ShieldCheck,
        permission: 'audit_logs.view',
    },
    {
        title: 'Monitoring',
        href: '/operations',
        icon: Activity,
        permission: 'monitoring.view',
    },
    {
        title: 'Log operasional',
        href: '/operations/logs',
        icon: FileText,
        permission: 'system_logs.view',
    },
];
const navigationGroups = [
    { label: 'Ringkasan', paths: ['/dashboard'] },
    { label: 'Pengawasan', paths: ['/reports'] },
    { label: 'Data master', paths: ['/admin/organizations', '/admin/employees', '/admin/trainings'] },
    { label: 'Konten dan persuratan', paths: ['/content/news', '/content/documents', '/content/correspondence', '/content/dispositions'] },
    { label: 'Administrasi sistem', paths: ['/admin/users', '/admin/roles', '/operations/audit', '/operations', '/operations/logs', '/platform/settings'] },
];
const visibleNavigationGroups = computed(() => {
    const available: NavItem[] = entries.filter((e) => !e.permission || can(e.permission));
    if (settingsPermissions.some((permission) => can(permission))) {
        available.push({ title: 'Pengaturan aplikasi', href: '/platform/settings', icon: Settings });
    }
    return navigationGroups
        .map((group) => ({ label: group.label, items: available.filter((item) => group.paths.includes(item.href as string)) }))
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
    <Sidebar collapsible="icon" variant="inset"
        ><SidebarHeader
            ><SidebarMenu
                ><SidebarMenuItem
                    ><SidebarMenuButton size="lg" as-child
                        ><Link href="/dashboard"
                            ><AppLogo /></Link></SidebarMenuButton></SidebarMenuItem></SidebarMenu></SidebarHeader
        ><SidebarContent
            ><NavMain
                v-for="group in visibleNavigationGroups"
                :key="group.label"
                :label="group.label"
                :items="group.items"
            /></SidebarContent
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
