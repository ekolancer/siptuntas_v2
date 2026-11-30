<script setup lang="ts">
import { computed, inject, ref, useSlots, type Ref, type VNode } from 'vue';
import {
    Select,
    SelectTrigger,
    SelectContent,
    SelectValue,
    SelectItem,
} from '@/components/ui/select';
defineOptions({ inheritAttrs: false });
const model = defineModel<any>();
const open = ref(false);
const slots = useSlots();
const container = inject<Ref<HTMLDialogElement | undefined> | undefined>(
    'sip-tuntas-dialog-container',
    undefined,
);
function flatten(
    nodes: VNode[],
): { value: string; label: string; original: unknown }[] {
    return nodes.flatMap((node) =>
        node.type === 'option'
            ? [
                  {
                      value: String(node.props?.value ?? ''),
                      original: node.props?.value ?? '',
                      label: String(node.children ?? ''),
                  },
              ]
            : Array.isArray(node.children)
              ? flatten(node.children as VNode[])
              : [],
    );
}
const items = computed(() => flatten(slots.default?.() ?? []));
const selected = computed({
    get: () =>
        model.value == null || model.value === ''
            ? undefined
            : String(model.value),
    set: (value) => {
        model.value =
            items.value.find((item) => item.value === value)?.original ?? '';
    },
});
</script>
<template>
    <Select
        v-model:open="open"
        v-model="selected"
        :disabled="Boolean($attrs.disabled)"
        :required="Boolean($attrs.required)"
        :name="($attrs.name ?? $attrs.id) as string | undefined"
    >
        <SelectTrigger v-bind="$attrs"
            ><SelectValue
                :placeholder="
                    items.find((item) => item.value === '')?.label ?? 'Pilih'
                "
        /></SelectTrigger>
        <SelectContent
            :portal-target="container"
            class="premium-surface workspace-select-menu"
            @escape-key-down="
                (event) => {
                    event.preventDefault();
                    open = false;
                }
            "
            ><SelectItem
                v-for="item in items.filter((item) => item.value !== '')"
                :key="item.value"
                :value="item.value"
                >{{ item.label }}</SelectItem
            ></SelectContent
        >
    </Select>
</template>
