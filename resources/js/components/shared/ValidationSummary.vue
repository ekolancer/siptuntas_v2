<script setup lang="ts">
import { computed } from 'vue';
import { CircleAlert, ArrowUpRight } from '@lucide/vue';
const props = defineProps<{
    errors?: Record<string, string> | string[];
    issues?: { label: string; message: string; activate?: () => void }[];
    title?: string;
}>();
const entries = computed(
    () =>
        props.issues ??
        Object.values(props.errors ?? {})
            .filter(Boolean)
            .map((message) => ({ label: '', message, activate: undefined })),
);
</script>
<template>
    <section
        v-if="entries.length"
        class="validation-summary"
        role="alert"
        tabindex="-1"
    >
        <CircleAlert
            class="validation-summary-icon"
            :size="20"
            aria-hidden="true"
        />
        <div class="validation-summary-body">
            <h2>{{ title ?? `${entries.length} hal perlu diperiksa` }}</h2>
            <p>Perbaiki bagian berikut, lalu coba lagi.</p>
            <ul>
                <li v-for="(entry, index) in entries" :key="index">
                    <button
                        v-if="entry.activate"
                        type="button"
                        @click="entry.activate()"
                    >
                        <span
                            ><span
                                v-if="entry.label"
                                class="validation-summary-label"
                                >{{ entry.label }}</span
                            >{{ entry.message }}</span
                        >
                        <ArrowUpRight :size="16" aria-hidden="true" />
                    </button>
                    <div v-else class="validation-summary-message">
                        <span
                            v-if="entry.label"
                            class="validation-summary-label"
                            >{{ entry.label }}</span
                        >{{ entry.message }}
                    </div>
                </li>
            </ul>
        </div>
    </section>
</template>
<style scoped>
.validation-summary {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 1rem 1.125rem;
    margin-block: 1rem;
    border: 1px solid color-mix(in srgb, var(--destructive) 25%, var(--border));
    border-radius: 12px;
    background: color-mix(in srgb, var(--destructive) 4%, var(--card));
    color: var(--foreground);
    min-width: 0;
}
.validation-summary-icon {
    flex-shrink: 0;
    color: var(--destructive);
    margin-top: 0.125rem;
}
.validation-summary-body {
    min-width: 0;
    flex: 1;
}
.validation-summary h2 {
    margin: 0;
    font-size: 0.9375rem;
    font-weight: 650;
    line-height: 1.5;
    letter-spacing: -0.01em;
}
.validation-summary p {
    margin: 0.125rem 0 0.75rem;
    font-size: 0.8125rem;
    line-height: 1.6;
    color: var(--muted-foreground);
}
.validation-summary ul {
    display: grid;
    gap: 0.375rem;
    list-style: none;
    padding: 0;
    margin: 0;
}
.validation-summary button,
.validation-summary-message {
    width: 100%;
    padding: 0.5rem 0.625rem;
    border-radius: 6px;
    text-align: left;
    font-size: 0.875rem;
    line-height: 1.5;
    overflow-wrap: anywhere;
}
.validation-summary button {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    cursor: pointer;
    background: color-mix(in srgb, var(--card) 75%, transparent);
    color: inherit;
    border: 1px solid var(--border);
}
.validation-summary button:hover {
    border-color: var(--destructive);
}
.validation-summary button > svg {
    flex-shrink: 0;
    color: var(--muted-foreground);
}
.validation-summary-label {
    display: block;
    font-weight: 600;
}
.validation-summary button:focus-visible,
.validation-summary:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 3px;
}
@media (max-width: 480px) {
    .validation-summary {
        padding: 0.875rem;
        gap: 0.625rem;
    }
}
</style>
