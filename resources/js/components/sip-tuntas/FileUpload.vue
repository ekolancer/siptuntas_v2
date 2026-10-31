<script setup lang="ts">
import { ref } from 'vue';
import ActionButton from './ActionButton.vue';
defineOptions({ inheritAttrs: false });
const input = ref<HTMLInputElement>();
const names = ref<string[]>([]);
const emit = defineEmits<{ change: [event: Event] }>();
function change(event: Event) {
    names.value = Array.from((event.target as HTMLInputElement).files ?? []).map(file => file.name);
    emit('change', event);
}
</script>
<template>
    <div class="space-y-2">
        <input ref="input" v-bind="$attrs" type="file" class="sr-only" tabindex="-1" @change="change" />
        <ActionButton type="button" :disabled="Boolean($attrs.disabled)" @click="input?.click()">Pilih berkas</ActionButton>
        <p class="text-sm text-muted-foreground" aria-live="polite">{{ names.length ? names.join(', ') : 'Belum ada berkas dipilih' }}</p>
    </div>
</template>
