<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
    surface?: boolean;
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
    surface: false,
});
</script>

<template>
    <header
        :class="[
            variant === 'small' ? '' : 'mb-8 space-y-0.5',
            surface && 'page-heading-card settings-heading-card',
        ]"
    >
        <h2
            :class="
                variant === 'small'
                    ? 'mb-0.5 text-base font-medium'
                    : 'text-xl font-semibold tracking-tight'
            "
        >
            {{ title }}
        </h2>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </header>
</template>
