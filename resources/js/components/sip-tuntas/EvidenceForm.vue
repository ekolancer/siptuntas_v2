<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { Finding } from './domain';
import ActionButton from './ActionButton.vue';
const props = defineProps<{ finding: Finding }>();
const form = useForm({
    lock_version: props.finding.lock_version,
    content_version: props.finding.content_version,
    items: props.finding.recommendations.map((r) => ({
        recommendation_id: r.id,
        claimed_amount: r.kind === 'financial' ? '' : (null as string | null),
        followup_description: '',
    })),
    links: [] as {
        url: string;
        description: string;
        recommendation_ids: number[];
    }[],
    files: [] as File[],
    file_descriptions: [] as string[],
    file_recommendation_ids: [] as number[][],
});
const evidenceLinks = computed(() => form.links);
function files(event: Event) {
    form.files = Array.from((event.target as HTMLInputElement).files ?? []);
    form.file_descriptions = form.files.map(() => '');
    form.file_recommendation_ids = form.files.map(() => []);
}
function submit() {
    form.lock_version = props.finding.lock_version;
    form.content_version = props.finding.content_version;
    form.post('/findings/' + props.finding.id + '/evidence', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>
<template>
    <form @submit.prevent="submit">
        <p class="sip-tuntas-muted mb-4">
            Pengiriman baru menghasilkan revisi dan membatalkan review serta
            finalisasi aktif pada temuan ini. Rincian temuan lainnya tetap
            berlaku.
        </p>
        <div
            v-for="(item, index) in form.items"
            :key="item.recommendation_id"
            class="sip-tuntas-item"
        >
            <h3>
                Saran {{ index + 1 }}:
                {{ finding.recommendations[index].content }}
            </h3>
            <div class="sip-tuntas-form-grid">
                <div
                    v-if="finding.recommendations[index].kind === 'financial'"
                    class="sip-tuntas-field"
                >
                    <label :for="'claimed' + index"
                        >Nilai pengajuan (rupiah)</label
                    ><FormInput
                        :id="'claimed' + index"
                        v-model="item.claimed_amount"
                        required
                        inputmode="decimal"
                        placeholder="100000000.00"
                    />
                </div>
                <div class="sip-tuntas-field wide">
                    <label :for="'followup' + index"
                        >Deskripsi tindak lanjut</label
                    ><FormTextarea
                        :id="'followup' + index"
                        v-model="item.followup_description"
                        required
                    />
                </div>
            </div>
        </div>
        <fieldset class="sip-tuntas-item">
            <legend class="sip-tuntas-label">Lampiran berkas</legend>
            <div class="sip-tuntas-field mt-3">
                <label for="evidence-files"
                    >Pilih berkas (boleh lebih dari satu)</label
                ><FormInput
                    id="evidence-files"
                    type="file"
                    multiple
                    @change="files"
                />
                <p class="sip-tuntas-muted">
                    Batas ukuran dan format diperiksa oleh server sesuai
                    konfigurasi penyimpanan.
                </p>
            </div>
            <div
                v-for="(file, index) in form.files"
                :key="index"
                class="sip-tuntas-item"
            >
                <p class="font-medium">{{ file.name }}</p>
                <div class="sip-tuntas-field mt-2">
                    <label :for="'file-description' + index"
                        >Deskripsi berkas</label
                    ><FormTextarea
                        :id="'file-description' + index"
                        v-model="form.file_descriptions[index]"
                        required
                    />
                </div>
                <fieldset class="mt-3">
                    <legend class="sip-tuntas-label">
                        Saran yang didukung
                    </legend>
                    <label
                        v-for="(rec, i) in finding.recommendations"
                        :key="rec.id"
                        class="sip-tuntas-check"
                        ><FormInput
                            v-model="form.file_recommendation_ids[index]"
                            type="checkbox"
                            :value="rec.id"
                        />Saran {{ i + 1 }}: {{ rec.content }}</label
                    >
                </fieldset>
            </div>
        </fieldset>
        <template
            v-for="(evidenceLink, linkIndex) in evidenceLinks"
            :key="linkIndex"
        >
        <div class="sip-tuntas-item">
            <div class="sip-tuntas-form-grid">
                <div class="sip-tuntas-field">
                    <label :for="'evidence-url' + linkIndex"
                        >Tautan bukti {{ linkIndex + 1 }}</label
                    ><FormInput
                        :id="'evidence-url' + linkIndex"
                        v-model="evidenceLink.url"
                        type="url"
                        required
                        placeholder="https://"
                    />
                </div>
                <div class="sip-tuntas-field">
                    <label :for="'link-description' + linkIndex"
                        >Deskripsi tautan</label
                    ><FormInput
                        :id="'link-description' + linkIndex"
                        v-model="evidenceLink.description"
                        required
                    />
                </div>
            </div>
            <fieldset class="mt-3">
                <legend class="sip-tuntas-label">Saran yang didukung</legend>
                <label
                    v-for="(rec, i) in finding.recommendations"
                    :key="rec.id"
                    class="sip-tuntas-check"
                    ><FormInput
                        v-model="evidenceLink.recommendation_ids"
                        type="checkbox"
                        :value="rec.id"
                    />Saran {{ i + 1 }}: {{ rec.content }}</label
                >
            </fieldset>
            <ActionButton
                type="button"
                class="sip-tuntas-button secondary"
                @click="form.links.splice(linkIndex, 1)"
            >
                Hapus tautan {{ linkIndex + 1 }}
            </ActionButton>
        </div>
        </template>
        <div class="sip-tuntas-actions mt-4">
            <ActionButton
                type="button"
                class="sip-tuntas-button secondary"
                @click="
                    form.links.push({
                        url: '',
                        description: '',
                        recommendation_ids: [],
                    })
                "
            >
                Tambah tautan
            </ActionButton>
            <ActionButton type="submit" :disabled="form.processing">
                {{ form.processing ? 'Mengunggah…' : 'Kirim revisi bukti' }}
            </ActionButton>
        </div>
        <progress
            v-if="form.progress"
            class="mt-3 w-full"
            :value="form.progress.percentage"
            max="100"
            aria-label="Kemajuan unggahan"
        />
        <div
            v-if="Object.keys(form.errors).length"
            role="alert"
            class="sip-tuntas-notice danger mt-4"
        >
            <p v-for="(error, key) in form.errors" :key="key">{{ error }}</p>
        </div>
    </form>
</template>
