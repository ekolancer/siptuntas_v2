<script setup lang="ts">
import { computed, ref, type Component } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, Search, Compass } from '@lucide/vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
type Destination = {
    title: string;
    href: string;
    group: string;
    icon: Component;
};
const props = defineProps<{ destinations: Destination[] }>();
const open = defineModel<boolean>('open', { required: true });
const query = defineModel<string>('query', { required: true });
let previousFocus: HTMLElement | null = null;
const search = ref<HTMLInputElement>();
const results = ref<HTMLElement>();
const groups = computed(() => {
    const grouped = new Map<string, Destination[]>();
    for (const item of props.destinations)
        grouped.set(item.group, [...(grouped.get(item.group) ?? []), item]);
    return [...grouped].map(([name, items]) => ({ name, items }));
});
function focusSearch(event: Event) {
    previousFocus =
        document.activeElement instanceof HTMLElement
            ? document.activeElement
            : null;
    if (!search.value) return;

    event.preventDefault();
    search.value.focus();
}
function restoreFocus(event: Event) {
    if (!previousFocus?.isConnected) return;

    event.preventDefault();
    previousFocus.focus();
    previousFocus = null;
}
function focusResult(direction: number, event?: KeyboardEvent) {
    const links = [
        ...(results.value?.querySelectorAll<HTMLAnchorElement>('a') ?? []),
    ];
    if (!links.length) return;
    event?.preventDefault();
    const current = links.indexOf(event?.target as HTMLAnchorElement);
    links[
        current < 0
            ? direction > 0
                ? 0
                : links.length - 1
            : (current + direction + links.length) % links.length
    ]?.focus();
}
function openFirst() {
    results.value?.querySelector<HTMLAnchorElement>('a')?.click();
}
</script>
<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="block max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-2xl p-5 sm:max-w-3xl sm:p-6"
            @open-auto-focus="focusSearch"
            @close-auto-focus="restoreFocus"
        >
            <header class="mb-5 flex items-start gap-3 pr-8">
                <Compass
                    :size="22"
                    class="mt-0.5 shrink-0 text-link"
                    aria-hidden="true"
                />
                <div>
                    <DialogTitle>Buka halaman</DialogTitle>
                    <DialogDescription class="sr-only">
                        Temukan fitur yang tersedia untuk akun dan cakupan akses
                        Anda.
                    </DialogDescription>
                </div>
            </header>
            <div class="workspace-page-search">
                <label for="workspace-page-query"
                    >Cari halaman atau fitur</label
                >
                <div class="workspace-page-search-input">
                    <Search :size="20" aria-hidden="true" /><input
                        id="workspace-page-query"
                        ref="search"
                        v-model="query"
                        type="search"
                        placeholder="Nama halaman, fitur, atau kelompok menu"
                        autocomplete="off"
                        @keydown.down="focusResult(1, $event)"
                        @keydown.up="focusResult(-1, $event)"
                        @keydown.enter.prevent="openFirst"
                    />
                </div>
                <p class="workspace-page-result-count" role="status">
                    {{ destinations.length }} halaman tersedia{{
                        query.trim() ? ' sesuai pencarian' : ''
                    }}
                </p>
                <div
                    ref="results"
                    class="workspace-page-results"
                    @keydown.down="focusResult(1, $event)"
                    @keydown.up="focusResult(-1, $event)"
                >
                    <section v-for="group in groups" :key="group.name">
                        <h3>{{ group.name }}</h3>
                        <Link
                            v-for="item in group.items"
                            :key="item.href"
                            :href="item.href"
                            @click="open = false"
                            ><span class="workspace-page-result-icon"
                                ><component
                                    :is="item.icon"
                                    :size="18"
                                    aria-hidden="true" /></span
                            ><span>{{ item.title }}</span
                            ><ArrowUpRight :size="16" aria-hidden="true"
                        /></Link>
                    </section>
                </div>
                <div
                    v-if="!destinations.length"
                    class="workspace-page-search-empty"
                >
                    <Search :size="28" aria-hidden="true" /><strong
                        >Halaman tidak ditemukan</strong
                    >
                    <p>Coba nama fitur yang lain atau hapus kata kunci.</p>
                    <button
                        type="button"
                        @click="
                            query = '';
                            search?.focus();
                        "
                    >
                        Hapus pencarian
                    </button>
                </div>
            </div>
            <footer class="workspace-page-search-footer">
                <span>Hanya halaman sesuai izin Anda yang ditampilkan.</span
                ><span
                    ><kbd>↑</kbd><kbd>↓</kbd> pilih <kbd>Enter</kbd> buka</span
                >
            </footer>
        </DialogContent>
    </Dialog>
</template>
<style scoped>
.workspace-page-search > label {
    display: block;
    margin-bottom: 0.65rem;
    font-size: 0.8rem;
    font-weight: 650;
}
.workspace-page-search-input {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    padding: 0.8rem 1rem;
    border: 1px solid var(--input);
    border-radius: 12px;
    background: var(--card);
}
.workspace-page-search-input:focus-within {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}
.workspace-page-search-input > svg {
    flex-shrink: 0;
    color: var(--link);
}
.workspace-page-search-input input {
    width: 100%;
    min-width: 0;
    min-height: 1.8rem;
    background: transparent;
    font-size: 0.9rem;
    outline: none !important;
}
.workspace-page-search-input input::placeholder {
    color: var(--muted-foreground);
}
.workspace-page-result-count {
    margin-block: 0.9rem 1.2rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.workspace-page-results {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.4rem 1.75rem;
}
.workspace-page-results h3 {
    margin-bottom: 0.5rem;
    font-size: 0.75rem;
    font-weight: 650;
    color: var(--muted-foreground);
}
.workspace-page-results a {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-height: 52px;
    padding: 0.6rem;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 550;
}
.workspace-page-results a > span:nth-child(2) {
    flex: 1;
    min-width: 0;
}
.workspace-page-results a > svg {
    color: var(--muted-foreground);
}
.workspace-page-results a:hover,
.workspace-page-results a:focus-visible {
    background: var(--accent);
    color: var(--accent-foreground);
}
.workspace-page-result-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 34px;
    height: 34px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: var(--card);
    color: var(--link);
}
.workspace-page-search-empty {
    display: grid;
    justify-items: center;
    gap: 0.7rem;
    padding: 2rem 1rem;
    border: 1px dashed var(--input);
    border-radius: 12px;
    text-align: center;
}
.workspace-page-search-empty > svg {
    color: var(--link);
}
.workspace-page-search-empty p {
    color: var(--muted-foreground);
    font-size: 0.8rem;
}
.workspace-page-search-empty button {
    padding: 0.65rem 0.9rem;
    border: 1px solid var(--input);
    border-radius: 9px;
    font-size: 0.8rem;
    font-weight: 600;
}
.workspace-page-search-footer {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 0.8rem;
    margin-top: 1.5rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.workspace-page-search-footer > span:last-child {
    display: flex;
    align-items: center;
    gap: 0.3rem;
}
.workspace-page-search-footer kbd {
    padding: 0.15rem 0.35rem;
    border: 1px solid var(--border);
    border-radius: 4px;
    background: var(--muted);
}
@media (max-width: 767px) {
    .workspace-page-results {
        grid-template-columns: minmax(0, 1fr);
        gap: 1.2rem;
    }
    .workspace-page-search-input input {
        font-size: 0.85rem;
    }
}
</style>
