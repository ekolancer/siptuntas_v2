<script setup lang="ts">
import {
    SelectContent,
    SelectIcon,
    SelectItem,
    SelectItemIndicator,
    SelectItemText,
    SelectPortal,
    SelectRoot,
    SelectScrollDownButton,
    SelectScrollUpButton,
    SelectTrigger,
    SelectValue,
    SelectViewport,
} from 'reka-ui';

defineOptions({ inheritAttrs: false });
const model = defineModel<string | number>({ required: true });
defineProps<{
    id: string;
    label: string;
    placeholder?: string;
    options: { value: string | number; label: string; description?: string }[];
    disabled?: boolean;
    required?: boolean;
}>();
</script>

<template>
    <SelectRoot
        v-model="model"
        :name="id"
        :disabled="disabled"
        :required="required"
    >
        <SelectTrigger
            :id="id"
            v-bind="$attrs"
            class="finding-select-trigger"
            :aria-required="required || undefined"
        >
            <span class="finding-select-value"
                ><SelectValue :placeholder="placeholder"
            /></span>
            <SelectIcon class="finding-select-toggle"
                ><svg
                    viewBox="0 0 20 20"
                    width="20"
                    height="20"
                    fill="none"
                    aria-hidden="true"
                >
                    <path
                        d="m5 7.5 5 5 5-5"
                        stroke="currentColor"
                        stroke-width="1.75"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    /></svg
            ></SelectIcon>
        </SelectTrigger>
        <SelectPortal>
            <SelectContent
                class="finding-select-content"
                position="popper"
                :side-offset="8"
                :collision-padding="16"
            >
                <div class="finding-select-heading" aria-hidden="true">
                    {{ label }}
                </div>
                <SelectScrollUpButton
                    class="finding-select-scroll"
                    aria-label="Gulir ke atas"
                    ><svg
                        viewBox="0 0 20 20"
                        width="20"
                        height="20"
                        fill="none"
                        aria-hidden="true"
                    >
                        <path
                            d="m5 12.5 5-5 5 5"
                            stroke="currentColor"
                            stroke-width="1.75"
                        /></svg
                ></SelectScrollUpButton>
                <SelectViewport class="finding-select-viewport">
                    <SelectItem
                        v-for="option in options"
                        :key="option.value"
                        :value="option.value"
                        :text-value="option.label"
                        class="finding-select-option"
                    >
                        <span class="finding-select-option-copy"
                            ><SelectItemText
                                class="finding-select-option-label"
                                >{{ option.label }}</SelectItemText
                            ><span
                                v-if="option.description"
                                class="finding-select-description"
                                >{{ option.description }}</span
                            ></span
                        >
                        <span class="finding-select-mark"
                            ><SelectItemIndicator
                                ><svg
                                    viewBox="0 0 20 20"
                                    width="20"
                                    height="20"
                                    fill="none"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="m4 10 4 4 8-8"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    /></svg></SelectItemIndicator
                        ></span>
                    </SelectItem>
                    <p v-if="!options.length" class="finding-select-empty">
                        Pilihan belum tersedia.
                    </p>
                </SelectViewport>
                <SelectScrollDownButton
                    class="finding-select-scroll"
                    aria-label="Gulir ke bawah"
                    ><svg
                        viewBox="0 0 20 20"
                        width="20"
                        height="20"
                        fill="none"
                        aria-hidden="true"
                    >
                        <path
                            d="m5 7.5 5 5 5-5"
                            stroke="currentColor"
                            stroke-width="1.75"
                        /></svg
                ></SelectScrollDownButton>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>

<style>
.finding-select-trigger {
    display: flex;
    align-items: stretch;
    justify-content: space-between;
    gap: 1rem;
    width: 100%;
    min-width: 0;
    min-height: 56px;
    padding: 0;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    background: var(--card);
    color: var(--foreground);
    text-align: start;
    font: inherit;
    line-height: 1.5;
    cursor: pointer;
}
.finding-select-value {
    flex: 1;
    min-width: 0;
    padding: 0.9rem 1rem;
    overflow-wrap: anywhere;
}
.finding-select-toggle {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 3rem;
    border-inline-start: 1px solid var(--border);
    color: var(--primary);
}
.finding-select-trigger[data-placeholder] {
    color: var(--muted-foreground);
}
.finding-select-trigger:hover:not(:disabled),
.finding-select-trigger[data-state='open'] {
    border-color: var(--primary);
}
.finding-select-trigger[data-state='open'] .finding-select-toggle {
    background: var(--surface-selected);
}
.finding-select-trigger:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 4px;
}
.finding-select-trigger[aria-invalid='true'] {
    border-color: var(--destructive);
}
.finding-select-trigger:disabled {
    background: var(--muted);
    cursor: not-allowed;
    opacity: 0.65;
}
.finding-select-content {
    z-index: 60;
    width: var(--reka-select-trigger-width);
    max-width: calc(100vw - 2rem);
    max-height: min(25rem, var(--reka-select-content-available-height));
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    background: var(--popover);
    color: var(--popover-foreground);
    box-shadow: 0 12px 28px var(--shadow-medium);
}
.finding-select-heading {
    padding: 1rem;
    border-bottom: 1px solid var(--border);
    font-size: 0.8125rem;
    font-weight: 650;
    line-height: 1.5;
    overflow-wrap: anywhere;
}
.finding-select-viewport {
    width: 100%;
    min-width: 0;
    min-height: 0;
    flex: 1;
    padding: 0.375rem;
}
.finding-select-content {
    display: flex;
    flex-direction: column;
    box-sizing: border-box;
}
.finding-select-heading,
.finding-select-scroll {
    flex-shrink: 0;
}
.finding-select-option {
    width: 100%;
    box-sizing: border-box;
}
.finding-select-option-copy {
    flex: 1;
}
.finding-select-value span {
    display: block;
    overflow-wrap: anywhere;
}
.finding-select-option {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    min-height: 48px;
    padding: 0.75rem;
    border-radius: 0.25rem;
    cursor: pointer;
    outline: none;
    user-select: none;
}
.finding-select-option + .finding-select-option {
    margin-top: 0.125rem;
}
.finding-select-option-copy {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    min-width: 0;
    overflow-wrap: anywhere;
}
.finding-select-option-label {
    font-size: 0.9375rem;
    font-weight: 550;
    line-height: 1.5;
}
.finding-select-description {
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.5;
}
.finding-select-mark {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 1.25rem;
    color: var(--primary);
}
.finding-select-option[data-state='checked'] {
    background: var(--surface-selected);
}
.finding-select-option[data-highlighted] {
    background: var(--accent);
    color: var(--accent-foreground);
    outline: 2px solid var(--ring);
    outline-offset: -2px;
}
.finding-select-scroll {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 44px;
    background: var(--popover);
    color: var(--foreground);
}
.finding-select-empty {
    padding: 1rem;
    color: var(--muted-foreground);
    font-size: 0.875rem;
}
</style>
