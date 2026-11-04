<script setup lang="ts">
import { Sun, Moon, Monitor } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';
const { appearance, updateAppearance } = useAppearance();
const themes = [
    { value: 'light', label: 'Terang', icon: Sun },
    { value: 'dark', label: 'Gelap', icon: Moon },
    { value: 'system', label: 'Sistem', icon: Monitor },
] as const;
</script>
<template>
    <div
        class="workspace-appearance"
        role="group"
        aria-label="Pilih tema tampilan"
    >
        <button
            v-for="theme in themes"
            :key="theme.value"
            type="button"
            :aria-pressed="appearance === theme.value"
            @click="updateAppearance(theme.value)"
        >
            <span
                class="workspace-appearance-preview"
                :data-mode="theme.value"
                aria-hidden="true"
                ><i /><i
            /></span>
            <span
                ><component :is="theme.icon" :size="16" aria-hidden="true" />{{
                    theme.label
                }}</span
            >
        </button>
    </div>
</template>
