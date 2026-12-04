<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
defineProps<{
    links?: { url: string | null; label: string; active: boolean }[];
    compact?: boolean;
}>();
function label(value: string) {
    return value
        .replace(/&laquo;|&raquo;/g, '')
        .replace(/Previous/i, 'Sebelumnya')
        .replace(/Next/i, 'Berikutnya')
        .trim();
}
</script>
<template>
    <nav
        v-if="links && links.length > 3"
        class="sip-tuntas-pagination"
        :class="{ 'pagination-compact': compact }"
        aria-label="Navigasi halaman"
    >
        <template v-if="compact">
            <template v-for="(link, index) in links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    :aria-current="link.active ? 'page' : undefined"
                    :aria-label="label(link.label)"
                    preserve-scroll
                >
                    <ChevronLeft
                        v-if="index === 0"
                        :size="16"
                        aria-hidden="true"
                    />
                    <ChevronRight
                        v-else-if="index === links.length - 1"
                        :size="16"
                        aria-hidden="true"
                    />
                    <template v-else>{{ label(link.label) }}</template>
                </Link>
                <button
                    v-else-if="index === 0 || index === links.length - 1"
                    type="button"
                    disabled
                    :aria-label="label(link.label)"
                >
                    <ChevronLeft
                        v-if="index === 0"
                        :size="16"
                        aria-hidden="true"
                    />
                    <ChevronRight v-else :size="16" aria-hidden="true" />
                </button>
                <span v-else>{{ label(link.label) }}</span>
            </template>
        </template>
        <template v-else>
            <template v-for="(link, index) in links" :key="index"
                ><Link
                    v-if="link.url"
                    :href="link.url"
                    :aria-current="link.active ? 'page' : undefined"
                    :class="['sip-tuntas-button', { secondary: !link.active }]"
                    preserve-scroll
                    >{{ label(link.label) }}</Link
                ><span v-else class="sip-tuntas-muted">{{
                    label(link.label)
                }}</span></template
            >
        </template>
    </nav>
</template>

<style scoped>
.pagination-compact {
    justify-content: center;
    margin: 0;
    padding: 0.75rem 1rem;
    border-top: 1px solid var(--border);
    background: var(--surface-subtle);
    font-size: 0.8125rem;
    font-variant-numeric: tabular-nums;
}
.pagination-compact :is(a, button, span) {
    display: inline-grid;
    min-width: 2.25rem;
    min-height: 2.25rem;
    place-items: center;
    padding-inline: 0.35rem;
    border: 1px solid transparent;
    border-radius: 0.55rem;
    color: var(--muted-foreground);
    font-weight: 600;
}
.pagination-compact a:hover {
    border-color: var(--border);
    background: var(--card);
    color: var(--foreground);
}
.pagination-compact a[aria-current='page'] {
    background: var(--primary);
    color: var(--primary-foreground);
}
.pagination-compact a:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
.pagination-compact button:disabled {
    opacity: 0.5;
}
</style>
