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
  box-shadow: 0 10px 28px rgb(20 30 50 / 10%);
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
  --toast-bg: #e6f6ec; --toast-border: #a9d9ba; --toast-text: #176439;
}
.toaster [data-sonner-toast][data-type='warning'] {
  --toast-bg: #fff4d6; --toast-border: #e8cf85; --toast-text: #70520a;
}
.toaster [data-sonner-toast][data-type='info'] {
  --toast-bg: #e8efff; --toast-border: #b6c9f2; --toast-text: #294f9b;
}
.toaster [data-sonner-toast][data-type='error'] {
  --toast-bg: #fcebe6; --toast-border: #edbaac; --toast-text: #9c3026;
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
.toaster [data-sonner-toast][data-styled='true'] [data-close-button]:hover { background: rgb(0 0 0 / 6%); }
.dark .toaster [data-sonner-toast][data-type='success'] { --toast-bg: #173b2c; --toast-border: #326b4c; --toast-text: #c2efd0; }
.dark .toaster [data-sonner-toast][data-type='warning'] { --toast-bg: #40341b; --toast-border: #786235; --toast-text: #ffe3a0; }
.dark .toaster [data-sonner-toast][data-type='info'] { --toast-bg: #223353; --toast-border: #415e91; --toast-text: #d4e2ff; }
.dark .toaster [data-sonner-toast][data-type='error'] { --toast-bg: #472923; --toast-border: #8d4a40; --toast-text: #ffd8cf; }
@media (prefers-reduced-motion: reduce) {
  .toaster [data-sonner-toast][data-styled='true'] { transition: none; translate: none; }
}
</style>
