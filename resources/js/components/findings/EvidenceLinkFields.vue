<script setup lang="ts">
import FormInput from '@/components/shared/FormInput.vue';
import ActionButton from '@/components/shared/ActionButton.vue';
import type { Recommendation } from '@/types/findings';
defineProps<{ index: number; recommendations: Recommendation[] }>();
const model = defineModel<{
    url: string;
    description: string;
    recommendation_ids: number[];
}>({ required: true });
defineEmits<{ remove: [] }>();
</script>
<template>
    <div class="sip-tuntas-item">
        <div class="sip-tuntas-form-grid">
            <div class="sip-tuntas-field">
                <label :for="'evidence-url' + index"
                    >Tautan bukti {{ index + 1 }}</label
                ><FormInput
                    :id="'evidence-url' + index"
                    v-model="model.url"
                    type="url"
                    required
                    placeholder="https://"
                />
            </div>
            <div class="sip-tuntas-field">
                <label :for="'link-description' + index">Deskripsi tautan</label
                ><FormInput
                    :id="'link-description' + index"
                    v-model="model.description"
                    required
                />
            </div>
        </div>
        <fieldset class="mt-3">
            <legend class="sip-tuntas-label">Rekomendasi yang didukung</legend>
            <label
                v-for="(rec, i) in recommendations"
                :key="rec.id"
                class="sip-tuntas-check"
                ><FormInput
                    v-model="model.recommendation_ids"
                    type="checkbox"
                    :value="rec.id"
                />Rekomendasi {{ i + 1 }}: {{ rec.content }}</label
            >
        </fieldset>
        <ActionButton type="button" variant="secondary" @click="$emit('remove')"
            >Hapus tautan {{ index + 1 }}</ActionButton
        >
    </div>
</template>
