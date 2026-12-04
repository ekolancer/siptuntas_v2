<script setup lang="ts">
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
import { computed, nextTick, ref } from 'vue';
import {
    Eye,
    Building2,
    Users,
    Pencil,
    Trash2,
    Search,
    ShieldCheck,
} from '@lucide/vue';
import { router } from '@inertiajs/vue3';
import Page from '@/components/shared/Page.vue';
import WorkspaceInput from '@/components/shared/WorkspaceInput.vue';
import ActionButton from '@/components/shared/ActionButton.vue';
import ModalDialog from '@/components/shared/WorkspaceDialog.vue';
import Pagination from '@/components/shared/Pagination.vue';
type Unit = {
    id: number;
    parent_id: number | null;
    code: string;
    name: string;
    organization_level: string;
};
type Member = { id: number; name: string; username: string };
type Team = {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
    members: Member[];
    units: Unit[];
};
type Reservation = Unit & {
    team_id: number;
    team_name: string;
    team_code: string;
    team_is_active: boolean;
};
const props = defineProps<{
    teams: {
        data: Team[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    users: Member[];
    units: Unit[];
    unitReservations: Reservation[];
    permissions: { create: boolean; update: boolean; delete: boolean };
}>();
const detailTeam = ref<Team | null>(null);
const detailDialog = ref<InstanceType<typeof ModalDialog>>();
async function showDetail(team: Team) {
    detailTeam.value = team;
    await nextTick();
    detailDialog.value?.showModal();
}
const selected = ref<Team | null>(null);
const code = ref('');
const name = ref('');
const isActive = ref(true);
const members = ref<number[]>([]);
const units = ref<number[]>([]);
const errors = ref<Record<string, string>>({});
function reservationFor(unit: Unit): Reservation | undefined {
    return props.unitReservations.find(
        (entry) =>
            entry.team_id !== selected.value?.id &&
            (entry.id === unit.id ||
                (entry.organization_level === 'eselon1' &&
                    unit.organization_level === 'eselon2' &&
                    unit.parent_id === entry.id) ||
                (unit.organization_level === 'eselon1' &&
                    entry.organization_level === 'eselon2' &&
                    entry.parent_id === unit.id)),
    );
}
const memberSearch = ref('');
const unitSearch = ref('');
const saving = ref(false);
const deleting = ref<number | null>(null);
const deleteTarget = ref<Team | null>(null);
const deleteConfirmation = ref('');
const deleteErrors = ref<Record<string, string>>({});
const deleteDialog = ref<InstanceType<typeof ModalDialog>>();
async function confirmDelete(team: Team) {
    deleteTarget.value = team;
    deleteConfirmation.value = '';
    deleteErrors.value = {};
    await nextTick();
    deleteDialog.value?.showModal();
}
const editor = ref<HTMLElement | null>(null);
const filteredMembers = computed(() =>
    props.users.filter((user) =>
        `${user.name} ${user.username}`
            .toLowerCase()
            .includes(memberSearch.value.toLowerCase()),
    ),
);
const filteredUnits = computed(() =>
    props.units.filter((unit) =>
        `${unit.name} ${unit.code}`
            .toLowerCase()
            .includes(unitSearch.value.toLowerCase()),
    ),
);
function levelLabel(unit: Unit) {
    return unit.organization_level === 'eselon1'
        ? 'Eselon I · termasuk seluruh Eselon II'
        : 'Eselon II';
}
function reset() {
    selected.value = null;
    code.value = '';
    name.value = '';
    isActive.value = true;
    members.value = [];
    units.value = [];
    errors.value = {};
    memberSearch.value = '';
    unitSearch.value = '';
}
function edit(team: Team) {
    selected.value = team;
    code.value = team.code;
    name.value = team.name;
    isActive.value = team.is_active;
    members.value = team.members.map((item) => item.id);
    units.value = team.units.map((item) => item.id);
    errors.value = {};
    editor.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
function submit() {
    if (saving.value) return;
    saving.value = true;
    router.visit(
        selected.value
            ? `/administrasi/tim-verif/${selected.value.id}`
            : '/administrasi/tim-verif',
        {
            method: selected.value ? 'put' : 'post',
            data: {
                code: code.value,
                name: name.value,
                is_active: isActive.value,
                members: members.value,
                units: units.value,
            },
            onError: (value) => {
                errors.value = value as Record<string, string>;
            },
            onSuccess: reset,
            onFinish: () => {
                saving.value = false;
            },
        },
    );
}
function remove() {
    const team = deleteTarget.value;
    if (
        !team ||
        deleting.value !== null ||
        deleteConfirmation.value !== 'HAPUS'
    )
        return;
    deleting.value = team.id;
    router.delete(`/administrasi/tim-verif/${team.id}`, {
        data: { confirmation: deleteConfirmation.value },
        onSuccess: () => {
            deleteDialog.value?.close();
            if (selected.value?.id === team.id) reset();
        },
        onError: (value) => {
            deleteErrors.value = value as Record<string, string>;
        },
        onFinish: () => {
            deleting.value = null;
        },
    });
}
</script>
<template>
    <Page
        title="Tim Verifikator"
        description="Kelola anggota tim dan unit kerja yang menjadi cakupan pemeriksaannya."
        :errors="errors"
    >
        <div class="team-workspace">
            <section
                v-if="permissions.create || selected"
                ref="editor"
                class="team-editor"
                aria-labelledby="team-form-title"
            >
                <header class="section-heading">
                    <div>
                        <h2 id="team-form-title">
                            {{ selected ? 'Ubah tim' : 'Buat tim baru' }}
                        </h2>
                        <p>
                            {{
                                selected
                                    ? 'Perbarui anggota dan cakupan pemeriksaan tim.'
                                    : 'Tentukan identitas, anggota, dan cakupan tim.'
                            }}
                        </p>
                    </div>
                </header>
                <form @submit.prevent="submit" :aria-busy="saving">
                    <fieldset :disabled="saving">
                        <legend>Identitas tim</legend>
                        <div class="identity-fields">
                            <label
                                >Kode tim
                                <span class="required-label">Wajib</span
                                ><WorkspaceInput
                                    v-model="code"
                                    required
                                    maxlength="100"
                                    placeholder="Contoh: TIM-VERIF-01"
                                    :aria-invalid="Boolean(errors.code)"
                                /><small
                                    >Gunakan huruf, angka, tanda hubung, atau
                                    garis bawah.</small
                                ></label
                            ><label
                                >Nama tim
                                <span class="required-label">Wajib</span
                                ><WorkspaceInput
                                    v-model="name"
                                    required
                                    maxlength="255"
                                    placeholder="Nama tim verifikator"
                                    :aria-invalid="Boolean(errors.name)"
                            /></label>
                        </div>
                        <label class="team-active-toggle"
                            ><WorkspaceInput
                                v-model="isActive"
                                type="checkbox"
                            /><span
                                ><strong>Tim aktif</strong
                                ><small
                                    >Anggota memperoleh akses sesuai unit yang
                                    ditugaskan.</small
                                ></span
                            ></label
                        >
                        <p v-if="!isActive" class="inline-note">
                            Tim nonaktif tidak memberikan akses laporan.
                            Penugasan unit tetap tercatat pada tim.
                        </p>
                    </fieldset>
                    <fieldset :disabled="saving">
                        <legend>
                            Anggota tim
                            <span class="selection-count"
                                >{{ members.length }} dipilih</span
                            >
                        </legend>
                        <p class="field-help">
                            Pilih akun aktif dengan role Verifikator dan cakupan
                            Tim Verifikator.
                        </p>
                        <div class="picker-search">
                            <Search
                                :size="17"
                                aria-hidden="true"
                            /><WorkspaceInput
                                v-model="memberSearch"
                                aria-label="Cari anggota tim"
                                placeholder="Cari nama atau username"
                            />
                        </div>
                        <div class="option-list">
                            <label
                                v-for="user in filteredMembers"
                                :key="user.id"
                                class="pick-option"
                                :class="{
                                    'is-selected': members.includes(user.id),
                                }"
                                ><WorkspaceInput
                                    v-model="members"
                                    type="checkbox"
                                    :value="user.id"
                                /><span
                                    ><strong>{{ user.name }}</strong
                                    ><small>@{{ user.username }}</small></span
                                ></label
                            >
                            <p
                                v-if="!filteredMembers.length"
                                class="picker-empty"
                            >
                                {{
                                    users.length
                                        ? 'Tidak ada akun yang cocok dengan pencarian.'
                                        : 'Belum ada akun Verifikator yang memenuhi syarat. Atur role dan cakupan akun melalui Akun Pengguna.'
                                }}
                            </p>
                        </div>
                    </fieldset>
                    <fieldset :disabled="saving">
                        <legend>
                            Unit yang ditangani
                            <span class="selection-count"
                                >{{ units.length }} dipilih</span
                            >
                        </legend>
                        <p class="field-help">
                            Pilih Eselon I untuk seluruh unit di bawahnya, atau
                            pilih Eselon II tertentu. Minimal satu unit.
                        </p>
                        <div class="picker-search">
                            <Search
                                :size="17"
                                aria-hidden="true"
                            /><WorkspaceInput
                                v-model="unitSearch"
                                aria-label="Cari unit yang ditangani"
                                placeholder="Cari nama atau kode unit"
                            />
                        </div>
                        <div class="option-list unit-options">
                            <label
                                v-for="unit in filteredUnits"
                                :key="unit.id"
                                class="pick-option"
                                :class="{
                                    'is-selected': units.includes(unit.id),
                                    'is-reserved':
                                        Boolean(reservationFor(unit)) &&
                                        !units.includes(unit.id),
                                }"
                                ><WorkspaceInput
                                    v-model="units"
                                    type="checkbox"
                                    :value="unit.id"
                                    :disabled="
                                        Boolean(reservationFor(unit)) &&
                                        !units.includes(unit.id)
                                    "
                                /><span
                                    ><strong>{{ unit.name }}</strong
                                    ><small>{{ levelLabel(unit) }}</small
                                    ><small
                                        v-if="reservationFor(unit)"
                                        class="reservation-note"
                                        >Ditangani
                                        {{ reservationFor(unit)?.team_name
                                        }}{{
                                            reservationFor(unit)?.team_is_active
                                                ? ''
                                                : ' (nonaktif)'
                                        }}</small
                                    ></span
                                ></label
                            >
                            <p
                                v-if="!filteredUnits.length"
                                class="picker-empty"
                            >
                                {{
                                    props.units.length
                                        ? 'Tidak ada unit yang cocok dengan pencarian.'
                                        : 'Belum ada unit Eselon I atau II yang aktif.'
                                }}
                            </p>
                        </div>
                        <div class="scope-note">
                            <ShieldCheck :size="17" aria-hidden="true" />
                            <p>
                                Unit yang sudah dicakup tim lain tidak dapat
                                dipilih.
                            </p>
                        </div>
                    </fieldset>
                    <footer class="editor-actions">
                        <ActionButton
                            type="submit"
                            :disabled="saving || deleting !== null"
                            >{{
                                saving
                                    ? 'Menyimpan…'
                                    : selected
                                      ? 'Simpan perubahan'
                                      : 'Buat tim'
                            }}</ActionButton
                        ><ActionButton
                            v-if="selected"
                            type="button"
                            variant="secondary"
                            :disabled="saving"
                            @click="reset"
                            >Batal</ActionButton
                        >
                    </footer>
                </form>
            </section>
            <section class="team-directory" aria-labelledby="team-list-title">
                <header class="section-heading">
                    <div>
                        <h2 id="team-list-title">Daftar tim</h2>
                        <p>Anggota dan cakupan akses setiap tim.</p>
                    </div>
                    <span class="count-label"
                        >{{ teams.data.length }} tim pada halaman ini</span
                    >
                </header>
                <div v-if="!teams.data.length" class="team-empty">
                    <Users :size="32" aria-hidden="true" />
                    <h3>Belum ada tim verifikator</h3>
                    <p>
                        {{
                            permissions.create
                                ? 'Buat tim, pilih anggota, lalu tentukan unit kerja yang ditangani.'
                                : 'Tim yang sudah dibuat akan ditampilkan di sini.'
                        }}
                    </p>
                </div>
                <article
                    v-for="team in teams.data"
                    :key="team.id"
                    class="team-row"
                    :class="{ 'is-editing': selected?.id === team.id }"
                >
                    <div class="team-row-heading">
                        <div class="team-identity">
                            <span class="team-icon"
                                ><Users :size="20" aria-hidden="true"
                            /></span>
                            <div>
                                <h3>{{ team.name }}</h3>
                                <span class="team-code">{{ team.code }}</span>
                            </div>
                        </div>
                        <span
                            class="team-status"
                            :class="{ 'is-active': team.is_active }"
                            >{{ team.is_active ? 'Aktif' : 'Nonaktif' }}</span
                        >
                    </div>
                    <div class="team-summary-table">
                        <div class="team-summary-cell">
                            <span>Anggota</span
                            ><strong>{{ team.members.length }}</strong>
                        </div>
                        <div class="team-summary-cell">
                            <span>Unit kerja</span
                            ><strong>{{ team.units.length }}</strong>
                        </div>
                        <div class="team-summary-cell">
                            <span>Aksi</span>
                            <div class="team-icon-actions">
                                <button
                                    type="button"
                                    :aria-label="`Lihat detail tim ${team.name}`"
                                    title="Lihat detail"
                                    @click="showDetail(team)"
                                >
                                    <Eye :size="17" aria-hidden="true" />
                                </button>
                                <button
                                    v-if="permissions.update"
                                    type="button"
                                    :disabled="saving"
                                    :aria-label="`Ubah tim ${team.name}`"
                                    title="Ubah tim"
                                    @click="edit(team)"
                                >
                                    <Pencil :size="17" aria-hidden="true" />
                                </button>
                                <button
                                    v-if="permissions.delete"
                                    type="button"
                                    class="delete-team"
                                    :disabled="deleting !== null || saving"
                                    :aria-label="`Hapus tim ${team.name}`"
                                    :title="
                                        deleting === team.id
                                            ? 'Menghapus…'
                                            : 'Hapus tim'
                                    "
                                    @click="confirmDelete(team)"
                                >
                                    <Trash2 :size="17" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </div>
                    <p v-if="selected?.id === team.id" class="editing-label">
                        Sedang diubah
                    </p>
                </article>
                <Pagination :links="teams.links" />
            </section>
        </div>
        <ModalDialog ref="deleteDialog" title="Hapus tim verifikator" compact>
            <template #icon><Trash2 :size="20" aria-hidden="true" /></template>
            <form
                class="team-delete-form"
                :aria-busy="deleting !== null"
                @submit.prevent="remove"
            >
                <div class="team-delete-target">
                    <span>Tim yang akan dihapus</span
                    ><strong>{{ deleteTarget?.name }}</strong
                    ><small>{{ deleteTarget?.code }}</small>
                </div>
                <div class="team-delete-warning" role="note">
                    <p>
                        Keanggotaan dan penugasan unit akan dihapus. Anggota
                        kehilangan akses laporan yang diberikan melalui tim ini.
                    </p>
                    <p>
                        Laporan dan riwayat pemeriksaan tetap tersimpan.
                        Penghapusan tim tidak dapat dibatalkan.
                    </p>
                </div>
                <div class="sip-tuntas-field">
                    <label for="team-delete-confirmation"
                        >Ketik HAPUS untuk mengonfirmasi</label
                    ><WorkspaceInput
                        id="team-delete-confirmation"
                        v-model="deleteConfirmation"
                        required
                        pattern="HAPUS"
                        autocomplete="off"
                        :spellcheck="false"
                        :disabled="deleting !== null"
                    />
                </div>
                <ValidationSummary :errors="deleteErrors" />
                <footer class="team-delete-actions">
                    <ActionButton
                        type="button"
                        variant="secondary"
                        :disabled="deleting !== null"
                        @click="deleteDialog?.close()"
                        >Batal</ActionButton
                    ><ActionButton
                        type="submit"
                        variant="danger"
                        :disabled="
                            deleting !== null || deleteConfirmation !== 'HAPUS'
                        "
                        >{{
                            deleting !== null ? 'Menghapus…' : 'Hapus permanen'
                        }}</ActionButton
                    >
                </footer>
            </form>
        </ModalDialog>
        <ModalDialog
            ref="detailDialog"
            title="Detail tim verifikator"
            description="Daftar anggota dan unit kerja yang ditangani tim."
        >
            <template #icon><Users :size="21" aria-hidden="true" /></template>
            <div v-if="detailTeam" class="team-detail-content">
                <header class="team-detail-heading">
                    <div>
                        <h3>{{ detailTeam.name }}</h3>
                        <p>{{ detailTeam.code }}</p>
                    </div>
                    <span
                        class="team-status"
                        :class="{ 'is-active': detailTeam.is_active }"
                        >{{ detailTeam.is_active ? 'Aktif' : 'Nonaktif' }}</span
                    >
                </header>
                <section
                    class="team-detail-section"
                    aria-labelledby="detail-members-title"
                >
                    <h3 id="detail-members-title">
                        <Users :size="18" aria-hidden="true" />Anggota tim
                        <span>{{ detailTeam.members.length }}</span>
                    </h3>
                    <ul>
                        <li
                            v-for="member in detailTeam.members"
                            :key="member.id"
                        >
                            <strong>{{ member.name }}</strong
                            ><small>@{{ member.username }}</small>
                        </li>
                    </ul>
                    <p v-if="!detailTeam.members.length" class="muted-copy">
                        Belum ada anggota pada tim ini.
                    </p>
                </section>
                <section
                    class="team-detail-section"
                    aria-labelledby="detail-units-title"
                >
                    <h3 id="detail-units-title">
                        <Building2 :size="18" aria-hidden="true" />Unit yang
                        ditangani <span>{{ detailTeam.units.length }}</span>
                    </h3>
                    <ul>
                        <li v-for="unit in detailTeam.units" :key="unit.id">
                            <strong>{{ unit.name }}</strong
                            ><small>{{ levelLabel(unit) }}</small>
                        </li>
                    </ul>
                    <p v-if="!detailTeam.units.length" class="muted-copy">
                        Belum ada unit yang ditugaskan.
                    </p>
                </section>
                <footer class="team-detail-footer">
                    <ActionButton
                        variant="secondary"
                        @click="detailDialog?.close()"
                        >Tutup</ActionButton
                    >
                </footer>
            </div>
        </ModalDialog>
    </Page>
</template>

<style scoped>
.team-delete-form {
    display: grid;
    gap: 1.25rem;
}
.team-delete-target {
    display: grid;
    gap: 0.25rem;
    overflow-wrap: anywhere;
}
.team-delete-target span,
.team-delete-target small {
    color: var(--muted-foreground);
    font-size: 0.8125rem;
}
.team-delete-target strong {
    font-size: 1rem;
    font-weight: 650;
}
.team-delete-warning {
    display: grid;
    gap: 0.5rem;
    border: 1px solid var(--destructive-border);
    background: var(--destructive-surface);
    border-radius: 0.625rem;
    padding: 1rem;
    font-size: 0.8125rem;
}
.team-delete-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 0.5rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
}

