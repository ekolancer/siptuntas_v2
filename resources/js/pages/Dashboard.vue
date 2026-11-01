<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Page from '@/components/sip-tuntas/Page.vue';
import DataTable from '@/components/sip-tuntas/DataTable.vue';
import ContentSection from '@/components/sip-tuntas/ContentSection.vue';
import StatusBadge from '@/components/sip-tuntas/StatusBadge.vue';
import StatItem from '@/components/sip-tuntas/StatItem.vue';
import ActionButton from '@/components/sip-tuntas/ActionButton.vue';
import { money, useAccess } from '@/composables/useAccess';
withDefaults(
    defineProps<{
        accessPending?: boolean;
        summary?: {
            reports: number;
            findings: number;
            completed: number;
            pending: number;
            recognized: string | null;
            remaining: string | null;
            unfinalized: number;
        };
        sources?: { source: string; count: number }[];
        recentFindings?: {
            id: number;
            title: string;
            business_status: string;
            report_title: string;
            source: string;
            unit_name: string;
        }[];
    }>(),
    { accessPending: false, sources: () => [], recentFindings: () => [] },
);
const { can } = useAccess();
</script>
<template>
    <Page
        :title="
            accessPending
                ? 'Dashboard akun'
                : summary
                  ? 'Dashboard tindak lanjut'
                  : 'Dashboard administrasi'
        "
        description="Ringkasan data sesuai permission dan cakupan penugasan Anda."
        ><template #actions
            ><ActionButton variant="primary" as-child v-if="can('reports.view')"
                ><Link href="/reports"
                    >Buka laporan pemeriksaan</Link
                ></ActionButton
            ></template
        ><ContentSection
            v-if="accessPending"
            title="Penugasan akses belum tersedia"
        >
            <p class="sip-tuntas-muted">
                Akun Anda berhasil masuk. Pengelola akses perlu menetapkan peran
                dan cakupan penugasan aktif sebelum Anda dapat menggunakan
                laporan, temuan, atau menu kerja lainnya.
            </p>
            <p class="sip-tuntas-muted mt-2">
                Hubungi pengelola akses untuk mengaktifkan penugasan akun Anda.
            </p> </ContentSection
        ><template v-if="summary"
            ><div class="sip-tuntas-stats">
                <StatItem label="Laporan terlihat" :value="summary.reports" />
                <StatItem label="Temuan" :value="summary.findings" />
                <StatItem label="Temuan final SS" :value="summary.completed" />
                <StatItem label="Masih dipantau" :value="summary.pending" />
            </div>
            <ContentSection title="Posisi nilai keuangan">
                <dl class="sip-tuntas-definition">
                    <div>
                        <dt>Nilai diakui final berlaku</dt>
                        <dd>{{ money(summary.recognized) }}</dd>
                    </div>
                    <div>
                        <dt>Sisa dari penilaian final berlaku</dt>
                        <dd>{{ money(summary.remaining) }}</dd>
                    </div>
                    <div>
                        <dt>Temuan belum mempunyai final berlaku</dt>
                        <dd>{{ summary.unfinalized }} temuan</dd>
                    </div>
                </dl>
                <p class="sip-tuntas-muted mt-4">
                    Nominal pengajuan dan review belum menjadi pengakuan final.
                    Bagian yang belum final tidak dianggap selesai atau bersisa
                    nol.
                </p>
            </ContentSection></template
        >
        <ContentSection v-if="sources.length" title="Temuan menurut sumber">
            <div class="sip-tuntas-actions">
                <ActionButton
                    variant="secondary"
                    as-child
                    v-for="item in sources"
                    :key="item.source"
                    ><Link :href="'/reports?source=' + item.source"
                        >{{ item.source }} · {{ item.count }} temuan</Link
                    ></ActionButton
                >
            </div>
        </ContentSection>
        <ContentSection
            v-if="can('findings.view')"
            title="Temuan terbaru dalam cakupan Anda"
        >
            <DataTable
                caption="Temuan terbaru dalam cakupan Anda"
                :column-count="4"
                :empty="recentFindings.length === 0"
                empty-text="Belum ada temuan yang dapat ditampilkan dalam cakupan Anda."
                ><template #header>
                    <th scope="col">Temuan dan laporan</th>
                    <th scope="col">Sumber</th>
                    <th scope="col">Unit diperiksa</th>
                    <th scope="col">Status Rekomendasi</th>
                </template>
                <tr v-for="item in recentFindings" :key="item.id">
                    <td>
                        <Link
                            class="sip-tuntas-link"
                            :href="'/findings/' + item.id"
                            >{{ item.title }}</Link
                        >
                        <p class="sip-tuntas-muted mt-1">
                            {{ item.report_title }}
                        </p>
                    </td>
                    <td>{{ item.source }}</td>
                    <td>{{ item.unit_name }}</td>
                    <td>
                        <span
                            class="sip-tuntas-badge"
                            :data-status="item.business_status"
                            >{{ item.business_status }}</span
                        >
                    </td>
                </tr>
            </DataTable>
        </ContentSection>
        <ContentSection
            v-if="!accessPending && !can('findings.view')"
            title="Ruang kerja Anda"
        >
            <p class="sip-tuntas-muted">
                Gunakan menu yang tersedia untuk mengelola akun, master
                organisasi, atau konfigurasi sesuai kewenangan Anda.
            </p>
        </ContentSection></Page
    >
</template>
