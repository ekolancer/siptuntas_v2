<script setup lang="ts">
import {
    TooltipArrow,
    TooltipContent,
    TooltipPortal,
    TooltipProvider,
    TooltipRoot,
    TooltipTrigger,
} from 'reka-ui';

withDefaults(defineProps<{ label: string; enabled?: boolean }>(), {
    enabled: true,
});
</script>

<template>
    <TooltipProvider
        v-if="enabled !== false"
        :delay-duration="240"
        :skip-delay-duration="100"
    >
        <TooltipRoot>
            <TooltipTrigger as-child><slot /></TooltipTrigger>
            <TooltipPortal>
                <TooltipContent
                    class="report-action-tooltip"
                    side="top"
                    :side-offset="8"
                    :collision-padding="12"
                >
                    {{ label }}
                    <TooltipArrow
                        class="report-action-tooltip-arrow"
                        :width="10"
                        :height="5"
                    />
                </TooltipContent>
            </TooltipPortal>
        </TooltipRoot>
    </TooltipProvider>
    <slot v-else />
</template>

<style>
.report-action-tooltip {
    z-index: 100;
    max-width: min(18rem, calc(100vw - 24px));
    border-radius: 0.5rem;
    background: var(--foreground);
    color: var(--background);
    padding: 0.45rem 0.65rem;
    font-size: 0.75rem;
    font-weight: 500;
    line-height: 1.4;
    text-align: center;
    transform-origin: var(--reka-tooltip-content-transform-origin);
    animation: report-tooltip-enter 150ms cubic-bezier(0.16, 1, 0.3, 1);
}
.report-action-tooltip[data-state='closed'] {
    animation: report-tooltip-exit 100ms ease-out;
}
.report-action-tooltip-arrow {
    fill: var(--foreground);
}
@keyframes report-tooltip-enter {
    from {
        opacity: 0;
        transform: translateY(3px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
@keyframes report-tooltip-exit {
    from {
        opacity: 1;
    }
    to {
        opacity: 0;
    }
}
@media (prefers-reduced-motion: reduce) {
    .report-action-tooltip {
        animation: none;
    }
}
</style>
