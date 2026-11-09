<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import FileUpload from './FileUpload.vue';
import EvidenceLinkFields from './EvidenceLinkFields.vue';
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
function selectFiles(next: File[]) {
    const previousIndexes = next.map((file) => form.files.indexOf(file));
    form.file_descriptions = previousIndexes.map(
        (index) => form.file_descriptions[index] ?? '',
    );
    form.file_recommendation_ids = previousIndexes.map(
        (index) => form.file_recommendation_ids[index] ?? [],
    );
    form.files = next;
}
function submit() {
    form.post('/temuan/' + props.finding.public_id + '/bukti', {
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
                ><FileUpload
                    id="evidence-files"
                    aria-describedby="evidence-files-help"
                    accept=".pdf,.png,.jpg,.jpeg,.docx,.xlsx,.csv,.txt"
                    :files="form.files"
                    :max-files="10"
                    :max-mi-b="10"
                    :busy="form.processing"
                    :progress="form.progress?.percentage"
                    :status="
                        form.recentlySuccessful && !form.files.length
                            ? 'Revisi bukti berhasil dikirim.'
                            : undefined
                    "
                    @update:files="selectFiles"
                />
                <p id="evidence-files-help" class="sip-tuntas-muted">
                    Maksimal 10 berkas, masing-masing 10 MiB. Format PDF, PNG,
                    JPG, DOCX, XLSX, CSV, atau TXT.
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
        <EvidenceLinkFields
            v-for="(_, index) in form.links"
            :key="index"
            v-model="form.links[index]"
            :index="index"
            :recommendations="finding.recommendations"
            @remove="form.links.splice(index, 1)"
        />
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
        <div
            v-if="Object.keys(form.errors).length"
            role="alert"
            class="sip-tuntas-notice danger mt-4"
        >
            <p v-for="(error, key) in form.errors" :key="key">{{ error }}</p>
        </div>
    </form>
</template>
