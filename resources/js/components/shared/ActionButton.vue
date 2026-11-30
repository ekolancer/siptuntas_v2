<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

const props = withDefaults(
    defineProps<{
        variant?: 'primary' | 'secondary' | 'danger';
        asChild?: boolean;
    }>(),
    { variant: 'primary', asChild: false },
);

const uiVariant = computed(() => {
    if (props.variant === 'secondary') return 'outline';
    if (props.variant === 'danger') return 'destructive';
    return 'default';
});
</script>

<template>
    <Button
        :variant="uiVariant"
        :as-child="asChild"
        class="sip-tuntas-button"
        :class="{
            secondary: variant === 'secondary',
            danger: variant === 'danger',
        }"
    >
        <slot />
    </Button>
</template>
