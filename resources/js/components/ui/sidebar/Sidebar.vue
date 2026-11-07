<script setup lang="ts">
import { X, Compass } from "@lucide/vue"
import type { SidebarProps } from "."
import { cn } from "@/lib/utils"
import { Sheet, SheetContent } from '@/components/ui/sheet'
import SheetDescription from '@/components/ui/sheet/SheetDescription.vue'
import SheetHeader from '@/components/ui/sheet/SheetHeader.vue'
import SheetTitle from '@/components/ui/sheet/SheetTitle.vue'
import { SIDEBAR_WIDTH_MOBILE, useSidebar } from "./utils"

defineOptions({
  inheritAttrs: false,
})

const props = withDefaults(defineProps<SidebarProps>(), {
  side: "left",
  variant: "sidebar",
  collapsible: "offcanvas",
})

const { isMobile, state, openMobile, setOpenMobile } = useSidebar()
</script>

<template>
  <div
    v-if="collapsible === 'none'"
    data-slot="sidebar"
    :class="cn('bg-sidebar text-sidebar-foreground flex h-full w-(--sidebar-width) flex-col', props.class)"
    v-bind="$attrs"
  >
    <slot />
  </div>

  <Sheet v-else-if="isMobile" :open="openMobile" v-bind="$attrs" @update:open="setOpenMobile">
    <SheetContent
      data-sidebar="sidebar"
      data-slot="sidebar"
      data-mobile="true"
      :side="side"
      :class="[props.class, { 'premium-surface workspace-mobile-navigation': modernMobile }]"
      class="bg-sidebar text-sidebar-foreground w-(--sidebar-width) p-0 [&>button]:hidden"
      :style="{
        '--sidebar-width': SIDEBAR_WIDTH_MOBILE,
      }"
    >
      <SheetHeader v-if="modernMobile" class="workspace-mobile-navigation-heading">
        <div><Compass :size="18" aria-hidden="true" /><SheetTitle>Navigasi ruang kerja</SheetTitle></div>
        <SheetDescription>Pilih halaman sesuai tugas dan akses Anda.</SheetDescription>
        <button type="button" aria-label="Tutup navigasi" @click="setOpenMobile(false)"><X :size="18" aria-hidden="true" /></button>
      </SheetHeader>
      <SheetHeader v-else class="sr-only">
        <SheetTitle>Sidebar</SheetTitle>
        <SheetDescription>Displays the mobile sidebar.</SheetDescription>
      </SheetHeader>
      <div class="flex h-full min-h-0 w-full flex-col" @click="modernMobile && ($event.target as HTMLElement).closest('a[href]') && setOpenMobile(false)">
        <slot />
      </div>
    </SheetContent>
  </Sheet>

  <div
    v-else
    class="group peer text-sidebar-foreground hidden md:block"
    data-slot="sidebar"
    :data-state="state"
    :data-collapsible="state === 'collapsed' ? collapsible : ''"
    :data-variant="variant"
    :data-side="side"
  >
    <!-- This is what handles the sidebar gap on desktop  -->
    <div
      :class="cn(
        'relative w-(--sidebar-width) bg-transparent transition-[width] duration-200 ease-linear',
        'group-data-[collapsible=offcanvas]:w-0',
        'group-data-[side=right]:rotate-180',
        variant === 'floating' || variant === 'inset'
          ? 'group-data-[collapsible=icon]:w-[calc(var(--sidebar-width-icon)+(--spacing(4)))]'
          : 'group-data-[collapsible=icon]:w-(--sidebar-width-icon)',
      )"
    />
    <div
      :class="cn(
        'fixed inset-y-0 z-10 hidden h-svh w-(--sidebar-width) transition-[left,right,width] duration-200 ease-linear md:flex',
        side === 'left'
          ? 'left-0 group-data-[collapsible=offcanvas]:left-[calc(var(--sidebar-width)*-1)]'
          : 'right-0 group-data-[collapsible=offcanvas]:right-[calc(var(--sidebar-width)*-1)]',
        // Adjust the padding for floating and inset variants.
        variant === 'floating' || variant === 'inset'
          ? 'p-2 group-data-[collapsible=icon]:w-[calc(var(--sidebar-width-icon)+(--spacing(4))+2px)]'
          : 'group-data-[collapsible=icon]:w-(--sidebar-width-icon) group-data-[side=left]:border-r group-data-[side=right]:border-l',
        props.class,
      )"
      v-bind="$attrs"
    >
      <div
        data-sidebar="sidebar"
        class="bg-sidebar group-data-[variant=floating]:border-sidebar-border flex h-full w-full flex-col group-data-[variant=floating]:rounded-lg group-data-[variant=floating]:border group-data-[variant=floating]:shadow-sm"
      >
        <slot />
      </div>
    </div>
  </div>
</template>

<style scoped>
:global(.workspace-mobile-navigation) { margin: 0.5rem; height: calc(100dvh - 1rem); max-width: calc(100vw - 1rem); width: 320px; border: 1px solid var(--sidebar-border); border-radius: 18px; background: var(--sidebar-background); color: var(--sidebar-foreground); gap: 0; overflow: hidden; box-shadow: 0 24px 80px var(--shadow-strong); }
.workspace-mobile-navigation-heading { position: relative; padding: 1.25rem 3.5rem 1.1rem 1.25rem; border-bottom: 1px solid var(--sidebar-border); background: var(--sidebar-background); gap: 0.55rem; }
.workspace-mobile-navigation-heading > div { display: flex; gap: 0.55rem; align-items: center; }
.workspace-mobile-navigation-heading > div > svg { color: var(--sidebar-primary); flex-shrink: 0; }
.workspace-mobile-navigation-heading :deep(h2) { color: var(--sidebar-foreground); font-size: 0.85rem; letter-spacing: -0.02em; }
.workspace-mobile-navigation-heading :deep(p) { color: var(--inverse-muted); font-size: 0.72rem; line-height: 1.6; }
.workspace-mobile-navigation-heading > button { position: absolute; right: 0.65rem; top: 0.65rem; display: grid; place-items: center; width: 40px; height: 40px; border: 1px solid var(--sidebar-border); border-radius: 10px; background: var(--sidebar-accent); color: var(--sidebar-foreground); }
.workspace-mobile-navigation-heading > button:focus-visible { outline: 2px solid var(--ring); outline-offset: 2px; }
@media (prefers-reduced-motion: reduce) { :global(.workspace-mobile-navigation) { animation: none; transition: none; } }
</style>
