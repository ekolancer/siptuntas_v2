<script setup lang="ts">
import { nextTick, ref } from 'vue';
import { ChevronDown, MoreHorizontal } from '@lucide/vue';
import ActionButton from '@/components/sip-tuntas/ActionButton.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

const emit = defineEmits<{ select: [key: string] }>();
const menuOpen = ref(false);
const pendingAction = ref<string | null>(null);
function selectAction(key: string) {
    pendingAction.value = key;
    menuOpen.value = false;
}
function handleCloseFocus(event: Event) {
    const key = pendingAction.value;
    if (key === null) return;
    event.preventDefault();
    pendingAction.value = null;
    void nextTick(() => emit('select', key));
}

const props = defineProps<{
    actions: { key: string; label: string; destructive?: boolean }[];
    links?: { label: string; href: string }[];
}>();
</script>

<template>
    <div class="admin-row-actions">
        <DropdownMenu v-model:open="menuOpen" :modal="false">
            <DropdownMenuTrigger as-child>
                <ActionButton
                    variant="secondary"
                    class="admin-row-actions-trigger"
                    aria-label="Buka menu aksi"
                >
                    <span class="admin-row-actions-glyph" aria-hidden="true">
                        <MoreHorizontal class="size-4" />
                    </span>
                    <span class="admin-row-actions-copy">
                        <strong>Aksi</strong>
                    </span>
                    <ChevronDown
                        aria-hidden="true"
                        class="admin-row-actions-chevron"
                    />
                </ActionButton>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                @close-auto-focus="handleCloseFocus"
                align="end"
                class="premium-surface workspace-action-menu w-52"
            >
                <DropdownMenuLabel>Tindakan</DropdownMenuLabel>
                <template v-for="action in actions" :key="action.key">
                    <DropdownMenuSeparator v-if="action.destructive" />
                    <DropdownMenuItem
                        :variant="
                            action.destructive ? 'destructive' : 'default'
                        "
                        @select="selectAction(action.key)"
                    >
                        {{ action.label }}
                    </DropdownMenuItem>
                </template>
                <template v-if="links?.length">
                    <DropdownMenuSeparator v-if="actions.length" />
                    <DropdownMenuItem
                        v-for="link in links"
                        :key="link.href"
                        as-child
                    >
                        <a :href="link.href">{{ link.label }}</a>
                    </DropdownMenuItem>
                </template>
            </DropdownMenuContent>
        </DropdownMenu>
    </div>
</template>

<style scoped>
.admin-row-actions {
    display: flex;
    justify-content: flex-end;
}

.admin-row-actions-trigger {
    display: inline-flex;
    min-height: 2.9rem;
    align-items: center;
    gap: 0.62rem;
    padding: 0.32rem 0.62rem 0.32rem 0.38rem;
    border-color: color-mix(in srgb, var(--primary) 22%, var(--border));
    border-radius: 0.68rem;
    background: color-mix(in srgb, var(--accent) 26%, var(--card));
    box-shadow: 0 1px 2px rgb(32 38 58 / 0.07);
    transition:
        border-color 160ms ease,
        background-color 160ms ease,
        box-shadow 160ms ease,
        transform 160ms ease;
}

.admin-row-actions-trigger:hover,
.admin-row-actions-trigger[data-state='open'] {
    border-color: color-mix(in srgb, var(--primary) 48%, var(--border));
    background: color-mix(in srgb, var(--accent) 52%, var(--card));
    box-shadow: 0 3px 9px rgb(32 38 58 / 0.1);
    transform: translateY(-1px);
}

.admin-row-actions-glyph {
    display: grid;
    width: 1.9rem;
    height: 1.9rem;
    flex: 0 0 auto;
    place-items: center;
    border: 1px solid color-mix(in srgb, var(--primary) 18%, transparent);
    border-radius: 0.48rem;
    background: color-mix(in srgb, var(--primary) 12%, var(--card));
    color: var(--primary);
}

.admin-row-actions-copy {
    display: flex;
    min-width: 2.5rem;
    flex-direction: column;
    align-items: flex-start;
    line-height: 1.15;
}

.admin-row-actions-copy strong {
    color: var(--foreground);
    font-size: 0.78rem;
    font-weight: 700;
}

.admin-row-actions-chevron {
    width: 0.85rem;
    height: 0.85rem;
    margin-left: 0.08rem;
    color: var(--muted-foreground);
    transition: transform 160ms ease;
}

.admin-row-actions-trigger[data-state='open'] .admin-row-actions-chevron {
    transform: rotate(180deg);
}

@media (prefers-reduced-motion: reduce) {
    .admin-row-actions-trigger,
    .admin-row-actions-chevron {
        transition: none;
    }
}
</style>
