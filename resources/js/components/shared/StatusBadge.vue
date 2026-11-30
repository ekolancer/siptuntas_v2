<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';

const props = defineProps<{ status: string; label?: string }>();
const variant = computed(() => {
    if (['SS', 'closed', 'succeeded', 'ok'].includes(props.status))
        return 'default';
    if (['BSS', 'pending', 'warning'].includes(props.status))
        return 'secondary';
    if (['failed', 'denied', 'danger'].includes(props.status))
        return 'destructive';
    return 'outline';
});
</script>

<template>
    <Badge :variant="variant" class="sip-tuntas-badge" :data-status="status">
        {{ label ?? status }}
    </Badge>
</template>
