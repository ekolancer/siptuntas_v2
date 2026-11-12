<script setup lang="ts">
import { nextTick, ref } from 'vue';
import { MoreHorizontal } from '@lucide/vue';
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
    compact?: boolean;
}>();
</script>

<template>
    <div class="admin-row-actions" :class="{ 'is-compact': props.compact }">
        <DropdownMenu v-model:open="menuOpen" :modal="false">
            <DropdownMenuTrigger as-child>
                <ActionButton
                    variant="secondary"
                    class="admin-row-actions-trigger"
                    aria-label="Buka menu tindakan"
                    title="Buka menu tindakan"
                >
                    <span class="admin-row-actions-glyph" aria-hidden="true">
                        <MoreHorizontal class="size-4" />
                    </span>
                </ActionButton>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                @close-auto-focus="handleCloseFocus"
                align="end"
                class="premium-surface workspace-action-menu w-52"
            >
                <DropdownMenuLabel>Tindakan tersedia</DropdownMenuLabel>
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
    width: 2.5rem;
    min-height: 2.5rem;
    justify-content: center;
    align-items: center;
    padding: 0;
    border-color: var(--border-accent);
    border-radius: 0.65rem;
    background: var(--surface-selected);
    box-shadow: none;
    transition:
        border-color 160ms ease,
        background-color 160ms ease,
        box-shadow 160ms ease,
        transform 160ms ease;
}

.admin-row-actions-trigger:hover,
.admin-row-actions-trigger[data-state='open'] {
    border-color: var(--border-accent);
    background: var(--surface-selected);
    box-shadow: 0 3px 9px var(--shadow-soft);
    transform: translateY(-1px);
}

.admin-row-actions-glyph {
    display: grid;
    width: 2rem;
    height: 2rem;
    flex: 0 0 auto;
    place-items: center;
    border: 1px solid var(--focus-halo);
    border-radius: 0.48rem;
    background: var(--surface-selected);
    color: var(--link);
}

.admin-row-actions.is-compact {
    width: 100%;
    min-height: 2.25rem;
    align-items: center;
    justify-content: center;
}

.admin-row-actions.is-compact .admin-row-actions-trigger {
    width: 2.25rem;
    min-height: 2.25rem;
    height: 2.25rem;
    border-color: transparent;
    border-radius: 0.55rem;
    background: transparent;
    color: var(--muted-foreground);
}

.admin-row-actions.is-compact .admin-row-actions-trigger:hover,
.admin-row-actions.is-compact .admin-row-actions-trigger[data-state='open'] {
    border-color: var(--border-subtle);
    background: var(--surface-selected);
    color: var(--link);
    box-shadow: none;
    transform: none;
}

.admin-row-actions.is-compact .admin-row-actions-glyph {
    width: auto;
    height: auto;
    border: 0;
    border-radius: 0;
    background: transparent;
    color: inherit;
}

@media (prefers-reduced-motion: reduce) {
    .admin-row-actions-trigger {
        transition: none;
    }
}
</style>
