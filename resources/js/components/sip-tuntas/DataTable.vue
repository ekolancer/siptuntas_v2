<script setup lang="ts">
defineProps<{
    caption: string;
    columnCount: number;
    empty: boolean;
    emptyText: string;
}>();
</script>

<template>
    <div
        class="sip-tuntas-table-wrap focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-ring"
        role="region"
        :aria-label="caption"
        tabindex="0"
    >
        <table class="sip-tuntas-table">
            <caption class="sr-only">
                {{
                    caption
                }}
            </caption>
            <thead>
                <tr>
                    <slot name="header" />
                </tr>
            </thead>
            <tbody>
                <tr v-if="empty">
                    <td :colspan="columnCount" class="sip-tuntas-empty">
                        {{ emptyText }}
                    </td>
                </tr>
                <slot v-else />
            </tbody>
        </table>
    </div>
</template>
