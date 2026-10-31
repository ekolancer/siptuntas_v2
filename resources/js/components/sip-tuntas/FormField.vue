<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    id: string;
    label: string;
    required?: boolean;
    hint?: string;
    error?: string;
}>();

const controlAttrs = computed(() => ({
    id: props.id,
    'aria-invalid': props.error ? (true as const) : undefined,
    'aria-describedby':
        [props.hint && `${props.id}-hint`, props.error && `${props.id}-error`]
            .filter(Boolean)
            .join(' ') || undefined,
}));
</script>

<template>
    <div class="sip-tuntas-field">
        <label :for="id">
            {{ label }}<span v-if="required" aria-hidden="true"> *</span>
        </label>
        <slot :control-attrs="controlAttrs" />
        <p v-if="hint" :id="`${id}-hint`" class="sip-tuntas-muted">
            {{ hint }}
        </p>
        <p v-if="error" :id="`${id}-error`" class="text-sm font-medium">
            <span class="sr-only">Kesalahan: </span>{{ error }}
        </p>
    </div>
</template>
