<script setup lang="ts">
import { computed } from 'vue';
import { auditValue, parseAudit, readableKey } from '@/lib/auditPresentation';
const props = defineProps<{ value: unknown; field?: string; depth?: number }>();
const parsed = computed(() => parseAudit(props.value));
</script>
<template>
    <ul v-if="Array.isArray(parsed)" class="audit-value-list">
        <li v-if="!parsed.length">Tidak ada data</li>
        <li v-for="(item, index) in parsed" :key="index">
            <AuditValue
                :value="item"
                :field="field"
                :depth="(depth ?? 0) + 1"
            />
        </li>
    </ul>
    <dl
        v-else-if="parsed && typeof parsed === 'object' && (depth ?? 0) < 8"
        class="audit-value-fields"
    >
        <div v-for="(item, key) in parsed" :key="key">
            <dt>{{ readableKey(key) }}</dt>
            <dd>
                <AuditValue
                    :value="item"
                    :field="String(key)"
                    :depth="(depth ?? 0) + 1"
                />
            </dd>
        </div>
        <div v-if="!Object.keys(parsed).length">
            <dd>Tidak ada rincian tambahan.</dd>
        </div>
    </dl>
    <span v-else>{{
        typeof parsed === 'object' && parsed !== null
            ? 'Rincian bertingkat terlalu dalam untuk ditampilkan.'
            : auditValue(parsed, field)
    }}</span>
</template>
<style scoped>
.audit-value-fields {
    display: grid;
    gap: 1rem;
}
.audit-value-fields > div {
    min-width: 0;
}
.audit-value-fields dt {
    color: var(--muted-foreground);
    font-size: 0.75rem;
    margin-bottom: 0.35rem;
}
.audit-value-fields dd {
    overflow-wrap: anywhere;
    font-size: 0.85rem;
    line-height: 1.65;
}
.audit-value-fields .audit-value-fields {
    margin-top: 0.6rem;
    padding-left: 1rem;
    border-left: 2px solid var(--border);
}
.audit-value-list {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}
.audit-value-list > li {
    padding: 0.35rem 0.6rem;
    border: 1px solid var(--border);
    border-radius: 6px;
    background: var(--muted);
    overflow-wrap: anywhere;
    font-size: 0.75rem;
}
</style>
