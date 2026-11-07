<script lang="ts" setup>
import type { ToasterProps } from "vue-sonner"
import { CircleCheckIcon, InfoIcon, Loader2Icon, OctagonXIcon, TriangleAlertIcon, XIcon } from "@lucide/vue"
import { Toaster as Sonner } from "vue-sonner"
import { cn } from "@/lib/utils"

import 'vue-sonner/style.css';

const props = withDefaults(defineProps<ToasterProps>(), {
  position: 'top-right',
  richColors: true,
  closeButton: true,
  duration: 5000,
  expand: true,
  visibleToasts: 3,
})
</script>

<template>
  <Sonner
    :class="cn('toaster group', props.class)"
    :style="{
      '--normal-bg': 'var(--popover)',
      '--normal-text': 'var(--popover-foreground)',
      '--normal-border': 'var(--border)',
      '--border-radius': 'var(--radius)',
    }"
    v-bind="props"
  >
    <template #success-icon>
      <CircleCheckIcon class="size-4" />
    </template>
    <template #info-icon>
      <InfoIcon class="size-4" />
    </template>
    <template #warning-icon>
      <TriangleAlertIcon class="size-4" />
    </template>
    <template #error-icon>
      <OctagonXIcon class="size-4" />
    </template>
    <template #loading-icon>
      <div>
        <Loader2Icon class="size-4 animate-spin" />
      </div>
    </template>
    <template #close-icon>
      <XIcon class="size-4" />
    </template>
  </Sonner>
</template>

<style>
.toaster [data-sonner-toast][data-styled='true'] {
  --y: translateY(calc(var(--lift) * var(--offset, 0px)));
  padding: 18px 48px 18px 20px;
  gap: 14px;
  border-radius: 20px;
  border: 1px solid var(--toast-border, var(--border));
  background: var(--toast-bg, var(--popover));
  color: var(--toast-text, var(--popover-foreground));
  box-shadow: 0 10px 28px var(--shadow-soft);
  transition: translate 360ms cubic-bezier(.22, 1, .36, 1), opacity 300ms ease,
    transform 360ms cubic-bezier(.22, 1, .36, 1), height 300ms ease;
  translate: calc(100% + 32px) 0;
  opacity: 0;
}
.toaster [data-sonner-toast][data-mounted='true'] {
  translate: 0 0;
  opacity: 1;
}
.toaster [data-sonner-toast][data-removed='true'] {
  translate: calc(100% + 32px) 0;
  opacity: 0;
}
.toaster [data-sonner-toast][data-removed='true'][data-swipe-out='false'] {
  --y: translateY(calc(var(--lift) * var(--offset)));
}
.toaster [data-sonner-toast][data-type='success'] {
  --toast-bg: var(--success-surface); --toast-border: var(--success-border); --toast-text: var(--success-foreground);
}
.toaster [data-sonner-toast][data-type='warning'] {
  --toast-bg: var(--warning-surface); --toast-border: var(--warning-border); --toast-text: var(--warning-foreground);
}
.toaster [data-sonner-toast][data-type='info'] {
  --toast-bg: var(--info-surface); --toast-border: var(--info-border); --toast-text: var(--info-foreground);
}
.toaster [data-sonner-toast][data-type='error'] {
  --toast-bg: var(--destructive-surface); --toast-border: var(--destructive-border); --toast-text: var(--destructive-foreground);
}
.toaster [data-sonner-toast] [data-title] { font-weight: 650; line-height: 1.45; }
.toaster [data-sonner-toast] [data-description] { color: inherit; opacity: .88; line-height: 1.5; }
.toaster [data-sonner-toast] [data-icon] { width: 28px; height: 28px; }
.toaster [data-sonner-toast] [data-icon] svg { width: 28px; height: 28px; }
.toaster [data-sonner-toast][data-styled='true'] [data-close-button] {
  top: 50%; right: 12px; left: auto; bottom: auto;
  transform: translateY(-50%);
  width: 28px; height: 28px; border: 0; border-radius: 8px;
  background: transparent; color: inherit;
}
.toaster [data-sonner-toast][data-styled='true'] [data-close-button]:hover { background: var(--overlay); }
@media (prefers-reduced-motion: reduce) {
  .toaster [data-sonner-toast][data-styled='true'] { transition: none; translate: none; }
}
</style>
