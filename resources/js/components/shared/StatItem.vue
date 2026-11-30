<script setup lang="ts">
defineProps<{ label: string; value: string | number }>();
</script>

<template>
    <div class="sip-tuntas-stat">
        <span class="sip-tuntas-muted">{{ label }}</span>
        <strong>{{ value }}</strong>
    </div>
</template>
