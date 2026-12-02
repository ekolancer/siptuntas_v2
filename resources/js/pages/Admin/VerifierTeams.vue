<script setup lang="ts">
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Page from '@/components/shared/Page.vue';
import WorkspaceInput from '@/components/shared/WorkspaceInput.vue';
import ActionButton from '@/components/shared/ActionButton.vue';
import Pagination from '@/components/shared/Pagination.vue';
type Unit = { id: number; parent_id: number | null; code: string; name: string; organization_level: string };
type Member = { id: number; name: string; username: string };
type Team = { id: number; code: string; name: string; is_active: boolean; members: Member[]; units: Unit[] };
type Reservation = Unit & { team_id: number; team_name: string; team_code: string; team_is_active: boolean };
const props = defineProps<{ teams: { data: Team[]; links: { url: string | null; label: string; active: boolean }[] }; users: Member[]; units: Unit[]; unitReservations: Reservation[]; permissions: { create: boolean; update: boolean; delete: boolean } }>();
const selected = ref<Team | null>(null); const code = ref(''); const name = ref(''); const isActive = ref(true); const members = ref<number[]>([]); const units = ref<number[]>([]); const errors = ref<Record<string, string>>({});
function reservationFor(unit: Unit): Reservation | undefined {
  return props.unitReservations.find((entry) => entry.team_id !== selected.value?.id && (entry.id === unit.id || (entry.organization_level === 'eselon1' && unit.organization_level === 'eselon2' && unit.parent_id === entry.id) || (unit.organization_level === 'eselon1' && entry.organization_level === 'eselon2' && entry.parent_id === unit.id)));
}
function reset() { selected.value = null; code.value = ''; name.value = ''; isActive.value = true; members.value = []; units.value = []; errors.value = {}; }
function edit(team: Team) { selected.value = team; code.value = team.code; name.value = team.name; isActive.value = team.is_active; members.value = team.members.map((item) => item.id); units.value = team.units.map((item) => item.id); errors.value = {}; }
function submit() { router.visit(selected.value ? `/administrasi/verifier-teams/${selected.value.id}` : '/administrasi/verifier-teams', { method: selected.value ? 'put' : 'post', data: { code: code.value, name: name.value, is_active: isActive.value, members: members.value, units: units.value }, onError: (value) => { errors.value = value as Record<string, string>; }, onSuccess: reset }); }
function remove(team: Team) { if (window.confirm(`Hapus tim “${team.name}”? Anggota kehilangan cakupan akses dari tim ini. Laporan dan riwayat pemeriksaan tidak dihapus.`)) router.delete(`/administrasi/verifier-teams/${team.id}`, { data: { confirmation: 'HAPUS' } }); }
</script>
<template>
  <Page title="Tim Verifikator" description="Atur anggota dan cakupan unit yang dapat diperiksa setiap tim.">
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
      <section class="rounded-xl border bg-card p-5"><div class="mb-4 flex justify-between"><h2 class="text-lg font-semibold">Daftar tim</h2><span>{{ teams.data.length }} tim</span></div><p v-if="!teams.data.length" class="py-10 text-center text-muted-foreground">Belum ada tim verifikator.</p>
        <article v-for="team in teams.data" :key="team.id" class="mb-3 rounded-lg border p-4"><div class="flex justify-between gap-4"><div><h3 class="font-semibold">{{ team.name }} <span class="text-sm text-muted-foreground">({{ team.code }})</span></h3><p class="text-sm">{{ team.is_active ? 'Aktif' : 'Nonaktif' }} · {{ team.members.length }} anggota · {{ team.units.length }} unit</p></div><div class="flex gap-2"><ActionButton v-if="permissions.update" variant="secondary" @click="edit(team)">Ubah</ActionButton><ActionButton v-if="permissions.delete" variant="danger" @click="remove(team)">Hapus</ActionButton></div></div><p class="mt-2 text-sm text-muted-foreground">Anggota: {{ team.members.map((item) => item.name).join(', ') || 'Belum ada' }}</p><p class="text-sm text-muted-foreground">Unit: {{ team.units.map((item) => item.name + ' (' + item.organization_level + ')').join(', ') || 'Belum ada' }}</p></article>
        <Pagination :links="teams.links" />
      </section>
      <section v-if="permissions.create || selected" class="h-fit rounded-xl border bg-card p-5"><h2 class="mb-4 text-lg font-semibold">{{ selected ? 'Ubah tim' : 'Buat tim' }}</h2><div class="space-y-4">
        <label class="block text-sm font-medium">Kode tim<WorkspaceInput v-model="code" class="mt-1" /><span v-if="errors.code" class="mt-1 block text-sm text-destructive">{{ errors.code }}</span></label><label class="block text-sm font-medium">Nama tim<WorkspaceInput v-model="name" class="mt-1" /><span v-if="errors.name" class="mt-1 block text-sm text-destructive">{{ errors.name }}</span></label><label class="flex items-center gap-2 text-sm"><input v-model="isActive" type="checkbox"> Aktif</label>
        <fieldset><legend class="mb-2 text-sm font-medium">Anggota (akun Verifikator aktif)</legend><p v-if="errors.members" class="mb-2 text-sm text-destructive">{{ errors.members }}</p><label v-for="user in users" :key="user.id" class="flex gap-2 py-1 text-sm"><input v-model="members" type="checkbox" :value="user.id">{{ user.name }} · {{ user.username }}</label></fieldset>
        <fieldset><legend class="mb-2 text-sm font-medium">Unit yang ditangani</legend><p class="mb-2 text-xs text-muted-foreground">Eselon I mencakup seluruh Eselon II di bawahnya.</p><p v-if="errors.units" class="mb-2 text-sm text-destructive">{{ errors.units }}</p><label v-for="unit in props.units" :key="unit.id" class="flex gap-2 py-1 text-sm" :class="reservationFor(unit) && !units.includes(unit.id) ? 'cursor-not-allowed text-muted-foreground opacity-70' : ''"><input v-model="units" type="checkbox" :value="unit.id" :disabled="Boolean(reservationFor(unit)) && !units.includes(unit.id)"><span>{{ unit.name }} · {{ unit.organization_level }}<small v-if="reservationFor(unit)" class="ml-1">— dicakup {{ reservationFor(unit)?.team_name }}{{ reservationFor(unit)?.team_is_active ? '' : ' (nonaktif)' }}</small></span></label></fieldset>
        <div class="flex gap-2"><ActionButton v-if="permissions.create || selected" @click="submit">{{ selected ? 'Simpan perubahan' : 'Buat tim' }}</ActionButton><ActionButton v-if="selected" variant="secondary" @click="reset">Batal</ActionButton></div>
      </div></section>
    </div>
  </Page>
</template>
