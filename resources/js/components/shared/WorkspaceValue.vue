<script setup lang="ts">
import { formatCalendarDate, formatInstant } from '@/lib/dateTime';
defineProps<{
    value: unknown;
    labels?: Record<string, string>;
    depth?: number;
    field?: string;
}>();
function label(key: string) {
    return key
        .replaceAll('_', ' ')
        .replace(/^./, (letter) => letter.toLocaleUpperCase('id-ID'));
}
</script>
<template>
    <span v-if="value == null || value === ''">Belum tersedia</span>
    <span v-else-if="field?.endsWith('_at') && typeof value === 'string'">{{
        formatInstant(value)
    }}</span>
    <span v-else-if="field?.endsWith('_date') && typeof value === 'string'">{{
        formatCalendarDate(value)
    }}</span>
    <span v-else-if="typeof value === 'boolean'">{{
        value ? 'Ya' : 'Tidak'
    }}</span>
    <ul v-else-if="Array.isArray(value)" class="workspace-value-list">
        <li v-if="!value.length">Belum ada data</li>
        <li v-for="(item, index) in value" :key="index">
            <WorkspaceValue
                :value="item"
                :labels="labels"
                :depth="(depth ?? 0) + 1"
            />
        </li>
    </ul>
    <dl
        v-else-if="typeof value === 'object' && (depth ?? 0) < 4"
        class="workspace-value-object"
    >
        <div v-for="(item, key) in value" :key="key">
            <dt>{{ labels?.[String(key)] ?? label(String(key)) }}</dt>
            <dd>
                <WorkspaceValue
                    :value="item"
                    :field="String(key)"
                    :labels="labels"
                    :depth="(depth ?? 0) + 1"
                />
            </dd>
        </div>
    </dl>
    <pre v-else-if="typeof value === 'object'" class="sip-tuntas-json">{{
        JSON.stringify(value, null, 2)
    }}</pre>
    <span v-else>{{ value }}</span>
</template>
<style scoped>
.workspace-value-list,
.workspace-value-object {
    display: grid;
    gap: 0.6rem;
}
.workspace-value-list > li + li {
    border-top: 1px solid var(--border);
    padding-top: 0.6rem;
}
.workspace-value-object dt {
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.workspace-value-object dd {
    margin-top: 0.1rem;
    font-weight: 500;
}
</style>
