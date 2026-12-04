<script setup lang="ts">
import { toRaw } from 'vue';
import MoneyInput from '@/components/shared/MoneyInput.vue';
import FormInput from '@/components/shared/FormInput.vue';
import FormSelect from '@/components/shared/FormSelect.vue';
import FormTextarea from '@/components/shared/FormTextarea.vue';
export type Unit = {
    id: number;
    name: string;
    organization_level: string;
    classification: string;
    parent_id?: number | null;
};
export type RecommendationInput = {
    id?: number;
    content: string;
    kind: string;
    amount: string | null;
};
export type FindingInput = {
    title: string;
    description: string;
    audited_unit_id: string | number;
    handling_unit_id: string | number;
    recommendations: RecommendationInput[];
};
const model = defineModel<FindingInput>({ required: true });
const recommendationLimit = 200;
const keys = new WeakMap<RecommendationInput, number>();
let nextKey = 0;
function recommendationKey(item: RecommendationInput) {
    const raw = toRaw(item);
    if (!keys.has(raw)) keys.set(raw, ++nextKey);
    return keys.get(raw)!;
}
defineProps<{
    units: Unit[];
    prefix: string;
    auditedUnitLevel?: string;
    identityOnly?: boolean;
}>();
</script>
<template>
    <div>
        <p v-if="!identityOnly" class="sip-tuntas-muted mb-4">
            Tambahkan satu atau lebih saran. Setiap saran akan diproses secara
            terpisah.
        </p>
        <fieldset>
            <div class="sip-tuntas-form-grid">
                <div class="sip-tuntas-field wide">
                    <label :for="prefix + 'title'">Judul temuan</label
                    ><FormInput
                        :id="prefix + 'title'"
                        v-model="model.title"
                        required
                        maxlength="255"
                    />
                </div>
                <div class="sip-tuntas-field">
                    <label :for="prefix + 'audited'">Unit yang diperiksa</label
                    ><FormSelect
                        :id="prefix + 'audited'"
                        v-model="model.audited_unit_id"
                        required
                    >
                        <option value="">Pilih unit</option>
                        <option
                            v-for="unit in units.filter(
                                (unit) =>
                                    !auditedUnitLevel ||
                                    unit.organization_level ===
                                        auditedUnitLevel,
                            )"
                            :key="unit.id"
                            :value="unit.id"
                        >
                            {{
                                auditedUnitLevel
                                    ? unit.name
                                    : `${unit.name} · ${unit.organization_level}`
                            }}
                        </option>
                    </FormSelect>
                </div>
                <div class="sip-tuntas-field">
                    <label :for="prefix + 'handling'"
                        >Inspektorat penanggung jawab</label
                    ><FormSelect
                        :id="prefix + 'handling'"
                        v-model="model.handling_unit_id"
                        :disabled="identityOnly"
                        required
                    >
                        <option value="">Pilih inspektorat</option>
                        <option
                            v-for="unit in units.filter(
                                (u) => u.classification === 'inspectorate',
                            )"
                            :key="unit.id"
                            :value="unit.id"
                        >
                            {{ unit.name }}
                        </option>
                    </FormSelect>
                </div>
                <div class="sip-tuntas-field wide">
                    <label :for="prefix + 'description'">Uraian temuan</label
                    ><FormTextarea
                        :id="prefix + 'description'"
                        v-model="model.description"
                    />
                </div>
            </div>
            <template v-if="!identityOnly">
                <div
                    v-for="(item, index) in model.recommendations"
                    :key="item.id ?? recommendationKey(item)"
                    class="sip-tuntas-item"
                >
                    <div class="sip-tuntas-heading">
                        <h3>
                            {{ 'Saran ' + (index + 1) }}
                        </h3>
                        <button
                            type="button"
                            class="sip-tuntas-button secondary"
                            :disabled="model.recommendations.length <= 1"
                            :aria-label="`Hapus saran ${index + 1}`"
                            @click="model.recommendations.splice(index, 1)"
                        >
                            Hapus saran
                        </button>
                    </div>
                    <div class="sip-tuntas-form-grid">
                        <div class="sip-tuntas-field wide">
                            <label :for="prefix + 'content' + index"
                                >Isi rekomendasi</label
                            ><FormTextarea
                                :id="prefix + 'content' + index"
                                v-model="item.content"
                                required
                            />
                        </div>
                        <div class="sip-tuntas-field">
                            <label :for="prefix + 'kind' + index"
                                >Jenis rekomendasi</label
                            ><FormSelect
                                :id="prefix + 'kind' + index"
                                v-model="item.kind"
                                @update:model-value="
                                    item.amount =
                                        item.kind === 'nonfinancial' ? null : ''
                                "
                            >
                                <option value="financial">Keuangan</option>
                                <option value="nonfinancial">
                                    Nonkeuangan
                                </option>
                            </FormSelect>
                        </div>
                        <div
                            v-if="item.kind === 'financial'"
                            class="sip-tuntas-field"
                        >
                            <label :for="prefix + 'value' + index"
                                >Nilai Temuan (Rupiah)</label
                            ><MoneyInput
                                :id="prefix + 'value' + index"
                                v-model="item.amount"
                                required
                                inputmode="decimal"
                                placeholder="100.000.000,00"
                            />
                        </div>
                    </div>
                </div>
                <div class="sip-tuntas-actions mt-4">
                    <button
                        type="button"
                        class="sip-tuntas-button secondary"
                        :disabled="
                            model.recommendations.length >= recommendationLimit
                        "
                        @click="
                            model.recommendations.push({
                                content: '',
                                kind: 'financial',
                                amount: '',
                            })
                        "
                    >
                        Tambah saran
                    </button>
                    <p class="sip-tuntas-muted" aria-live="polite">
                        {{ model.recommendations.length }} dari
                        {{ recommendationLimit }} saran
                    </p>
                </div>
            </template>
        </fieldset>
    </div>
</template>
