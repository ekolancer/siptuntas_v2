<script setup lang="ts">
import FileUpload from './FileUpload.vue';
import { Input } from '@/components/ui/input';
import { Checkbox } from '@/components/ui/checkbox';
import { computed, useAttrs } from 'vue';
const props = defineProps<{ type?: string }>();
defineOptions({ inheritAttrs: false });
const model = defineModel<any>();
const attrs = useAttrs();
const checked = computed({
    get: () => Array.isArray(model.value) ? model.value.includes(attrs.value) : Boolean(model.value),
    set: (value: boolean) => { model.value = Array.isArray(model.value) ? value ? [...model.value, attrs.value] : model.value.filter((item: unknown) => item !== attrs.value) : value; },
});
</script>

<template>
    <Checkbox v-if="props.type === 'checkbox'" v-model="checked" v-bind="$attrs" />
    <FileUpload v-else-if="props.type === 'file'" v-bind="$attrs" />
    <Input v-else v-model="model" v-bind="$attrs" :type="props.type ?? 'text'" />
</template>
