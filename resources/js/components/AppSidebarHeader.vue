<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import NotificationBell from '@/components/NotificationBell.vue';
import SlaReminderDialog from '@/components/notifications/SlaReminderDialog.vue';
import { Button } from '@/components/ui/button';
import { ChartNoAxesCombined, Radio } from '@lucide/vue';
import { ref } from 'vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
const page = usePage();
const reminderPreview = ref<InstanceType<typeof SlaReminderDialog>>();
const sampleReminder = {
    critical_label: 'Kritis · sisa batas waktu penyelesaian < 10 hari',
    rows: [
        {
            eselon1: 'Deputi Bidang Logistik dan Peralatan',
            eselon2: 'Direktorat Optimasi Jaringan Logistik dan Peralatan',
            critical: 3,
            overdue: 2,
        },
        {
            eselon1: 'Direktorat Jenderal A',
            eselon2: 'Direktorat B',
            critical: 2,
            overdue: 1,
        },
        {
            eselon1: 'Direktorat Jenderal B',
            eselon2: 'Direktorat C',
            critical: 1,
            overdue: 0,
        },
    ],
    totals: { critical: 6, overdue: 3 },
};
</script>

<template>
    <header
        class="flex h-14 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <p
                class="workspace-topbar-description hidden min-w-0 truncate text-sm text-muted-foreground lg:block"
            >
                {{ page.props.siteDescription }}
            </p>
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>
        <div class="ml-auto flex shrink-0 items-center gap-2">
            <CommandPalette />
            <Button
                type="button"
                variant="ghost"
                size="icon"
                aria-label="Pratinjau pengingat SLA PIC"
                aria-haspopup="dialog"
                title="Pratinjau pengingat SLA PIC"
                @click="reminderPreview?.showModal()"
            >
                <Radio class="size-5" aria-hidden="true" />
            </Button>
            <Button variant="ghost" size="icon" as-child>
                <Link
                    href="/dasbor/rekapitulasi"
                    aria-label="Dashboard Rekapitulasi"
                    title="Dashboard Rekapitulasi"
                >
                    <ChartNoAxesCombined class="size-5" aria-hidden="true" />
                </Link>
            </Button>
            <NotificationBell />
            <SlaReminderDialog
                ref="reminderPreview"
                :summary="sampleReminder"
                preview
            />
        </div>
    </header>
</template>
