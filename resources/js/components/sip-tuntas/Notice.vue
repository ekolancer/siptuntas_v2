<script setup lang="ts">
withDefaults(
    defineProps<{
        tone?: 'neutral' | 'success' | 'danger';
        role?: 'status' | 'alert';
    }>(),
    {
        tone: 'neutral',
        role: 'status',
    },
);
</script>

<template>
    <div
        class="sip-tuntas-notice"
        :class="tone === 'neutral' ? undefined : tone"
        :role="role"
    >
        <slot />
    </div>
</template>