.team-workspace {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
    gap: 1.5rem;
    align-items: start;
}
.team-directory,
.team-editor {
    min-width: 0;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 1rem;
    overflow: hidden;
}
.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: start;
    gap: 1rem;
    padding: 1.5rem;
    border-bottom: 1px solid var(--border);
}
.team-editor > .section-heading {
    background: var(--brand-accent-surface);
}
.team-directory > .section-heading {
    background: var(--info-surface);
}
.section-heading h2 {
    font-size: 1.125rem;
    font-weight: 650;
}
.section-heading p,
.field-help,
.muted-copy,
.count-label,
.team-code {
    color: var(--muted-foreground);
    font-size: 0.8125rem;
}
.section-heading p {
    margin-top: 0.25rem;
}
.count-label {
    text-align: right;
    max-width: 9rem;
}
.team-row {
    padding: 1rem 1.25rem;
    border-bottom: 1px solid var(--border);
}
.team-row.is-editing {
    background: var(--muted);
}
.team-row-heading,
.team-identity {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.team-row-heading {
    justify-content: space-between;
    align-items: start;
}
.team-identity {
    min-width: 0;
}
.team-identity h3 {
    font-size: 1rem;
    font-weight: 650;
    line-height: 1.4;
}
.team-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 0.75rem;
    background: var(--info-surface);
    color: var(--info-foreground);
}
.team-status {
    flex-shrink: 0;
    border: 1px solid var(--border);
    border-radius: 0.375rem;
    padding: 0.125rem 0.5rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.team-status.is-active {
    background: var(--success-surface);
    color: var(--success-foreground);
    border-color: var(--success-border);
}
.team-summary-table {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    width: 100%;
    margin-top: 0.875rem;
    border: 1px solid var(--border);
    border-radius: 0.625rem;
    overflow: hidden;
}
.team-summary-cell {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 0.25rem;
    padding: 0.625rem 0.75rem;
    min-width: 0;
    background: var(--info-surface);
}
.team-summary-cell + .team-summary-cell {
    border-left: 1px solid var(--border);
}
.team-summary-cell > span {
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.team-summary-cell > strong {
    color: var(--info-foreground);
    font-size: 1rem;
    font-weight: 650;
}
.team-icon-actions {
    display: flex;
    gap: 0.125rem;
}
.team-icon-actions button {
    display: grid;
    place-items: center;
    width: 2.25rem;
    height: 2.25rem;
    border-radius: 0.375rem;
    color: var(--foreground);
}
.team-icon-actions button:first-child {
    color: var(--info-foreground);
    background: var(--info-surface);
}
.team-icon-actions button:hover:not(:disabled) {
    background: var(--muted);
}
.team-icon-actions button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.editing-label {
    color: var(--primary);
    font-size: 0.75rem;
    margin-top: 0.5rem;
}
.team-detail-content {
    padding: 0.25rem;
}
.team-detail-heading {
    background: var(--info-surface);
    border-radius: 0.75rem;
    padding: 1rem;
    margin-bottom: 1rem;
    display: flex;
    justify-content: space-between;
    align-items: start;
    gap: 1rem;
}
.team-detail-heading h3 {
    font-size: 1.125rem;
    font-weight: 650;
}
.team-detail-heading p {
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    margin-top: 0.25rem;
}
.team-detail-section {
    padding-block: 1.25rem;
    border-top: 1px solid var(--border);
}
.team-detail-section h3 {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 650;
    font-size: 0.875rem;
    margin-bottom: 0.75rem;
}
.team-detail-section h3 span {
    margin-left: auto;
    color: var(--info-foreground);
    background: var(--info-surface);
    border-radius: 0.375rem;
    padding: 0.125rem 0.5rem;
    font-weight: 600;
}
.team-detail-section ul {
    list-style: none;
    padding: 0;
}
.team-detail-section li {
    display: grid;
    gap: 0.125rem;
    padding-block: 0.625rem;
}
.team-detail-section li + li {
    border-top: 1px solid var(--border);
}
.team-detail-section li strong {
    font-size: 0.875rem;
    font-weight: 500;
}
.team-detail-section li small {
    font-size: 0.8125rem;
    color: var(--muted-foreground);
}
.team-detail-footer {
    display: flex;
    justify-content: flex-end;
    border-top: 1px solid var(--border);
    padding-top: 1rem;
}
@media (max-width: 420px) {
    .team-summary-cell {
        padding: 0.5rem;
    }
    .team-icon-actions button {
        width: 2rem;
        height: 2.25rem;
    }
}
.team-icon-actions button.delete-team {
    color: var(--destructive);
}
.team-empty {
    display: grid;
    justify-items: start;
    gap: 0.75rem;
    padding: 2rem 1.5rem;
}
.team-empty svg {
    color: var(--muted-foreground);
}
.team-empty h3 {
    font-size: 1rem;
    font-weight: 600;
}
.team-empty p {
    color: var(--muted-foreground);
    max-width: 38ch;
}
.team-editor {
    scroll-margin-top: 1.5rem;
}
.team-editor fieldset {
    min-width: 0;
    margin: 0;
    padding: 1.5rem;
    border: 0;
    border-bottom: 1px solid var(--border);
}
.team-editor legend {
    float: left;
    width: 100%;
    margin-bottom: 0.75rem;
    font-size: 0.9375rem;
    font-weight: 650;
}
.team-editor legend + * {
    clear: both;
}
.identity-fields {
    display: grid;
    gap: 1rem;
}
.identity-fields label {
    display: grid;
    gap: 0.375rem;
    font-size: 0.8125rem;
    font-weight: 600;
}
.identity-fields small,
.required-label {
    font-size: 0.75rem;
    font-weight: 400;
    color: var(--muted-foreground);
}
.required-label {
    display: none;
}
.team-active-toggle {
    display: flex;
    gap: 0.75rem;
    align-items: start;
    margin-top: 1.25rem;
    cursor: pointer;
}
.team-active-toggle span,
.pick-option span {
    display: grid;
    gap: 0.125rem;
    min-width: 0;
}
.team-active-toggle strong {
    font-size: 0.8125rem;
    font-weight: 600;
}
.team-active-toggle small {
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.team-workspace input[type='checkbox'] {
    flex: 0 0 auto;
    width: 1rem;
    height: 1rem;
    margin-top: 0.25rem;
    accent-color: var(--primary);
}
.selection-count {
    float: right;
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--muted-foreground);
}
.field-help {
    margin-bottom: 0.75rem;
    line-height: 1.6;
}
.picker-search {
    position: relative;
    margin-bottom: 0.75rem;
}
.picker-search > svg {
    position: absolute;
    left: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--muted-foreground);
    pointer-events: none;
}
.picker-search :deep(input) {
    width: 100%;
    padding-left: 2.25rem;
}
.option-list {
    max-height: 16rem;
    overflow-y: auto;
    overscroll-behavior: contain;
    border: 1px solid var(--border);
    border-radius: 0.625rem;
    scrollbar-color: var(--border) var(--card);
}
.unit-options {
    max-height: 22rem;
}
.pick-option {
    display: flex;
    align-items: start;
    gap: 0.75rem;
    padding: 0.75rem;
    cursor: pointer;
    border-bottom: 1px solid var(--border);
    transition: background-color 0.15s ease;
}
.pick-option:last-child {
    border-bottom: 0;
}
.pick-option:hover,
.pick-option.is-selected {
    background: var(--muted);
}
.pick-option strong {
    font-size: 0.8125rem;
    font-weight: 500;
    line-height: 1.5;
}
.pick-option small {
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.pick-option.is-reserved {
    cursor: not-allowed;
    background: var(--background);
}
.pick-option.is-reserved strong {
    color: var(--muted-foreground);
}
.pick-option .reservation-note {
    color: var(--foreground);
}
.picker-empty {
    padding: 1rem;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
}
.scope-note {
    display: flex;
    gap: 0.5rem;
    align-items: start;
    margin-top: 0.75rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.scope-note svg {
    flex-shrink: 0;
    margin-top: 0.125rem;
}
.inline-note {
    margin-top: 0.75rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.editor-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    padding: 1.25rem 1.5rem;
    background: var(--muted);
}
@media (max-width: 1100px) {
    .team-workspace {
        grid-template-columns: minmax(0, 1fr);
    }
}
@media (max-width: 540px) {
    .section-heading,
    .team-row,
    .team-editor fieldset {
        padding: 1.125rem;
    }
    .section-heading {
        flex-direction: column;
        gap: 0.5rem;
    }
    .count-label {
        max-width: none;
        text-align: left;
    }
    .editor-actions {
        padding: 1.125rem;
    }
    .team-row-heading {
        flex-wrap: wrap;
    }
}
@media (prefers-reduced-motion: reduce) {
    .pick-option {
        transition: none;
    }
}
</style>
