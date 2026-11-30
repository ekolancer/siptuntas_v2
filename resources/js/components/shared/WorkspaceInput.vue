<script setup lang="ts">
import FormInput from '@/components/shared/FormInput.vue';
import WorkspaceDateInput from '@/components/shared/WorkspaceDateInput.vue';
import PasswordInput from '@/components/PasswordInput.vue';
defineOptions({ inheritAttrs: false });
const props = defineProps<{ type?: string }>();
const model = defineModel<any>();
</script>
<template>
    <WorkspaceDateInput
        v-if="props.type === 'date' || props.type === 'datetime-local'"
        v-model="model"
        v-bind="$attrs"
        :with-time="props.type === 'datetime-local'"
    />
    <PasswordInput
        v-else-if="props.type === 'password'"
        v-model="model"
        v-bind="$attrs"
    />
    <FormInput v-else v-model="model" v-bind="$attrs" :type="props.type" />
</template>
