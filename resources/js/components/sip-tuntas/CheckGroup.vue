<script setup lang="ts">
defineProps<{ legend: string; error?: string; errorId?: string }>();
</script>

<template>
    <fieldset :aria-describedby="error ? errorId : undefined">
        <legend class="sip-tuntas-label">{{ legend }}</legend>
        <slot />
        <p v-if="error" :id="errorId" class="text-sm font-medium">
            <span class="sr-only">Kesalahan: </span>{{ error }}
        </p>
    </fieldset>
</template>
