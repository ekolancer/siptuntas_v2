<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FormSelect from '@/components/sip-tuntas/FormSelect.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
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
    initial_amount: string | null;
    recommendations: RecommendationInput[];
};
const model = defineModel<FindingInput>({ required: true });
import ActionButton from './ActionButton.vue';
defineProps<{ units: Unit[]; prefix: string }>();
</script>
<template>
    <div class="sip-tuntas-form-grid">
        <div class="sip-tuntas-field wide">
            <label :for="prefix + 'title'">Judul temuan</label
            ><FormInput
                :id="prefix + 'title'"
                v-model="model.title"
                required
                maxlength="500"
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
                <option v-for="unit in units" :key="unit.id" :value="unit.id">
                    {{ unit.name }} · {{ unit.organization_level }}
                </option>
            </FormSelect>
        </div>
        <div class="sip-tuntas-field">
            <label :for="prefix + 'handling'"
                >Inspektorat penanggung jawab</label
            ><FormSelect
                :id="prefix + 'handling'"
                v-model="model.handling_unit_id"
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
        <div class="sip-tuntas-field">
            <label :for="prefix + 'amount'">Nilai awal temuan (rupiah)</label
            ><FormInput
                :id="prefix + 'amount'"
                v-model="model.initial_amount"
                inputmode="decimal"
                placeholder="100000000.00"
            /><span class="sip-tuntas-muted"
                >Kosongkan untuk nonkeuangan. Gunakan angka tanpa pemisah
                ribuan.</span
            >
        </div>
        <div class="sip-tuntas-field wide">
            <label :for="prefix + 'description'">Uraian temuan</label
            ><FormTextarea
                :id="prefix + 'description'"
                v-model="model.description"
            />
        </div>
    </div>
    <div
        v-for="(item, index) in model.recommendations"
        :key="index"
        class="sip-tuntas-item"
    >
        <div class="sip-tuntas-heading">
            <h3>Saran {{ index + 1 }}</h3>
            <button
                v-if="model.recommendations.length > 1"
                class="sip-tuntas-button secondary"
                type="button"
                @click="model.recommendations.splice(index, 1)"
            >
                Hapus saran {{ index + 1 }}
            </button>
        </div>
        <div class="sip-tuntas-form-grid">
            <div class="sip-tuntas-field wide">
                <label :for="prefix + 'content' + index">Isi saran</label
                ><FormTextarea
                    :id="prefix + 'content' + index"
                    v-model="item.content"
                    required
                />
            </div>
            <div class="sip-tuntas-field">
                <label :for="prefix + 'kind' + index">Jenis saran</label
                ><FormSelect
                    :id="prefix + 'kind' + index"
                    v-model="item.kind"
                    @change="
                        item.amount = item.kind === 'nonfinancial' ? null : ''
                    "
                >
                    <option value="financial">Keuangan</option>
                    <option value="nonfinancial">Nonkeuangan</option>
                </FormSelect>
            </div>
            <div v-if="item.kind === 'financial'" class="sip-tuntas-field">
                <label :for="prefix + 'value' + index"
                    >Alokasi nilai acuan (rupiah)</label
                ><FormInput
                    :id="prefix + 'value' + index"
                    v-model="item.amount"
                    required
                    inputmode="decimal"
                    placeholder="100000000.00"
                />
            </div>
        </div>
    </div>
    <ActionButton
        type="button"
        class="sip-tuntas-button secondary mt-4"
        @click="
            model.recommendations.push({
                content: '',
                kind: 'financial',
                amount: '',
            })
        "
    >
        Tambah saran
    </ActionButton>
</template>
