<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/WorkspaceInput.vue';
import FormSelect from '@/components/sip-tuntas/WorkspaceSelect.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { computed, ref, watch } from 'vue';
import { router, useForm, useHttp } from '@inertiajs/vue3';
import Page from '@/components/sip-tuntas/Page.vue';
import FormField from '@/components/sip-tuntas/FormField.vue';
import ModalDialog from '@/components/sip-tuntas/WorkspaceDialog.vue';
import { auditModules } from '@/lib/auditPresentation';
import AuditTrailTable from '@/components/sip-tuntas/AuditTrailTable.vue';
import DataTable from '@/components/sip-tuntas/DataTable.vue';
import ActionButton from '@/components/sip-tuntas/ActionButton.vue';
import AdminRowActions from '@/components/sip-tuntas/AdminRowActions.vue';
import Pagination from '@/components/sip-tuntas/Pagination.vue';
import WorkspaceValue from '@/components/sip-tuntas/WorkspaceValue.vue';
import { dateTime } from '@/composables/useAccess';
import { LayoutGrid, List, Info, Plus, Download, ShieldCheck, KeyRound, LockKeyhole, ShieldOff, Archive, ChevronDown, Search, UserRound, Mail, Building2, CalendarDays, SquarePen, FileText } from '@lucide/vue';
type Option = { value: string | number; label: string };
type Field = {
    name: string;
    label: string;
    type: string;
    required?: boolean;
    options?: Option[];
};
type Row = Record<string, unknown> & { id: number };
type Permission = {
    id: number;
    code: string;
    module?: string;
    description?: string;
};
type Value = string | number | boolean | null | File;
const props = defineProps<{
    resource: string;
    title: string;
    fields: Field[];
    records: {
        data: Row[];
        links: [];
        total?: number;
        from?: number | null;
        to?: number | null;
    };
    options?: {
        roles?: { id: number; name: string }[];
        permissions?: { id: number; code: string; module?: string; description?: string }[];
        units?: { id: number; name: string }[];
        employees?: { id: number; name: string }[];
    };
    permissions: {
        create?: boolean;
        update?: boolean;
        archive?: boolean;
        assignAccess?: boolean;
        rolePermissions?: boolean;
        resetPassword?: boolean;
        resetTotp?: boolean;
        export?: boolean;
    };
    baseUrl: string;
    filters?: Record<string, string>;
    downloadCSV?: string;
}>();
const resourceGuides: Record<string, { title: string; description: string }> = {
    organizations: { title: 'Struktur organisasi', description: 'Unit organisasi menjadi dasar penempatan pegawai dan pembatasan cakupan akses.' },
    employees: { title: 'Data pegawai sebagai sumber identitas', description: 'Lengkapi identitas dan penempatan pegawai sebelum menautkannya ke akun pengguna atau riwayat diklat.' },
    trainings: { title: 'Rekam pengembangan kompetensi', description: 'Hubungkan kegiatan diklat dengan pegawai yang mengikuti dan sertifikat pendukungnya.' },
    users: { title: 'Identitas, role, dan cakupan akses', description: 'Akun terhubung ke pegawai. Role menentukan tindakan yang diizinkan, sedangkan cakupan menentukan data yang dapat diakses.' },
    roles: { title: 'Permission menentukan kewenangan', description: 'Kelompokkan tindakan ke dalam role sesuai tanggung jawab. Penetapan role kepada akun dikelola melalui Akun pengguna.' },
    news: { title: 'Informasi untuk portal publik', description: 'Kelola judul, ringkasan, dan isi berita. Periksa status publikasi sebelum informasi ditampilkan di portal.' },
    documents: { title: 'Dokumen yang dapat diakses publik', description: 'Lengkapi deskripsi serta berkas atau tautan dokumen agar pengunjung memahami informasi yang tersedia.' },
    correspondence: { title: 'Pencatatan surat', description: 'Catat identitas dan arah surat, kemudian gunakan disposisi untuk meneruskan penanganannya.' },
    dispositions: { title: 'Arahan tindak lanjut surat', description: 'Hubungkan disposisi dengan surat terkait dan penerima yang bertanggung jawab menindaklanjuti.' },
    audit_logs: { title: 'Jejak perubahan data', description: 'Gunakan pencarian dan filter untuk menelusuri pelaku, waktu, serta aktivitas yang tercatat.' },
    system_logs: { title: 'Telusuri kejadian operasional', description: 'Saring catatan untuk memahami kejadian sistem dan informasi yang diperlukan saat pemeriksaan gangguan.' },
};
const resourceGuide = computed(() => resourceGuides[props.resource]);
const isContentRegister = computed(() => ['news', 'documents', 'correspondence', 'dispositions'].includes(props.resource));
const resourceNames: Record<string, string> = {
    organizations: 'unit organisasi', employees: 'pegawai', trainings: 'diklat', users: 'akun pengguna', roles: 'role',
    news: 'berita', documents: 'dokumen', correspondence: 'surat', dispositions: 'disposisi',
};
const resourceName = computed(() => resourceNames[props.resource] ?? 'data');
const contentMetadata = computed(() => ({
    news: ['publication_status', 'published_at'],
    documents: ['publication_status', 'visibility'],
    correspondence: ['letter_number', 'letter_date', 'sender', 'recipient'],
    dispositions: ['correspondence_item_id', 'target_unit_id'],
})[props.resource] ?? []);
const search = ref(props.filters?.search ?? '');
const isOrganizationDirectory = computed(
    () => props.resource === 'organizations',
);
const isEmployeeDirectory = computed(() => props.resource === 'employees');
const isTrainingRegister = computed(() => props.resource === 'trainings');
const isUserDirectory = computed(() => props.resource === 'users');
const isRoleDirectory = computed(() => props.resource === 'roles');
const viewMode = ref<'list' | 'grid'>('list');
const accountRoleFilter = ref(props.filters?.role_id ?? '');
const accountScopeFilter = ref(props.filters?.scope_unit_id ?? '');
const statusFilter = ref(props.filters?.status ?? '');
const permissionModuleFilter = ref(props.filters?.permission_module ?? '');
watch(
    () => [props.resource, props.filters] as const,
    ([, filters]) => {
        search.value = filters?.search ?? '';
        accountRoleFilter.value = filters?.role_id ?? '';
        accountScopeFilter.value = filters?.scope_unit_id ?? '';
        statusFilter.value = filters?.status ?? '';
        permissionModuleFilter.value = filters?.permission_module ?? '';
    },
);
const organizationTotal = computed(
    () => props.records.total ?? props.records.data.length,
);
const employeeTotal = computed(
    () => props.records.total ?? props.records.data.length,
);
const trainingTotal = computed(
    () => props.records.total ?? props.records.data.length,
);
const employeeRecords = computed(() => props.records.data);
const trainingRecords = computed(() =>
    [...props.records.data].sort((left, right) => {
        const leftDate = String(left.completed_at ?? '');
        const rightDate = String(right.completed_at ?? '');
        return (
            rightDate.localeCompare(leftDate) ||
            Number(right.id) - Number(left.id)
        );
    }),
);
const permissionGroups = computed(() => {
    const groups = new Map<string, Permission[]>();
    for (const permission of props.options?.permissions ?? []) {
        const moduleName = permission.module || permission.code.split('.')[0] || 'lainnya';
        const group = groups.get(moduleName) ?? [];
        group.push(permission);
        groups.set(moduleName, group);
    }
    return [...groups.entries()].map(([name, permissions]) => ({
        name,
        permissions,
    }));
});
const permissionModuleLabels: Record<string, string> = {
    access_assignments: 'Penugasan akses', audit_logs: 'Audit aktivitas', correspondence: 'Persuratan', dashboards: 'Dashboard', documents: 'Dokumen', employees: 'Pegawai', evidence: 'Bukti tindak lanjut', finalizations: 'Finalisasi', findings: 'Temuan', log_retention: 'Retensi log', monitoring: 'Monitoring', news: 'Berita', organizational_units: 'Organisasi', reports: 'Laporan', reviews: 'Penilaian', roles: 'Role', security_policy: 'Kebijakan keamanan', settings: 'Pengaturan', system_logs: 'Log operasional', trainings: 'Diklat', users: 'Akun pengguna',
};
function permissionLabel(permission: Permission) {
    const parts = permission.code.split('.');
    const verb = parts.pop() ?? '';
    const subject = parts.join('.');
    const verbs: Record<string, string> = { manage: 'Kelola', view: 'Lihat', export: 'Ekspor', create: 'Tambah', update: 'Ubah', archive: 'Arsipkan', download: 'Unduh', submit: 'Ajukan', review: 'Nilai', correct: 'Koreksi', finalize: 'Finalisasi', reassign: 'Alihkan penanggung jawab', close: 'Tutup', reopen: 'Buka kembali', publish: 'Terbitkan', reset_password: 'Atur ulang password', reset_totp: 'Reset autentikasi', statement_upload: 'Unggah surat pernyataan', statement_view: 'Lihat surat pernyataan', test: 'Uji koneksi' };
    const subjects: Record<string, string> = { 'settings.site': 'identitas situs', 'settings.smtp': 'email SMTP', 'settings.theme': 'tema aplikasi' };
    return `${verbs[verb] ?? verb.replaceAll('_', ' ')} ${subjects[subject] ?? (permissionModuleLabels[subject] ?? subject.replaceAll('_', ' ')).toLocaleLowerCase('id-ID')}`;
}
const permissionSearch = ref('');
const filteredPermissionGroups = computed(() => {
    const query = permissionSearch.value.trim().toLocaleLowerCase('id-ID');
    return permissionGroups.value.map(group => ({ ...group, permissions: group.permissions.filter(permission => !query || `${group.name} ${permissionLabel(permission)} ${permission.code} ${permission.description ?? ''}`.toLocaleLowerCase('id-ID').includes(query)) })).filter(group => group.permissions.length);
});
const permissionModules = computed(() =>
    [
        ...new Set(
            (props.options?.permissions ?? [])
                .map((item) => item.module)
                .filter((value): value is string => Boolean(value)),
        ),
    ].sort(),
);
const directoryFilters = computed(() =>
    isUserDirectory.value
        ? {
              role_id: accountRoleFilter.value,
              scope_unit_id: accountScopeFilter.value,
              status: statusFilter.value,
          }
        : isRoleDirectory.value
          ? {
                status: statusFilter.value,
                permission_module: permissionModuleFilter.value,
            }
          : {},
);
const userEmptyText = computed(() =>
    search.value.trim() ||
    accountRoleFilter.value ||
    accountScopeFilter.value ||
    statusFilter.value
        ? 'Tidak ada akun yang cocok dengan pencarian dan filter ini.'
        : 'Belum ada akun pengguna yang tercatat.',
);
const roleEmptyText = computed(() =>
    search.value.trim() || statusFilter.value || permissionModuleFilter.value
        ? 'Tidak ada role yang cocok dengan pencarian dan filter ini.'
        : 'Belum ada role yang tercatat.',
);
const organizationEmptyText = computed(() => {
    if (search.value.trim()) {
        return 'Tidak ada unit yang cocok. Coba kata kunci lain atau kosongkan pencarian.';
    }
    return 'Belum ada unit organisasi yang tercatat.';
});
const employeeEmptyText = computed(() =>
    search.value.trim()
        ? 'Pegawai tidak ditemukan. Coba nama, NIP, jabatan, atau unit lain.'
        : 'Belum ada pegawai yang tercatat.',
);
const trainingEmptyText = computed(() =>
    search.value.trim()
        ? 'Catatan diklat tidak ditemukan. Coba nama diklat, peserta, atau penyelenggara lain.'
        : 'Belum ada catatan diklat yang tercatat.',
);
const exportUrl = computed(() => {
    const query = new URLSearchParams(
        Object.fromEntries(
            Object.entries(props.filters ?? {}).filter(
                ([, value]) => value !== '',
            ),
        ),
    ).toString();
    const base =
        props.downloadCSV ??
        (props.resource === 'correspondence'
            ? '/persuratan/ekspor'
            : props.baseUrl + '/ekspor');
    return base + (query ? (base.includes('?') ? '&' : '?') + query : '');
});
const auditFilters = ref<Record<string, string>>(
    Object.fromEntries(
        (props.resource === 'system_logs'
            ? ['from', 'to', 'level', 'request_id']
            : [
                  'from',
                  'to',
                  'action',
                  'module',
                  'result',
                  'actor',
                  'request_id',
              ]
        ).map((k) => [k, props.filters?.[k] ?? '']),
    ),
);
const auditLabels: Record<string, string> = {
    from: 'Dari tanggal',
    to: 'Sampai tanggal',
    action: 'Kode aksi',
    module: 'Modul',
    result: 'Hasil',
    level: 'Severity',
    actor: 'ID pelaksana',
    request_id: 'Request ID',
};
const editing = ref<number | null>(null);
const editor = ref<InstanceType<typeof ModalDialog>>();
const actionDialog = ref<InstanceType<typeof ModalDialog>>();
const activeAction = ref('');
const target = ref<Row | null>(null);
const details = ref<Row | null>(null);
const detailDialog = ref<InstanceType<typeof ModalDialog>>();
const form = useForm<Record<string, Value>>({ reason: '' });
const confirmation = useHttp({ password: '' });
const confirmationError = ref('');
let actionGeneration = 0;
const action = useForm({
    permissions: [] as number[],
    role_id: '',
    scope_type: 'global',
    scope_unit_id: '',
    password: '',
    password_confirmation: '',
    reason: '',
});
const labels: Record<string, string> = {
    name: 'Nama',
    title: 'Judul',
    code: 'Kode',
    action: 'Aksi',
    result: 'Hasil',
    occurred_at: 'Waktu',
    created_at: 'Dicatat',
    request_id: 'Request ID',
    resource_type: 'Jenis objek',
    actor_user_id: 'Pelaksana',
    module: 'Modul',
    status: 'Status',
    parent_id: 'Unit induk',
    parent_name: 'Unit induk',
    organization_level: 'Tingkat organisasi',
    classification: 'Klasifikasi',
    is_active: 'Status',
    position: 'Jabatan',
    grade: 'Pangkat/golongan',
    employee_number: 'NIP',
    organizational_unit_id: 'Unit kerja',
    organizational_unit_name: 'Unit kerja',
    employee_id: 'Pegawai',
    employee_name: 'Pegawai',
    organizer: 'Penyelenggara',
    training_year: 'Tahun',
    completed_at: 'Tanggal selesai',
    publication_status: 'Publikasi',
    published_at: 'Tanggal terbit',
    visibility: 'Akses dokumen',
    letter_number: 'Nomor surat',
    letter_date: 'Tanggal surat',
    sender: 'Pengirim',
    recipient: 'Penerima',
    correspondence_item_id: 'Surat terkait',
    target_unit_id: 'Unit penerima',
    description: 'Deskripsi',
    instructions: 'Instruksi',
    body: 'Isi berita',
    updated_at: 'Terakhir diubah',
    permission_ids: 'Permission role',
    id: 'ID data',
    lock_version: 'Versi data',
};
const columns = computed(() =>
    props.fields
        .filter((f) => !['password', 'file'].includes(f.type))
        .map((f) => ({ name: f.name, label: f.label }))
        .slice(0, 6),
);
const displayColumns = computed(() =>
    columns.value.length
        ? columns.value
        : Object.keys(props.records.data[0] ?? {})
              .filter(
                  (k) =>
                      ![
                          'password',
                          'two_factor_secret',
                          'two_factor_recovery_codes',
                          'remember_token',
                      ].includes(k),
              )
              .slice(0, 7)
              .map((name) => ({
                  name,
                  label: labels[name] ?? name.replaceAll('_', ' '),
              })),
);
function display(row: Row, key: string) {
    const value = row[key];
    if (value === null || value === undefined || value === '')
        return 'Belum diisi';
    if (typeof value === 'boolean') return value ? 'Ya' : 'Tidak';
    if (key.endsWith('_at')) return dateTime(value);
    if (typeof value === 'object') return JSON.stringify(value);
    const field = props.fields.find((f) => f.name === key);
    return (
        field?.options?.find((o) => String(o.value) === String(value))?.label ??
        String(value)
    );
}
function organizationParent(row: Row) {
    if (
        row.parent_id === null ||
        row.parent_id === undefined ||
        row.parent_id === ''
    ) {
        return 'Unit utama';
    }
    if (typeof row.parent_name === 'string' && row.parent_name) {
        return row.parent_name;
    }
    return `Unit #${String(row.parent_id)}`;
}
function organizationIsActive(row: Row) {
    return (
        row.is_active === true ||
        row.is_active === 1 ||
        row.is_active === '1' ||
        row.is_active === 't'
    );
}
const detailEntries = computed(() => {
    const priority = ['name', 'title', 'code', 'description'];
    return Object.entries(details.value ?? {}).sort(([left], [right]) => {
        const rank = (key: string) => priority.includes(key) ? priority.indexOf(key) : priority.length;
        return rank(left) - rank(right);
    });
});
function openDetails(row: Row) {
    const detail = { ...row };
    if (isOrganizationDirectory.value) {
        detail.parent_id = organizationParent(row);
        delete detail.parent_name;
    }
    if (isRoleDirectory.value && Array.isArray(row.permission_ids)) {
        detail.permission_ids = row.permission_ids.map(id => {
            const permission = (props.options?.permissions ?? []).find(item => String(item.id) === String(id));
            return permission ? permissionLabel(permission) : `Permission #${String(id)}`;
        });
    }
    details.value = detail;
    detailDialog.value?.showModal();
}
function editDetailedAccount() {
    if (!details.value) return;
    detailDialog.value?.close();
    openEditor(details.value);
}
function assignDetailedAccount() {
    if (!details.value) return;
    detailDialog.value?.close();
    openAction('access', details.value);
}
function openEmployeeDetails(row: Row) {
    const detail: Row = {
        ...row,
        organizational_unit_id:
            row.organizational_unit_name ??
            display(row, 'organizational_unit_id'),
    };
    delete detail.organizational_unit_name;
    details.value = detail;
    detailDialog.value?.showModal();
}
function openTrainingDetails(row: Row) {
    const detail: Row = {
        ...row,
        employee_id: row.employee_name ?? display(row, 'employee_id'),
    };
    delete detail.employee_name;
    details.value = detail;
    detailDialog.value?.showModal();
}
function openEditor(row?: Row) {
    editing.value = row?.id ?? null;
    form.defaults({
        reason: '',
        ...Object.fromEntries(
            props.fields.map((f) => [
                f.name,
                ['password', 'file'].includes(f.type)
                    ? ''
                    : (row?.[f.name] ?? (f.type === 'checkbox' ? true : '')),
            ]),
        ) as Record<string, Value>,
    });
    form.reset();
    form.clearErrors();
    editor.value?.showModal();
}
function save() {
    const opts = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => editor.value?.close(),
    };
    if (editing.value)
        form.transform((data) => ({ ...data, _method: 'PUT' })).post(
            `${props.baseUrl}/${editing.value}`,
            opts,
        );
    else form.transform((data) => data).post(props.baseUrl, opts);
}
function clearConfirmation() {
    actionGeneration++;
    confirmation.cancel();
    confirmation.resetAndClearErrors();
    confirmationError.value = '';
}
function openAction(name: string, row: Row) {
    clearConfirmation();
    activeAction.value = name;
    permissionSearch.value = '';
    target.value = row;
    action.reset();
    action.clearErrors();
    confirmation.resetAndClearErrors();
    confirmationError.value = '';
    action.scope_type = 'global';
    action.scope_unit_id = '';
    if (name === 'permissions') {
        const ids = row.permission_ids ?? row.permissions;
        action.permissions = Array.isArray(ids)
            ? ids.map((v) =>
                  typeof v === 'object' && v !== null
                      ? Number((v as { id: number }).id)
                      : Number(v),
              )
            : [];
    }
    actionDialog.value?.showModal();
}
async function submitAction() {
    if (!target.value || action.processing || confirmation.processing) return;
    const generation = actionGeneration;
    if (['access', 'permissions'].includes(activeAction.value)) {
        confirmationError.value = '';
        try {
            await confirmation.post('/user/confirm-password');
        } catch {
            if (generation !== actionGeneration) return;
            confirmationError.value =
                confirmation.errors.password ||
                'Konfirmasi password gagal. Periksa password dan coba kembali.';
            return;
        } finally {
            confirmation.password = '';
        }
        if (generation !== actionGeneration) return;
        if (action.scope_type === 'global') action.scope_unit_id = '';
    }
    const id = target.value.id;
    const opts = {
        preserveScroll: true,
        onSuccess: () => actionDialog.value?.close(),
    };
    if (activeAction.value === 'archive')
        action.post(`${props.baseUrl}/${id}/arsipkan`, opts);
    else if (activeAction.value === 'permissions')
        action.put(`/administrasi/peran/${id}/izin`, opts);
    else
        action.post(
            activeAction.value === 'access'
                ? `/administrasi/pengguna/${id}/akses`
                : activeAction.value === 'password'
                  ? `/administrasi/pengguna/${id}/atur-ulang-sandi`
                  : `/administrasi/pengguna/${id}/atur-ulang-totp`,
            opts,
        );
}
const actionTitles: Record<string, string> = {
    archive: 'Arsipkan data',
    permissions: 'Atur permission role',
    access: 'Penugasan akses tunggal',
    password: 'Reset password',
    totp: 'Reset TOTP',
};
const accountActionTitles: Record<string, string> = {
    access: 'Atur role dan cakupan akun',
    password: 'Atur ulang password',
    totp: 'Reset autentikasi dua langkah',
    archive: 'Arsipkan akun',
};
const accountActionDescriptions: Record<string, string> = {
    access: 'Tentukan role dan cakupan unit yang berlaku untuk akun ini.',
    password: 'Masukkan password baru dan konfirmasi sebelum menyimpannya.',
    totp: 'Reset faktor autentikasi agar pengguna dapat menyiapkannya kembali.',
    archive: 'Akun akan dinonaktifkan. Riwayat audit tetap tersimpan.',
};
const actionIcon = computed(() => ({ permissions: ShieldCheck, access: KeyRound, password: LockKeyhole, totp: ShieldOff, archive: Archive })[activeAction.value] ?? ShieldCheck);
const actionDescription = computed(() => activeAction.value === 'permissions'
    ? 'Pilih kewenangan yang sesuai dengan tanggung jawab role ini.'
    : isUserDirectory.value ? accountActionDescriptions[activeAction.value] ?? ''
    : `Tinjau tindakan dan lengkapi alasan untuk ${resourceName.value} ini.`);
const actionImpact = computed(() => ({
    permissions: 'Perubahan permission berlaku bagi akun yang menggunakan role ini. Periksa kembali kewenangan sebelum menyimpan.',
    access: 'Penugasan baru menggantikan satu penugasan aktif sebelumnya. Role menentukan tindakan; cakupan menentukan data yang dapat diakses.',
    password: 'Password masuk pengguna akan diganti dengan password baru yang Anda tentukan.',
    totp: 'Faktor autentikasi aktif akan direset. Verifikasi identitas pengguna terlebih dahulu; pendaftaran ulang diperlukan jika TOTP diwajibkan.',
    archive: 'Data akan diarsipkan sesuai aturan riwayat. Catatan audit tetap tersimpan.',
})[activeAction.value] ?? 'Perubahan disimpan bersama alasan tindakan dalam jejak audit.');
function roleName(row: Row) {
    const assignment = row.assignment as Record<string, unknown> | null;
    const roleId = assignment?.role_id;
    if (typeof assignment?.role_name === 'string') return assignment.role_name;
    return (
        props.options?.roles?.find((role) => String(role.id) === String(roleId))
            ?.name ?? (roleId ? `Role #${String(roleId)}` : 'Belum ditetapkan')
    );
}
function scopeName(row: Row) {
    const assignment = row.assignment as Record<string, unknown> | null;
    if (!assignment) return 'Akses belum ditetapkan';
    const scope = String(assignment.scope_type ?? '');
    const labels: Record<string, string> = {
        global: 'Seluruh unit',
        audited_eselon1: 'Unit diperiksa · Eselon I',
        audited_eselon2: 'Unit diperiksa · Eselon II',
        handling_inspectorate: 'Inspektorat penanggung jawab',
    };
    if (scope === 'global') return labels.global;
    const unit = props.options?.units?.find(
        (option) => String(option.id) === String(assignment.scope_unit_id),
    );
    const assignmentUnit =
        typeof assignment.scope_unit_name === 'string'
            ? assignment.scope_unit_name
            : undefined;
    const unitName = assignmentUnit ?? unit?.name;
    return `${labels[scope] ?? 'Cakupan terbatas'}${unitName ? ` · ${unitName}` : ''}`;
}
function initials(value: unknown) {
    return String(value ?? '?')
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.slice(0, 1))
        .join('')
        .toLocaleUpperCase('id-ID');
}
function recordActions(row: Row) {
    const entries: { key: string; label: string; destructive?: boolean }[] = [
        { key: 'detail', label: 'Lihat detail' },
    ];
    if (props.permissions.update)
        entries.push({ key: 'edit', label: 'Ubah data' });
    if (props.resource === 'roles' && props.permissions.rolePermissions)
        entries.push({ key: 'permissions', label: 'Atur permission' });
    if (props.resource === 'users' && props.permissions.assignAccess)
        entries.push({ key: 'access', label: 'Atur akses' });
    if (props.resource === 'users' && props.permissions.resetPassword)
        entries.push({ key: 'password', label: 'Reset sandi' });
    if (props.resource === 'users' && props.permissions.resetTotp)
        entries.push({ key: 'totp', label: 'Reset TOTP' });
    if (props.permissions.archive)
        entries.push({ key: 'archive', label: 'Arsipkan', destructive: true });
    return entries;
}
function recordLinks(row: Row) {
    const links: { label: string; href: string }[] = [];
    const assetId =
        row.file_asset_id ?? row.photo_asset_id ?? row.certificate_asset_id;
    if (assetId) {
        links.push({
            label: isEmployeeDirectory.value
                ? 'Buka foto'
                : isTrainingRegister.value
                  ? 'Buka sertifikat'
                  : 'Buka lampiran',
            href: `/berkas/${String(assetId)}`,
        });
    }
    if (row.download_url)
        links.push({ label: 'Unduh berkas', href: String(row.download_url) });
    return links;
}
function handleRecordAction(key: string, row: Row) {
    if (key === 'detail') {
        if (isEmployeeDirectory.value) openEmployeeDetails(row);
        else if (isTrainingRegister.value) openTrainingDetails(row);
        else openDetails(row);
    } else if (key === 'edit') openEditor(row);
    else openAction(key, row);
}
</script>
<template>
    <Page
        :class="{ 'access-user-page': isUserDirectory }"
        :title="title"
        :description="
            isOrganizationDirectory
                ? 'Telusuri susunan unit, tingkat organisasi, dan klasifikasi yang tercatat.'
                : isEmployeeDirectory
                  ? 'Kelola identitas, penempatan, dan status pegawai dalam satu direktori.'
                  : isTrainingRegister
                    ? 'Tinjau catatan pengembangan kompetensi dan sertifikat pegawai.'
                    : isUserDirectory
                      ? 'Kelola identitas masuk, status akun, dan cakupan akses pengguna.'
                      : isRoleDirectory
                        ? 'Atur role dan permission yang menentukan tindakan di dalam SIP-TUNTAS.'
                        : resource === 'audit_logs' ? 'Telusuri aktivitas, alasan tindakan, dan perubahan data yang tercatat.' : 'Kelola data sesuai permission dan cakupan penugasan Anda.'
        "
        :errors="form.errors"
        ><template #actions
            ><ActionButton
                variant="primary"
                v-if="permissions.create"
                @click="openEditor()"
            >
                <Plus :size="16" aria-hidden="true" />
                {{
                    isOrganizationDirectory
                        ? 'Tambah unit'
                        : isEmployeeDirectory
                          ? 'Tambah pegawai'
                          : isTrainingRegister
                            ? 'Catat diklat'
                            : isUserDirectory
                              ? 'Buat akun'
                              : isRoleDirectory
                                ? 'Buat role'
                                : 'Tambah ' + resourceName
                }}</ActionButton
            ><ActionButton
                variant="secondary"
                as-child
                v-if="downloadCSV || permissions.export"
                ><a :href="exportUrl"><Download :size="16" aria-hidden="true" />Ekspor CSV</a></ActionButton
            ></template
        >
        <aside v-if="resourceGuide" class="workspace-guide" aria-label="Tentang halaman ini">
            <Info :size="19" aria-hidden="true" />
            <div><strong>{{ resourceGuide.title }}</strong><p>{{ resourceGuide.description }}</p></div>
        </aside>
        <section
            class="sip-tuntas-section"
            :class="{
                'organization-directory': isOrganizationDirectory,
                'employee-directory': isEmployeeDirectory,
                'training-register': isTrainingRegister,
                'access-directory': isUserDirectory || isRoleDirectory,
                'access-directory-users': isUserDirectory,
                'access-directory-roles': isRoleDirectory,
            }"
        >
            <div
                v-if="isOrganizationDirectory"
                class="organization-directory-heading"
            >
                <div>
                    <h2>Susunan unit</h2>
                    <p>
                        Unit induk dan turunannya dikelompokkan agar hubungan
                        antarunit mudah dipindai.
                    </p>
                </div>
                <div class="organization-count" aria-live="polite">
                    <strong>{{
                        organizationTotal.toLocaleString('id-ID')
                    }}</strong>
                    <span>unit terdaftar</span>
                </div>
            </div>
            <div
                v-if="isEmployeeDirectory || isTrainingRegister"
                class="admin-custom-heading"
            >
                <div>
                    <h2>
                        {{
                            isEmployeeDirectory
                                ? 'Direktori pegawai'
                                : 'Riwayat diklat'
                        }}
                    </h2>
                    <p>
                        {{
                            isEmployeeDirectory
                                ? 'Identitas dan penempatan pegawai yang tercatat.'
                                : 'Catatan pelatihan, peserta, dan sertifikat yang tersimpan.'
                        }}
                    </p>
                </div>
                <div class="admin-custom-count" aria-live="polite">
                    <strong>{{
                        (isEmployeeDirectory
                            ? employeeTotal
                            : trainingTotal
                        ).toLocaleString('id-ID')
                    }}</strong>
                    <span>{{
                        isEmployeeDirectory
                            ? 'pegawai terdaftar'
                            : 'catatan diklat'
                    }}</span>
                </div>
            </div>
            <form
                v-if="!isRoleDirectory"
                class="sip-tuntas-actions mb-5"
                :class="{
                    'audit-toolbar': resource === 'audit_logs',
                    'organization-search': isOrganizationDirectory,
                    'admin-custom-search':
                        isEmployeeDirectory ||
                        isTrainingRegister ||
                        isUserDirectory ||
                        isRoleDirectory,
                    'access-directory-toolbar':
                        isUserDirectory || isRoleDirectory,
                }"
                @submit.prevent="
                    router.get(
                        baseUrl,
                        {
                            search,
                            ...directoryFilters,
                            ...(['audit_logs', 'system_logs'].includes(resource)
                                ? auditFilters
                                : {}),
                        },
                        { preserveState: true, replace: true },
                    )
                "
            >
                <FormField
                    id="admin-search"
                    :label="
                        isOrganizationDirectory
                            ? 'Cari unit organisasi'
                            : isEmployeeDirectory
                              ? 'Cari pegawai'
                              : isTrainingRegister
                                ? 'Cari diklat atau peserta'
                                : isUserDirectory
                                  ? 'Cari akun pengguna'
                                  : isRoleDirectory
                                    ? 'Cari role'
                                    : 'Cari data'
                    "
                    class="min-w-0 flex-1"
                    v-slot="{ controlAttrs }"
                    ><FormInput
                        v-bind="controlAttrs"
                        v-model="search"
                        type="search"
                    />
                </FormField>
                <template
                    v-if="['audit_logs', 'system_logs'].includes(resource)"
                    ><FormField
                        v-for="key in resource === 'audit_logs' ? ['from', 'to', 'result'] : Object.keys(auditFilters)"
                        :key="key"
                        :id="'audit-filter-' + key"
                        :label="auditLabels[key] ?? key"
                        v-slot="{ controlAttrs }"
                        ><FormSelect
                            v-if="key === 'result'"
                            v-bind="controlAttrs"
                            v-model="auditFilters[key]"
                        >
                            <option value="">Semua hasil</option>
                            <option value="succeeded">Berhasil</option>
                            <option value="failed">Gagal</option>
                            <option value="denied">Ditolak</option></FormSelect
                        ><FormInput
                            v-else
                            v-bind="controlAttrs"
                            v-model="auditFilters[key]"
                            :type="
                                ['from', 'to'].includes(key) ? 'date' : 'text'
                            " /></FormField></template
                >
                <details v-if="resource === 'audit_logs'" class="audit-advanced-filters" :open="['action', 'module', 'actor', 'request_id'].some(key => Boolean(auditFilters[key]))">
                    <summary>Filter lanjutan · aktivitas, modul, pelaku, dan ID permintaan</summary>
                    <div><FormField v-for="key in ['action', 'module', 'actor', 'request_id']" :key="key" :id="'audit-filter-' + key" :label="auditLabels[key] ?? key" v-slot="{ controlAttrs }">
                        <FormSelect v-if="key === 'module'" v-bind="controlAttrs" v-model="auditFilters[key]"><option value="">Semua modul</option><option v-for="key in ['users', 'roles', 'access_assignments', 'organizations', 'employees', 'trainings', 'reports', 'findings', 'evidence', 'news', 'documents', 'correspondence', 'dispositions', 'audit_logs', 'system_logs', 'settings', 'auth', 'http', 'smtp', 'retention']" :key="key" :value="key">{{ auditModules[key] }}</option></FormSelect>
                        <FormInput v-else v-bind="controlAttrs" v-model="auditFilters[key]" :placeholder="key === 'action' ? 'Contoh: users.updated' : undefined" />
                    </FormField></div>
                </details>
                <template v-if="isUserDirectory">
                    <FormField
                        id="account-role-filter"
                        label="Role"
                        class="access-filter-select"
                        v-slot="{ controlAttrs }"
                        ><FormSelect
                            v-bind="controlAttrs"
                            v-model="accountRoleFilter"
                        >
                            <option value="">Semua role</option>
                            <option
                                v-for="role in options?.roles ?? []"
                                :key="role.id"
                                :value="role.id"
                                >{{ role.name }}</option
                            ></FormSelect
                        ></FormField
                    ><FormField
                        id="account-scope-filter"
                        label="Unit dalam cakupan"
                        class="access-filter-select"
                        v-slot="{ controlAttrs }"
                        ><FormSelect
                            v-bind="controlAttrs"
                            v-model="accountScopeFilter"
                        >
                            <option value="">Semua unit</option>
                            <option
                                v-for="unit in options?.units ?? []"
                                :key="unit.id"
                                :value="unit.id"
                                >{{ unit.name }}</option
                            ></FormSelect
                        ></FormField
                    ></template
                ><template v-if="isUserDirectory || isRoleDirectory">
                    <FormField
                        id="access-status-filter"
                        label="Status"
                        class="access-filter-select"
                        v-slot="{ controlAttrs }"
                        ><FormSelect
                            v-bind="controlAttrs"
                            v-model="statusFilter"
                        >
                            <option value="">Semua status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Tidak aktif</option>
                        </FormSelect></FormField
                    ></template
                ><template v-if="isRoleDirectory">
                    <FormField
                        id="permission-module-filter"
                        label="Modul permission"
                        class="access-filter-select"
                        v-slot="{ controlAttrs }"
                        ><FormSelect
                            v-bind="controlAttrs"
                            v-model="permissionModuleFilter"
                        >
                            <option value="">Semua modul</option>
                            <option
                                v-for="module in permissionModules"
                                :key="module"
                                :value="module"
                                >{{ module.replaceAll('_', ' ') }}</option
                            ></FormSelect
                        ></FormField></template
                ><div v-if="isUserDirectory" class="access-toolbar-actions">
                    <ActionButton
                        variant="secondary"
                        type="submit"
                        class="admin-custom-search-submit"
                        >Cari akun</ActionButton
                    >
                    <div
                        class="access-view-switch"
                        role="group"
                        aria-label="Mode tampilan"
                    >
                        <button
                            type="button"
                            aria-label="Tampilan daftar"
                            title="Tampilan daftar"
                            :aria-pressed="viewMode === 'list'"
                            :class="{ selected: viewMode === 'list' }"
                            @click="viewMode = 'list'"
                        >
                            <List :size="17" aria-hidden="true" />
                        </button>
                        <button
                            type="button"
                            aria-label="Tampilan kartu"
                            title="Tampilan kartu"
                            :aria-pressed="viewMode === 'grid'"
                            :class="{ selected: viewMode === 'grid' }"
                            @click="viewMode = 'grid'"
                        >
                            <LayoutGrid :size="17" aria-hidden="true" />
                        </button>
                    </div>
                </div><ActionButton
                    v-else
                    variant="secondary"
                    type="submit"
                    class="mt-6"
                    :class="{
                        'organization-search-submit': isOrganizationDirectory,
                        'admin-custom-search-submit':
                            isEmployeeDirectory ||
                            isTrainingRegister ||
                            isUserDirectory ||
                            isRoleDirectory,
                    }"
                    >{{
                        isOrganizationDirectory
                            ? 'Cari unit'
                            : isEmployeeDirectory
                              ? 'Cari pegawai'
                              : isTrainingRegister
                                ? 'Cari diklat'
                                : isUserDirectory
                                  ? 'Cari akun'
                                  : isRoleDirectory
                                    ? 'Cari role'
                                    : 'Cari'
                    }}</ActionButton
                >
            </form>
            <p
                v-if="isOrganizationDirectory"
                class="organization-result-range"
                role="status"
            >
                Menampilkan
                {{ records.from ?? (records.data.length ? 1 : 0) }}-{{
                    records.to ?? records.data.length
                }}
                dari {{ organizationTotal }} unit
            </p>
            <p v-if="isOrganizationDirectory || isUserDirectory" class="organization-scroll-hint">
                Geser tabel untuk melihat kolom lainnya.
            </p>
            <p
                v-if="
                    isEmployeeDirectory ||
                    isTrainingRegister ||
                    isUserDirectory ||
                    isRoleDirectory
                "
                class="admin-custom-result-range"
                role="status"
            >
                Menampilkan
                {{ records.from ?? (records.data.length ? 1 : 0) }}-{{
                    records.to ?? records.data.length
                }}
                dari
                {{
                    isEmployeeDirectory
                        ? employeeTotal
                        : isTrainingRegister
                          ? trainingTotal
                          : (records.total ?? records.data.length)
                }}
                {{
                    isEmployeeDirectory
                        ? 'pegawai'
                        : isTrainingRegister
                          ? 'catatan'
                          : isUserDirectory
                            ? 'akun'
                            : 'role'
                }}
            </p>
            <div
                v-if="isEmployeeDirectory"
                class="employee-roster"
                aria-label="Daftar pegawai"
            >
                <article
                    v-for="(row, index) in employeeRecords"
                    :key="row.id"
                    class="employee-roster-row"
                >
                    <div class="employee-roster-index" aria-hidden="true">
                        {{ String(index + 1).padStart(2, '0') }}
                    </div>
                    <div class="employee-roster-identity">
                        <span class="employee-roster-kicker">{{
                            row.organizational_unit_name ??
                            'Unit belum ditetapkan'
                        }}</span>
                        <h3>{{ display(row, 'name') }}</h3>
                        <p>{{ display(row, 'position') }}</p>
                    </div>
                    <div class="employee-roster-detail">
                        <span class="roster-label">NIP</span>
                        <strong class="admin-record-code">{{
                            display(row, 'employee_number')
                        }}</strong>
                    </div>
                    <div class="employee-roster-detail">
                        <span class="roster-label">Pangkat / golongan</span>
                        <strong>{{ display(row, 'grade') }}</strong>
                    </div>
                    <span
                        class="admin-record-status"
                        :class="
                            organizationIsActive(row)
                                ? 'is-active'
                                : 'is-inactive'
                        "
                    >
                        {{
                            organizationIsActive(row) ? 'Aktif' : 'Tidak aktif'
                        }}
                    </span>
                    <div class="employee-roster-actions">
                        <AdminRowActions
                            :actions="recordActions(row)"
                            :links="recordLinks(row)"
                            @select="handleRecordAction($event, row)"
                        />
                    </div>
                </article>
                <p
                    v-if="employeeRecords.length === 0"
                    class="employee-roster-empty"
                >
                    {{ employeeEmptyText }}
                </p>
            </div>
            <div
                v-else-if="isTrainingRegister"
                class="training-timeline"
                aria-label="Linimasa diklat"
            >
                <article
                    v-for="row in trainingRecords"
                    :key="row.id"
                    class="training-entry"
                >
                    <div class="training-entry-date">
                        <strong>{{
                            row.completed_at
                                ? new Date(
                                      String(row.completed_at) + 'T00:00:00',
                                  ).toLocaleDateString('id-ID', {
                                      day: '2-digit',
                                  })
                                : 'Belum tersedia'
                        }}</strong>
                        <span>{{
                            row.completed_at
                                ? new Date(
                                      String(row.completed_at) + 'T00:00:00',
                                  ).toLocaleDateString('id-ID', {
                                      month: 'short',
                                      year: 'numeric',
                                  })
                                : row.training_year
                                  ? String(row.training_year)
                                  : 'Tanpa tanggal'
                        }}</span>
                    </div>
                    <div class="training-entry-main">
                        <span class="training-entry-year"
                            >PROGRAM PENGEMBANGAN ·
                            {{ display(row, 'training_year') }}</span
                        >
                        <h3>{{ display(row, 'name') }}</h3>
                        <div class="training-entry-meta">
                            <span
                                ><span class="roster-label">Peserta</span
                                ><strong>{{
                                    row.employee_name ??
                                    display(row, 'employee_id')
                                }}</strong></span
                            >
                            <span
                                ><span class="roster-label">Penyelenggara</span
                                ><strong>{{
                                    display(row, 'organizer')
                                }}</strong></span
                            >
                        </div>
                    </div>
                    <div class="training-entry-actions">
                        <AdminRowActions
                            :actions="recordActions(row)"
                            :links="recordLinks(row)"
                            @select="handleRecordAction($event, row)"
                        />
                    </div>
                </article>
                <p
                    v-if="trainingRecords.length === 0"
                    class="training-timeline-empty"
                >
                    {{ trainingEmptyText }}
                </p>
            </div>
            <div
                v-else-if="isUserDirectory && viewMode === 'grid'"
                class="user-access-list"
                :class="{ 'is-grid': viewMode === 'grid' }"
                aria-label="Daftar akun pengguna"
            >
                <article
                    v-for="row in records.data"
                    :key="row.id"
                    class="user-access-card"
                >
                    <div class="user-access-card-heading">
                        <div class="user-access-identity">
                            <span class="user-access-monogram" aria-hidden="true">{{ initials(row.name) }}</span>
                            <div class="user-access-name">
                                <h3>{{ display(row, 'name') }}</h3>
                                <span>{{
                                    row.username
                                        ? '@' + String(row.username)
                                        : display(row, 'email')
                                }}</span>
                            </div>
                        </div>
                        <span
                            class="admin-record-status"
                            :class="
                                organizationIsActive(row)
                                    ? 'is-active'
                                    : 'is-inactive'
                            "
                            >{{
                                organizationIsActive(row) ? 'Aktif' : 'Tidak aktif'
                            }}</span
                        >
                    </div>
                    <div class="user-access-card-details">
                        <div class="user-access-contact">
                            <span class="roster-label">Alamat email</span>
                            <strong>{{ display(row, 'email') }}</strong>
                        </div>
                        <div class="user-access-assignment">
                            <span class="roster-label">Role</span>
                            <strong>{{ roleName(row) }}</strong>
                            <small>{{ scopeName(row) }}</small>
                        </div>
                    </div>
                    <div class="user-access-card-footer">
                        <AdminRowActions
                            :actions="recordActions(row)"
                            :links="recordLinks(row)"
                            @select="handleRecordAction($event, row)"
                        />
                    </div>
                </article>
                <p v-if="records.data.length === 0" class="access-empty">
                    {{ userEmptyText }}
                </p>
            </div>
            <div
                v-else-if="isRoleDirectory && viewMode === 'grid'"
                class="role-register"
                :class="{ 'is-grid': viewMode === 'grid' }"
                aria-label="Daftar role dan permission"
            >
                <article
                    v-for="row in records.data"
                    :key="row.id"
                    class="role-register-entry"
                >
                    <div class="role-register-code" aria-hidden="true">
                        {{
                            String(row.code ?? '-')
                                .split(/[_-]/)
                                .map((part) => part.slice(0, 1))
                                .join('')
                                .slice(0, 3)
                                .toLocaleUpperCase('id-ID')
                        }}
                    </div>
                    <div class="role-register-main">
                        <div class="role-register-title">
                            <div>
                                <h3>{{ display(row, 'name') }}</h3>
                                <code>{{ display(row, 'code') }}</code>
                            </div>
                            <span
                                class="admin-record-status"
                                :class="
                                    organizationIsActive(row)
                                        ? 'is-active'
                                        : 'is-inactive'
                                "
                                >{{
                                    organizationIsActive(row)
                                        ? 'Aktif'
                                        : 'Tidak aktif'
                                }}</span
                            >
                        </div>
                        <p v-if="row.description">{{ row.description }}</p>
                        <div class="role-register-permissions">
                            <strong>{{
                                Array.isArray(row.permission_ids)
                                    ? row.permission_ids.length
                                    : 0
                            }}</strong>
                            <span>permission terhubung</span>
                        </div>
                    </div>
                    <div class="role-register-actions">
                        <AdminRowActions
                            :actions="recordActions(row)"
                            :links="recordLinks(row)"
                            @select="handleRecordAction($event, row)"
                        />
                    </div>
                </article>
                <p v-if="records.data.length === 0" class="access-empty">
                    {{ roleEmptyText }}
                </p>
            </div>
            <div v-if="isContentRegister" class="workspace-content-register" :aria-label="title">
                <p class="sip-tuntas-muted mb-4">{{ records.total ?? records.data.length }} {{ resourceName }}{{ search.trim() ? ' sesuai pencarian' : ' tercatat' }}</p>
                <article v-for="row in records.data" :key="row.id" class="workspace-content-entry">
                    <div class="min-w-0">
                        <h2>{{ row.title ?? row.subject ?? `Disposisi surat #${row.id}` }}</h2>
                        <p v-if="row.excerpt || row.description || row.instructions" class="workspace-content-excerpt">{{ row.excerpt ?? row.description ?? row.instructions }}</p>
                        <dl class="workspace-content-meta"><div v-for="key in contentMetadata" :key="key"><dt>{{ labels[key] ?? key }}</dt><dd>{{ display(row, key) }}</dd></div></dl>
                    </div>
                    <AdminRowActions :actions="recordActions(row)" :links="recordLinks(row)" @select="handleRecordAction($event, row)" />
                </article>
                <p v-if="!records.data.length" class="sip-tuntas-empty">{{ search.trim() ? 'Tidak ada hasil yang sesuai. Coba kata kunci lain atau kosongkan pencarian.' : `Belum ada ${resourceName} yang tercatat.` }}</p>
            </div>
            <AuditTrailTable v-if="resource === 'audit_logs'" :records="records.data" :total="records.total" :from="records.from" :to="records.to" />
            <DataTable
                v-if="
                    resource !== 'audit_logs' &&
                    !isContentRegister &&
                    !isEmployeeDirectory &&
                    !isTrainingRegister &&
                    (!(isUserDirectory || isRoleDirectory) ||
                        viewMode === 'list')
                "
                :caption="title"
                :column-count="
                    isOrganizationDirectory
                        ? 7
                        : isUserDirectory
                          ? 6
                          : isRoleDirectory
                            ? 5
                        : isEmployeeDirectory
                          ? 6
                          : isTrainingRegister
                            ? 6
                            : displayColumns.length + 1
                "
                :empty="records.data.length === 0"
                :empty-text="
                    isOrganizationDirectory
                        ? organizationEmptyText
                        : isEmployeeDirectory
                          ? employeeEmptyText
                          : isTrainingRegister
                            ? trainingEmptyText
                            : isUserDirectory
                              ? userEmptyText
                              : isRoleDirectory
                                ? roleEmptyText
                            : 'Belum ada data yang sesuai pencarian dan cakupan Anda.'
                "
                ><template #header>
                    <template v-if="isOrganizationDirectory">
                        <th scope="col">Nama unit</th>
                        <th scope="col">Kode</th>
                        <th scope="col">Unit induk</th>
                        <th scope="col">Tingkat</th>
                        <th scope="col">Klasifikasi</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </template>
                    <template v-else-if="isEmployeeDirectory">
                        <th scope="col">Pegawai</th>
                        <th scope="col">Unit kerja</th>
                        <th scope="col">NIP</th>
                        <th scope="col">Pangkat/golongan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </template>
                    <template v-else-if="isTrainingRegister">
                        <th scope="col">Program diklat</th>
                        <th scope="col">Peserta</th>
                        <th scope="col">Tahun</th>
                        <th scope="col">Tanggal selesai</th>
                        <th scope="col">Penyelenggara</th>
                        <th scope="col">Aksi</th>
                    </template>
                    <template v-else-if="isUserDirectory">
                        <th scope="col">Pengguna</th>
                        <th scope="col">Email</th>
                        <th scope="col">Role</th>
                        <th scope="col">Cakupan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </template>
                    <template v-else-if="isRoleDirectory">
                        <th scope="col">Role</th>
                        <th scope="col">Keterangan</th>
                        <th scope="col">Permission</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </template>
                    <template v-else>
                        <th
                            scope="col"
                            v-for="column in displayColumns"
                            :key="column.name"
                        >
                            {{ column.label }}
                        </th>
                        <th scope="col">Aksi</th>
                    </template>
                </template>
                <tr v-for="row in records.data" :key="row.id">
                    <template v-if="isOrganizationDirectory">
                        <td>
                            <div
                                class="organization-unit-name"
                                :class="{
                                    'is-child':
                                        row.parent_id !== null &&
                                        row.parent_id !== undefined &&
                                        row.parent_id !== '',
                                }"
                            >
                                <span
                                    v-if="
                                        row.parent_id !== null &&
                                        row.parent_id !== undefined &&
                                        row.parent_id !== ''
                                    "
                                    class="organization-tree-branch"
                                    aria-hidden="true"
                                ></span>
                                <span>{{ display(row, 'name') }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="organization-code">{{
                                display(row, 'code')
                            }}</span>
                        </td>
                        <td>{{ organizationParent(row) }}</td>
                        <td>{{ display(row, 'organization_level') }}</td>
                        <td>{{ display(row, 'classification') }}</td>
                        <td>
                            <span
                                class="organization-status"
                                :class="
                                    organizationIsActive(row)
                                        ? 'is-active'
                                        : 'is-inactive'
                                "
                            >
                                {{
                                    organizationIsActive(row)
                                        ? 'Aktif'
                                        : 'Tidak aktif'
                                }}
                            </span>
                        </td>
                    </template>
                    <template v-else-if="isEmployeeDirectory">
                        <td>
                            <div class="employee-name-cell">
                                <strong>{{ display(row, 'name') }}</strong>
                                <span>{{ display(row, 'position') }}</span>
                            </div>
                        </td>
                        <td>
                            {{
                                row.organizational_unit_name ??
                                display(row, 'organizational_unit_id')
                            }}
                        </td>
                        <td>
                            <span class="admin-record-code">{{
                                display(row, 'employee_number')
                            }}</span>
                        </td>
                        <td>{{ display(row, 'grade') }}</td>
                        <td>
                            <span
                                class="admin-record-status"
                                :class="
                                    organizationIsActive(row)
                                        ? 'is-active'
                                        : 'is-inactive'
                                "
                            >
                                {{
                                    organizationIsActive(row)
                                        ? 'Aktif'
                                        : 'Tidak aktif'
                                }}
                            </span>
                        </td>
                    </template>
                    <template v-else-if="isTrainingRegister">
                        <td>
                            <div class="training-name-cell">
                                <strong>{{ display(row, 'name') }}</strong>
                            </div>
                        </td>
                        <td>
                            {{
                                row.employee_name ?? display(row, 'employee_id')
                            }}
                        </td>
                        <td>
                            <span class="admin-record-code">{{
                                display(row, 'training_year')
                            }}</span>
                        </td>
                        <td>{{ display(row, 'completed_at') }}</td>
                        <td>{{ display(row, 'organizer') }}</td>
                    </template>
                    <template v-else-if="isUserDirectory">
                        <td>
                            <div class="access-table-person">
                                <span><strong>{{ display(row, 'name') }}</strong><small>{{ row.username ? '@' + String(row.username) : 'Username belum diisi' }}</small></span>
                            </div>
                        </td>
                        <td>{{ display(row, 'email') }}</td>
                        <td><span class="access-table-primary">{{ roleName(row) }}</span></td>
                        <td>{{ scopeName(row) }}</td>
                        <td>
                            <span class="organization-status" :class="organizationIsActive(row) ? 'is-active' : 'is-inactive'">{{ organizationIsActive(row) ? 'Aktif' : 'Tidak aktif' }}</span>
                        </td>
                    </template>
                    <template v-else-if="isRoleDirectory">
                        <td>
                            <div class="access-table-role">
                                <strong>{{ display(row, 'name') }}</strong>
                                <small>{{ display(row, 'code') }}</small>
                            </div>
                        </td>
                        <td>{{ row.description || 'Deskripsi belum tersedia' }}</td>
                        <td><span class="access-table-permission-count">{{ Array.isArray(row.permission_ids) ? row.permission_ids.length : 0 }}</span> permission</td>
                        <td>
                            <span class="admin-record-status" :class="organizationIsActive(row) ? 'is-active' : 'is-inactive'">{{ organizationIsActive(row) ? 'Aktif' : 'Tidak aktif' }}</span>
                        </td>
                    </template>
                    <td
                        v-else
                        v-for="column in displayColumns"
                        :key="column.name"
                    >
                        <span class="line-clamp-3">{{
                            display(row, column.name)
                        }}</span>
                    </td>
                    <td>
                        <AdminRowActions
                            v-if="isOrganizationDirectory || isUserDirectory || isRoleDirectory"
                            :actions="recordActions(row)"
                            :links="recordLinks(row)"
                            @select="handleRecordAction($event, row)"
                        />
                        <div
                            v-else
                            class="sip-tuntas-actions"
                            :class="{
                                'organization-row-actions':
                                    isOrganizationDirectory,
                                'admin-record-actions':
                                    isEmployeeDirectory || isTrainingRegister,
                            }"
                        >
                            <ActionButton
                                variant="secondary"
                                @click="
                                    isEmployeeDirectory
                                        ? openEmployeeDetails(row)
                                        : isTrainingRegister
                                          ? openTrainingDetails(row)
                                          : openDetails(row)
                                "
                            >
                                Detail</ActionButton
                            ><ActionButton
                                variant="secondary"
                                v-if="permissions.update"
                                @click="openEditor(row)"
                            >
                                Ubah</ActionButton
                            ><ActionButton
                                variant="secondary"
                                v-if="
                                    resource === 'roles' &&
                                    permissions.rolePermissions
                                "
                                @click="openAction('permissions', row)"
                            >
                                Permission</ActionButton
                            ><ActionButton
                                variant="secondary"
                                v-if="
                                    resource === 'users' &&
                                    permissions.assignAccess
                                "
                                @click="openAction('access', row)"
                            >
                                Akses</ActionButton
                            ><ActionButton
                                variant="secondary"
                                v-if="
                                    resource === 'users' &&
                                    permissions.resetPassword
                                "
                                @click="openAction('password', row)"
                            >
                                Password</ActionButton
                            ><ActionButton
                                variant="secondary"
                                v-if="
                                    resource === 'users' &&
                                    permissions.resetTotp
                                "
                                @click="openAction('totp', row)"
                            >
                                Reset TOTP</ActionButton
                            ><ActionButton
                                variant="danger"
                                v-if="permissions.archive"
                                @click="openAction('archive', row)"
                            >
                                Arsipkan</ActionButton
                            ><a
                                v-if="
                                    row.file_asset_id ||
                                    row.photo_asset_id ||
                                    row.certificate_asset_id
                                "
                                class="sip-tuntas-link"
                                :href="
                                    '/berkas/' +
                                    String(
                                        row.file_asset_id ??
                                            row.photo_asset_id ??
                                            row.certificate_asset_id,
                                    )
                                "
                                >{{
                                    isEmployeeDirectory
                                        ? 'Foto'
                                        : isTrainingRegister
                                          ? 'Sertifikat'
                                          : 'Lampiran'
                                }}</a
                            ><a
                                v-if="row.download_url"
                                class="sip-tuntas-link"
                                :href="String(row.download_url)"
                                >Unduh</a
                            >
                        </div>
                    </td>
                </tr>
            </DataTable>
            <Pagination :links="records.links" />
        </section>
        <ModalDialog
            ref="editor"
            :id-prefix="`admin-${resource}-editor`"
            class="admin-editor-dialog"
            :eyebrow="isUserDirectory ? 'Kelola akun pengguna' : title"
            show-close
            :title="
                isUserDirectory
                    ? editing ? 'Ubah akun pengguna' : 'Buat akun pengguna'
                    : `${editing ? 'Ubah' : 'Tambah'} ${resourceName}`
            "
            :description="
                isUserDirectory
                    ? 'Kelola identitas masuk dan status akun pengguna.'
                    : 'Lengkapi informasi berikut. Isian bertanda * wajib diisi.'
            "
        >
            <template #icon><component :is="isUserDirectory ? UserRound : SquarePen" :size="22" aria-hidden="true" /></template>
            <form
                class="admin-editor-form"
                @submit.prevent="save"
            >
                <div class="admin-dialog-section-heading">
                    <h3>{{ isUserDirectory ? 'Identitas dan akun' : 'Informasi ' + resourceName }}</h3>
                    <p>
                        {{ isUserDirectory ? 'Hubungkan pegawai dengan identitas masuk dan status akunnya.' : 'Lengkapi data berikut sesuai informasi yang tercatat.' }}
                    </p>
                </div>
                <div class="sip-tuntas-form-grid">
                    <FormField
                        v-for="field in fields"
                        :key="field.name"
                        :id="'field-' + field.name"
                        :label="field.label"
                        :required="
                            field.required &&
                            !(editing && field.type === 'password')
                        "
                        :error="form.errors[field.name]"
                        :hint="
                            editing && field.type === 'password'
                                ? 'Kosongkan jika tidak diubah.'
                                : undefined
                        "
                        :class="{ wide: field.type === 'textarea' }"
                        v-slot="{ controlAttrs }"
                    >
                        <FormTextarea
                            v-if="field.type === 'textarea'"
                            v-bind="controlAttrs"
                            v-model="form[field.name]"
                            :required="field.required"
                        /><FormSelect
                            v-else-if="field.type === 'select'"
                            v-bind="controlAttrs"
                            :name="field.name"
                            v-model="form[field.name]"
                            :required="field.required"
                        >
                            <option value="">
                                Pilih {{ field.label.toLowerCase() }}
                            </option>
                            <option
                                v-for="option in field.options ?? []"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option></FormSelect
                        ><FormInput
                            v-else-if="field.type === 'checkbox'"
                            v-bind="controlAttrs"
                            v-model="form[field.name]"
                            type="checkbox"
                        /><FormInput
                            v-else-if="field.type === 'file'"
                            v-bind="controlAttrs"
                            type="file"
                            @change="
                                form[field.name] =
                                    ($event.target as HTMLInputElement)
                                        .files?.[0] ?? null
                            "
                        /><FormInput
                            v-else
                            v-bind="controlAttrs"
                            v-model="form[field.name]"
                            :type="field.type"
                            :required="
                                field.required &&
                                !(editing && field.type === 'password')
                            "
                            :autocomplete="
                                field.type === 'password'
                                    ? 'new-password'
                                    : 'off'
                            "
                        />
                    </FormField>
                    <FormField
                        v-if="editing"
                        id="change-reason"
                        label="Alasan perubahan"
                        class="wide admin-change-reason"
                        required
                        hint="Jelaskan data yang diperbarui dan alasan perubahannya. Alasan disimpan dalam jejak audit."
                        :error="form.errors.reason"
                        v-slot="{ controlAttrs }"
                    >
                        <FormTextarea
                            v-bind="controlAttrs"
                            v-model="form.reason"
                            required
                            :rows="3"
                            maxlength="2000"
                        />
                    </FormField>
                </div>
                <div
                    v-if="Object.keys(form.errors).length"
                    class="sip-tuntas-notice danger mt-4"
                    role="alert"
                >
                    <p v-for="(error, key) in form.errors" :key="key">
                        {{ error }}
                    </p>
                </div>
                <div class="admin-dialog-footer">
                    <p>Perubahan dicatat dalam jejak audit.</p>
                    <div class="sip-tuntas-actions">
                    <ActionButton variant="secondary" type="button" @click="editor?.close()">Batal</ActionButton>
                    <ActionButton
                        variant="primary"
                        type="submit"
                        :disabled="form.processing"
                    >
                        {{
                            form.processing
                                ? 'Menyimpan…'
                                : isUserDirectory
                                  ? editing ? 'Simpan perubahan' : 'Buat akun'
                                  : 'Simpan'
                        }}</ActionButton>
                    </div>
                </div>
            </form>
        </ModalDialog>
        <ModalDialog
            ref="actionDialog"
            :id-prefix="`admin-${resource}-action`"
            class="admin-action-dialog"
            :eyebrow="isUserDirectory ? 'Kelola akun pengguna' : title"
            show-close
            @close="clearConfirmation"
            :title="
                isUserDirectory
                    ? accountActionTitles[activeAction] ?? 'Tindakan akun'
                    : activeAction === 'archive' ? 'Arsipkan ' + resourceName : actionTitles[activeAction] ?? 'Tindakan'
            "
            :description="actionDescription"
        >
            <template #icon><component :is="actionIcon" :size="22" aria-hidden="true" /></template>
            <form
                class="admin-action-form"
                @submit.prevent="submitAction"
            >
                <div
                    v-if="target"
                    class="admin-action-context"
                >
                    <div>
                        <span class="admin-context-label">{{ isUserDirectory ? 'Akun yang dipilih' : resourceName + ' yang dipilih' }}</span>
                        <strong>{{ target.name ?? target.title ?? `Data #${target.id}` }}</strong>
                        <span v-if="isUserDirectory">{{ target.username ? '@' + String(target.username) : target.email ?? 'Identitas masuk' }}</span>
                        <span v-else-if="target.code">{{ target.code }}</span>
                    </div>
                    <span
                        class="organization-status"
                        :class="organizationIsActive(target) ? 'is-active' : 'is-inactive'"
                    >{{ organizationIsActive(target) ? 'Aktif' : 'Tidak aktif' }}</span>
                </div>
                <aside class="admin-action-impact" :class="{ 'is-caution': ['archive', 'totp'].includes(activeAction) }"><Info :size="18" aria-hidden="true" /><div><strong>{{ ['archive', 'totp'].includes(activeAction) ? 'Periksa sebelum melanjutkan' : 'Dampak perubahan' }}</strong><p>{{ actionImpact }}</p></div></aside>
                <fieldset
                    v-if="activeAction === 'permissions'"
                    class="admin-permission-editor"
                    :aria-describedby="
                        action.errors.permissions
                            ? 'role-permissions-error'
                            : undefined
                    "
                >
                    <legend class="sip-tuntas-label">
                        Kewenangan role
                    </legend>
                    <div class="admin-permission-toolbar"><label for="permission-search">Cari permission</label><div class="admin-permission-search"><Search :size="17" aria-hidden="true" /><FormInput id="permission-search" v-model="permissionSearch" type="search" placeholder="Cari tindakan atau modul" @keydown.enter.prevent /></div><p aria-live="polite"><strong>{{ action.permissions.length }}</strong> permission dipilih dari {{ options?.permissions?.length ?? 0 }} tersedia</p></div>
                    <details
                        v-for="group in filteredPermissionGroups"
                        :key="group.name"
                        class="admin-permission-group"
                        open
                    >
                        <summary><span>{{ permissionModuleLabels[group.name] ?? group.name.replaceAll('_', ' ') }}</span><small>{{ group.permissions.filter(permission => action.permissions.includes(permission.id)).length }}/{{ group.permissions.length }} dipilih</small><ChevronDown :size="17" aria-hidden="true" /></summary>
                        <div class="admin-permission-options">
                        <label
                            v-for="permission in group.permissions"
                            :key="permission.id"
                            class="sip-tuntas-check"
                        >
                            <FormInput
                                v-model="action.permissions"
                                type="checkbox"
                                :value="permission.id"
                            />
                            <span
                                >{{ permissionLabel(permission)
                                }}<small
                                    class="sip-tuntas-muted block"
                                    >{{ permission.code }}</small
                                ><small v-if="permission.description && permission.description !== `${permission.code.split('.').at(-1)} ${permission.code.split('.').slice(0, -1).join('.')}` && permission.description !== permission.code" class="sip-tuntas-muted block">{{ permission.description }}</small></span
                            >
                        </label>
                        </div>
                    </details>
                    <p v-if="!filteredPermissionGroups.length" class="admin-permission-empty">Tidak ada permission yang cocok. Coba kata kunci lain.</p>
                    <p
                        v-if="action.errors.permissions"
                        id="role-permissions-error"
                        class="text-sm font-medium"
                    >
                        {{ action.errors.permissions }}
                    </p>
                </fieldset>
                <section v-if="activeAction === 'permissions'" class="admin-action-confirmation">
                    <FormField
                        id="permission-confirm-password"
                        label="Password Anda sebagai pengelola role"
                        hint="Konfirmasikan password akun Anda agar perubahan permission dapat disimpan."
                        required
                        :error="confirmationError"
                        v-slot="{ controlAttrs }"
                    >
                        <FormInput v-bind="controlAttrs" v-model="confirmation.password" type="password" required autocomplete="current-password" />
                    </FormField>
                </section>
                <div
                    v-if="activeAction === 'access'"
                    class="sip-tuntas-form-grid admin-action-fields"
                >
                    <FormField
                        id="access-role"
                        label="Role"
                        required
                        :error="action.errors.role_id"
                        v-slot="{ controlAttrs }"
                        ><FormSelect
                            v-bind="controlAttrs"
                            v-model="action.role_id"
                            required
                        >
                            <option value="">Pilih role</option>
                            <option
                                v-for="role in options?.roles ?? []"
                                :key="role.id"
                                :value="role.id"
                            >
                                {{ role.name }}
                            </option>
                        </FormSelect>
                    </FormField>
                    <FormField
                        id="access-scope"
                        label="Jenis cakupan"
                        :error="action.errors.scope_type"
                        v-slot="{ controlAttrs }"
                        ><FormSelect
                            v-bind="controlAttrs"
                            v-model="action.scope_type"
                            @update:model-value="action.scope_unit_id = ''"
                        >
                            <option value="global">Global</option>
                            <option value="audited_eselon1">
                                Unit diperiksa · Eselon I
                            </option>
                            <option value="audited_eselon2">
                                Unit diperiksa · Eselon II
                            </option>
                            <option value="handling_inspectorate">
                                Inspektorat penanggung jawab
                            </option>
                        </FormSelect>
                    </FormField>
                    <FormField
                        id="access-unit"
                        label="Unit penugasan"
                        v-if="action.scope_type !== 'global'"
                        class="wide"
                        required
                        :error="action.errors.scope_unit_id"
                        v-slot="{ controlAttrs }"
                        ><FormSelect
                            v-bind="controlAttrs"
                            v-model="action.scope_unit_id"
                            required
                        >
                            <option value="">Pilih unit</option>
                            <option
                                v-for="unit in options?.units ?? []"
                                :key="unit.id"
                                :value="unit.id"
                            >
                                {{ unit.name }}
                            </option>
                        </FormSelect>
                    </FormField>
                    <FormField
                        id="access-confirm-password"
                        label="Password Anda sebagai pengelola akses"
                        class="wide"
                        required
                        :error="confirmationError"
                        v-slot="{ controlAttrs }"
                    >
                        <FormInput
                            v-bind="controlAttrs"
                            v-model="confirmation.password"
                            type="password"
                            required
                            autocomplete="current-password"
                        />
                    </FormField>
                    <p class="sip-tuntas-muted wide">Gunakan password akun Anda sebagai pengelola untuk mengonfirmasi penugasan ini.</p>
                </div>
                <div
                    v-if="activeAction === 'password'"
                    class="sip-tuntas-form-grid admin-action-fields"
                >
                    <FormField
                        id="reset-password"
                        label="Password baru"
                        required
                        :error="action.errors.password"
                        v-slot="{ controlAttrs }"
                        ><FormInput
                            v-bind="controlAttrs"
                            v-model="action.password"
                            type="password"
                            required
                            autocomplete="new-password"
                        />
                    </FormField>
                    <FormField
                        id="reset-confirm"
                        label="Konfirmasi password"
                        required
                        :error="action.errors.password_confirmation"
                        v-slot="{ controlAttrs }"
                        ><FormInput
                            v-bind="controlAttrs"
                            v-model="action.password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                        />
                    </FormField>
                </div>
                <FormField
                    id="action-reason"
                    label="Alasan tindakan"
                    class="admin-action-audit"
                    required
                    hint="Jelaskan tujuan tindakan ini. Alasan akan disimpan dalam jejak audit."
                    :error="action.errors.reason"
                    v-slot="{ controlAttrs }"
                >
                    <FormTextarea
                        v-bind="controlAttrs"
                        v-model="action.reason"
                        :rows="3"
                        required
                        maxlength="2000"
                    />
                </FormField>
                <div
                    v-if="Object.keys(action.errors).length"
                    class="sip-tuntas-notice danger mt-4"
                    role="alert"
                >
                    <p v-for="(error, key) in action.errors" :key="key">
                        {{ error }}
                    </p>
                </div>
                <div class="admin-dialog-footer">
                    <p>Tinjau kembali sebelum mengonfirmasi.</p>
                    <div class="sip-tuntas-actions">
                    <ActionButton variant="secondary" type="button" @click="actionDialog?.close()">Batal</ActionButton>
                    <ActionButton
                        :variant="activeAction === 'archive' ? 'danger' : 'primary'"
                        type="submit"
                        :disabled="action.processing || confirmation.processing"
                    >
                        {{
                            confirmation.processing
                                ? 'Memverifikasi…'
                                : action.processing
                                  ? 'Memproses…'
                                  : activeAction === 'archive'
                                    ? 'Arsipkan ' + resourceName
                                    : activeAction === 'access'
                                      ? 'Simpan akses'
                                      : activeAction === 'password'
                                        ? 'Atur ulang password'
                                        : activeAction === 'totp'
                                          ? 'Reset autentikasi'
                                          : 'Simpan perubahan'
                        }}</ActionButton>
                    </div>
                </div>
            </form>
        </ModalDialog>
        <ModalDialog
            ref="detailDialog"
            :id-prefix="`admin-${resource}-detail`"
            class="admin-detail-dialog"
            :eyebrow="isUserDirectory ? 'Profil akun' : title"
            show-close
            :title="isUserDirectory ? 'Detail akun pengguna' : `Detail ${title}`"
            :description="isUserDirectory ? 'Identitas dan penugasan akses yang tercatat untuk akun ini.' : undefined"
        >
            <template #icon><component :is="isUserDirectory ? UserRound : FileText" :size="22" aria-hidden="true" /></template>
            <template v-if="isUserDirectory && details">
                <div class="account-detail-layout">
                    <aside class="account-detail-identity" aria-label="Ringkasan identitas akun">
                        <span class="account-detail-monogram" aria-hidden="true">{{ initials(details.name) }}</span>
                        <h3>{{ details.name ?? 'Nama belum diisi' }}</h3>
                        <span class="account-detail-username">{{ details.username ? '@' + String(details.username) : 'Username belum diisi' }}</span>
                        <span class="organization-status" :class="organizationIsActive(details) ? 'is-active' : 'is-inactive'">{{ organizationIsActive(details) ? 'Akun aktif' : 'Akun tidak aktif' }}</span>
                        <div class="account-detail-created"><CalendarDays :size="16" aria-hidden="true" /><div><span>Akun dibuat</span><time :datetime="typeof details.created_at === 'string' ? details.created_at : undefined">{{ details.created_at ? dateTime(details.created_at) : 'Belum tersedia' }}</time></div></div>
                    </aside>
                    <div class="account-detail-information">
                        <section class="account-detail-section">
                            <header><Mail :size="18" aria-hidden="true" /><h3>Identitas masuk</h3></header>
                            <dl class="account-detail-facts"><div><dt>Nama lengkap</dt><dd>{{ details.name ?? 'Belum diisi' }}</dd></div><div><dt>Username</dt><dd>{{ details.username ?? 'Belum diisi' }}</dd></div><div><dt>Alamat email</dt><dd>{{ details.email ?? 'Belum diisi' }}</dd></div></dl>
                        </section>
                        <section class="account-detail-section">
                            <header><ShieldCheck :size="18" aria-hidden="true" /><h3>Penugasan akses</h3></header>
                            <div class="account-detail-role"><span>Role saat ini</span><strong>{{ roleName(details) }}</strong><p>Menentukan tindakan yang dapat dilakukan oleh akun ini.</p></div>
                            <div class="account-detail-scope"><Building2 :size="18" aria-hidden="true" /><div><span>Cakupan data</span><strong>{{ scopeName(details) }}</strong><p>{{ details.assignment ? 'Batas data yang dapat diakses berdasarkan penugasan akun.' : 'Tetapkan role dan cakupan agar akun memperoleh akses sesuai kewenangannya.' }}</p></div></div>
                        </section>
                    </div>
                </div>
                <footer class="admin-dialog-footer account-detail-footer"><p>Informasi akun dan penugasan yang tercatat.</p><div class="sip-tuntas-actions"><ActionButton variant="secondary" type="button" @click="detailDialog?.close()">Tutup</ActionButton><ActionButton v-if="permissions.assignAccess" variant="secondary" type="button" @click="assignDetailedAccount"><KeyRound :size="16" aria-hidden="true" />Atur akses</ActionButton><ActionButton v-if="permissions.update" type="button" @click="editDetailedAccount"><SquarePen :size="16" aria-hidden="true" />Ubah akun</ActionButton></div></footer>
            </template>
            <dl v-else class="record-detail-facts">
                <template v-for="[key, value] in detailEntries" :key="key"
                    ><div :class="{ 'record-detail-wide': typeof value === 'object' || ['body', 'description', 'message', 'instructions'].includes(String(key)) }">
                        <dt class="sip-tuntas-label">
                            {{
                                labels[key] ?? fields.find(field => field.name === String(key))?.label ?? String(key).replaceAll('_', ' ')
                            }}
                        </dt>
                        <dd
                            class="mt-1 text-sm break-words whitespace-pre-wrap"
                        >
                            <ul v-if="key === 'permission_ids' && Array.isArray(value)" class="record-permission-list"><li v-for="(permission, index) in value" :key="index"><ShieldCheck :size="15" aria-hidden="true" />{{ permission }}</li><li v-if="!value.length">Belum ada permission yang ditetapkan.</li></ul>
                            <WorkspaceValue v-else :value="value !== null && typeof value === 'object' ? value : value == null ? null : display(details as Row, String(key))" :labels="labels" />
                        </dd>
                    </div></template
                >
            </dl>
            <footer v-if="!isUserDirectory" class="admin-dialog-footer record-detail-footer">
                <p>Detail data yang tercatat dalam sistem.</p>
                <ActionButton variant="secondary" type="button" @click="detailDialog?.close()">Tutup detail</ActionButton>
            </footer>
        </ModalDialog>
    </Page>
</template>

<style scoped>
.audit-toolbar { display: grid; grid-template-columns: minmax(180px, 1.5fr) repeat(3, minmax(140px, 1fr)) auto; align-items: end; gap: 1rem; }
.audit-advanced-filters { grid-column: 1 / -1; grid-row: 2; padding: 0.9rem 0 0; border-top: 1px solid var(--border); }
.audit-advanced-filters summary { cursor: pointer; font-size: 0.75rem; color: var(--muted-foreground); }
.audit-advanced-filters > div { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; margin-top: 1rem; }
@media (max-width: 1199px) { .audit-toolbar { grid-template-columns: repeat(2, minmax(0, 1fr)); } .audit-advanced-filters { grid-row: auto; } .audit-advanced-filters > div { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 639px) { .audit-toolbar, .audit-advanced-filters > div { grid-template-columns: minmax(0, 1fr); } }

.record-detail-facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 2rem; }
.record-detail-facts > div { min-width: 0; padding: 1rem 0; border-bottom: 1px solid var(--border); }
.record-detail-facts > div:first-child { grid-column: 1 / -1; padding-top: 0; }
.record-detail-facts > div:first-child dd { font-size: 1.05rem; font-weight: 650; }
.record-detail-facts .record-detail-wide { grid-column: 1 / -1; }
.record-permission-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.6rem 1rem; }
.record-permission-list li { display: flex; gap: 0.5rem; align-items: start; min-width: 0; font-size: 0.8rem; }
.record-permission-list svg { flex-shrink: 0; margin-top: 0.2rem; color: var(--primary); }
@media (max-width: 639px) { .record-permission-list { grid-template-columns: minmax(0, 1fr); } }
.record-detail-facts dt { font-size: 0.75rem; font-weight: 500; color: var(--muted-foreground); }
.record-detail-facts dd { margin-top: 0.5rem; line-height: 1.7; }
.record-detail-footer p { font-size: 0.75rem; color: var(--muted-foreground); }
@media (max-width: 639px) { .record-detail-facts { grid-template-columns: minmax(0, 1fr); } }

.account-detail-layout { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 2rem; align-items: start; }
.account-detail-identity { display: flex; flex-direction: column; align-items: flex-start; min-width: 0; padding: 1.4rem; border: 1px solid var(--border); border-radius: 14px; background: var(--muted); }
.account-detail-monogram { display: grid; place-items: center; width: 76px; height: 76px; margin-bottom: 1.3rem; border: 1px solid color-mix(in srgb, var(--primary) 22%, var(--border)); border-radius: 20px; background: var(--accent); color: var(--accent-foreground); font-size: 1.6rem; font-weight: 700; letter-spacing: -0.05em; }
.account-detail-identity h3 { margin: 0; font-size: 1.35rem; font-weight: 730; line-height: 1.3; letter-spacing: -0.035em; overflow-wrap: anywhere; }
.account-detail-username { margin-top: 0.35rem; font-size: 0.8rem; color: var(--muted-foreground); overflow-wrap: anywhere; }
.account-detail-identity > .organization-status { margin-top: 1rem; }
.account-detail-created { display: flex; align-items: start; gap: 0.6rem; width: 100%; margin-top: 2rem; padding-top: 1rem; border-top: 1px solid var(--border); color: var(--muted-foreground); }
.account-detail-created > svg { flex-shrink: 0; margin-top: 0.15rem; }
.account-detail-created > div { display: grid; gap: 0.25rem; }
.account-detail-created span { font-size: 0.7rem; }
.account-detail-created time { color: var(--foreground); font-size: 0.75rem; line-height: 1.65; }
.account-detail-information { min-width: 0; padding-top: 0.25rem; }
.account-detail-section + .account-detail-section { margin-top: 2rem; }
.account-detail-section > header { display: flex; align-items: center; gap: 0.65rem; margin-bottom: 1.2rem; padding-bottom: 0.9rem; border-bottom: 1px solid var(--border); }
.account-detail-section > header > svg { color: var(--primary); flex-shrink: 0; }
.account-detail-section h3 { font-size: 0.9rem; font-weight: 700; letter-spacing: -0.015em; }
.account-detail-facts { display: grid; gap: 1.1rem; }
.account-detail-facts > div { display: grid; grid-template-columns: 110px minmax(0, 1fr); gap: 1rem; align-items: baseline; }
.account-detail-facts dt { color: var(--muted-foreground); font-size: 0.78rem; }
.account-detail-facts dd { font-weight: 550; font-size: 0.85rem; overflow-wrap: anywhere; }
.account-detail-role > span, .account-detail-scope span { display: block; color: var(--muted-foreground); font-size: 0.75rem; }
.account-detail-role > strong { display: block; margin-top: 0.3rem; font-size: 1.25rem; font-weight: 700; letter-spacing: -0.025em; }
.account-detail-role p, .account-detail-scope p { max-width: 48ch; margin-top: 0.35rem; font-size: 0.76rem; line-height: 1.6; color: var(--muted-foreground); }
.account-detail-scope { display: flex; align-items: start; gap: 0.8rem; margin-top: 1.5rem; }
.account-detail-scope > svg { flex-shrink: 0; margin-top: 0.15rem; color: var(--primary); }
.account-detail-scope strong { display: block; margin-top: 0.3rem; font-size: 0.9rem; font-weight: 650; }
@media (max-width: 767px) {
    .account-detail-layout { grid-template-columns: minmax(0, 1fr); gap: 1.5rem; }
    .account-detail-identity { display: grid; grid-template-columns: 64px minmax(0, 1fr); column-gap: 1rem; padding: 1.1rem; align-items: center; }
    .account-detail-monogram { grid-row: span 3; width: 64px; height: 64px; margin: 0; border-radius: 16px; font-size: 1.4rem; }
    .account-detail-identity h3 { font-size: 1.15rem; }
    .account-detail-username { margin-top: 0.15rem; }
    .account-detail-identity > .organization-status { justify-self: start; margin-top: 0.6rem; }
    .account-detail-created { grid-column: 1 / -1; margin-top: 1rem; }
    .account-detail-facts > div { grid-template-columns: 96px minmax(0, 1fr); gap: 0.75rem; }
    .account-detail-footer > .sip-tuntas-actions { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .account-detail-footer > .sip-tuntas-actions > :last-child:nth-child(3) { grid-column: 1 / -1; }
}
.admin-dialog-section-heading { margin-bottom: 1.4rem; }
.admin-dialog-section-heading h3 { margin: 0; font-size: 0.95rem; font-weight: 700; letter-spacing: -0.02em; }
.admin-dialog-section-heading p { margin-top: 0.35rem; color: var(--muted-foreground); font-size: 0.8rem; }
.admin-change-reason, .admin-action-audit { margin-top: 0.5rem; padding-top: 1.4rem; border-top: 1px solid var(--border); }
.admin-action-audit { margin-top: 1.5rem; }
.admin-action-context { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 1rem 1.2rem; border: 1px solid var(--border); border-radius: 12px; background: var(--muted); }
.admin-action-context > div { display: grid; gap: 0.15rem; min-width: 0; }
.admin-context-label { font-size: 0.72rem; color: var(--muted-foreground); }
.admin-action-context strong { font-size: 1rem; font-weight: 700; }
.admin-action-context > div > span:last-child:not(.admin-context-label) { font-size: 0.8rem; color: var(--muted-foreground); }
.admin-action-impact { display: flex; align-items: start; gap: 0.7rem; padding: 1rem 0; margin-bottom: 1.1rem; }
.admin-action-impact > svg { flex-shrink: 0; margin-top: 0.15rem; color: var(--primary); }
.admin-action-impact strong { font-size: 0.8rem; font-weight: 650; }
.admin-action-impact p { margin-top: 0.25rem; font-size: 0.8rem; color: var(--muted-foreground); line-height: 1.65; }
.admin-action-impact.is-caution { padding: 1rem; margin-top: 1rem; border: 1px solid color-mix(in srgb, var(--destructive) 55%, var(--border)); border-radius: 10px; }
.admin-action-impact.is-caution > svg { color: var(--destructive); }
.admin-action-fields { padding-top: 0.25rem; }
.admin-action-confirmation { margin-top: 1.5rem; padding-top: 1.4rem; border-top: 1px solid var(--border); }
.admin-permission-editor { min-width: 0; }
.admin-permission-editor > legend { margin-bottom: 0.75rem; font-size: 0.95rem; font-weight: 700; }
.admin-permission-toolbar { display: grid; gap: 0.5rem; margin-bottom: 1rem; }
.admin-permission-toolbar > label { font-size: 0.8rem; font-weight: 600; }
.admin-permission-search { position: relative; }
.admin-permission-search > svg { position: absolute; top: 50%; left: 0.8rem; transform: translateY(-50%); color: var(--muted-foreground); pointer-events: none; }
.admin-permission-search :deep(input) { padding-left: 2.4rem; }
.admin-permission-toolbar > p { font-size: 0.75rem; color: var(--muted-foreground); }
.admin-permission-toolbar > p strong { color: var(--foreground); font-variant-numeric: tabular-nums; }
.admin-permission-group { margin-bottom: 0.7rem; border: 1px solid var(--border); border-radius: 10px; overflow: clip; }
.admin-permission-group > summary { display: flex; align-items: center; gap: 0.75rem; padding: 0.9rem 1rem; background: var(--muted); list-style: none; cursor: pointer; }
.admin-permission-group > summary::-webkit-details-marker { display: none; }
.admin-permission-group > summary > span { flex: 1; font-weight: 650; font-size: 0.82rem; text-transform: capitalize; }
.admin-permission-group > summary > small { font-size: 0.7rem; color: var(--muted-foreground); font-variant-numeric: tabular-nums; }
.admin-permission-group[open] > summary { border-bottom: 1px solid var(--border); }
.admin-permission-group[open] > summary > svg { transform: rotate(180deg); }
.admin-permission-options { padding: 0.35rem 1rem; }
.admin-permission-options .sip-tuntas-check { align-items: flex-start; gap: 0.8rem; padding-block: 0.85rem; }
.admin-permission-options .sip-tuntas-check + .sip-tuntas-check { border-top: 1px solid var(--border); }
.admin-permission-options :deep([data-slot='checkbox']) { flex-shrink: 0; margin-top: 0.15rem; }
.admin-permission-options .sip-tuntas-check > span { min-width: 0; font-size: 0.8rem; font-weight: 600; overflow-wrap: anywhere; }
.admin-permission-options small { margin-top: 0.2rem; font-size: 0.75rem; font-weight: 400; line-height: 1.5; }
.admin-permission-empty { padding: 1.5rem; border: 1px dashed var(--input); border-radius: 10px; color: var(--muted-foreground); text-align: center; }
.admin-dialog-footer { position: sticky; bottom: -1.5rem; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.8rem; margin: 1.75rem -1.75rem -1.5rem; padding: 1rem 1.75rem; border-top: 1px solid var(--border); background: var(--card); }
.admin-dialog-footer > p { font-size: 0.72rem; color: var(--muted-foreground); }
.admin-dialog-footer > .sip-tuntas-actions { margin-left: auto; }
@media (max-width: 767px) {
    .admin-dialog-footer { bottom: -1.25rem; margin-inline: -1.25rem; margin-bottom: -1.25rem; padding: 1rem 1.25rem; }
    .admin-dialog-footer > p { width: 100%; }
    .admin-dialog-footer > .sip-tuntas-actions { width: 100%; display: grid; grid-template-columns: auto minmax(0, 1fr); }
    .admin-action-context { align-items: start; padding: 1rem; }
    .admin-permission-group > summary { padding: 0.8rem; gap: 0.5rem; }
    .admin-permission-options { padding-inline: 0.8rem; }
}
.organization-directory {
    overflow: hidden;
    padding: 0;
    border-radius: 1rem;
    box-shadow: 0 10px 28px rgb(32 38 58 / 0.07);
}

.organization-directory-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    padding: 1.4rem 1.5rem;
    border-bottom: 1px solid var(--border);
}

.organization-directory-heading h2 {
    margin: 0;
    color: var(--foreground);
    font-size: 1.05rem;
    font-weight: 700;
    letter-spacing: -0.02em;
}

.organization-directory-heading p {
    max-width: 54ch;
    margin: 0.35rem 0 0;
    color: var(--muted-foreground);
    font-size: 0.875rem;
    line-height: 1.5;
}

.organization-count {
    flex: 0 0 auto;
    min-width: 6.5rem;
    text-align: right;
}

.organization-count strong,
.organization-count span {
    display: block;
}

.organization-count strong {
    color: var(--foreground);
    font-size: 1.5rem;
    font-variant-numeric: tabular-nums;
    font-weight: 700;
    letter-spacing: -0.04em;
    line-height: 1.1;
}

.organization-count span {
    margin-top: 0.25rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}

.organization-search {
    align-items: flex-end;
    margin: 0;
    padding: 1.25rem 1.5rem 0.75rem;
}

.organization-search-submit {
    margin-top: 0 !important;
}

.organization-result-range {
    margin: 0;
    padding: 0 1.5rem 0.75rem;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    font-variant-numeric: tabular-nums;
}

.organization-scroll-hint {
    display: none;
    margin: 0;
    padding: 0 1.25rem 0.75rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}

.organization-directory :deep(.sip-tuntas-table-wrap) {
    overflow-x: auto;
    border: 0;
    border-top: 1px solid var(--border);
    border-radius: 0;
    scrollbar-color: var(--input) transparent;
    scrollbar-width: thin;
}

.organization-directory :deep(.sip-tuntas-table) {
    min-width: 70rem;
    border-collapse: separate;
    border-spacing: 0;
}

.organization-directory :deep(.sip-tuntas-table th) {
    background: color-mix(in srgb, var(--muted) 72%, var(--card));
    color: var(--muted-foreground);
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.035em;
    text-transform: uppercase;
}

.organization-directory :deep(.sip-tuntas-table th),
.organization-directory :deep(.sip-tuntas-table td) {
    padding: 0.95rem 1rem;
}

.organization-directory :deep(.sip-tuntas-table td) {
    color: var(--foreground);
    vertical-align: middle;
}

.organization-directory :deep(.sip-tuntas-table tbody tr:not(:last-child) td) {
    border-bottom-color: color-mix(in srgb, var(--border) 68%, transparent);
}

.organization-directory :deep(.sip-tuntas-table tbody tr:hover td) {
    background: color-mix(in srgb, var(--muted) 42%, var(--card));
}

.organization-directory :deep(.sip-tuntas-table tbody tr td) {
    transition: background-color 150ms ease;
}

.organization-directory :deep(.sip-tuntas-table th:first-child),
.organization-directory :deep(.sip-tuntas-table td:first-child) {
    padding-left: 1.5rem;
}

.organization-directory :deep(.sip-tuntas-table th:last-child),
.organization-directory :deep(.sip-tuntas-table td:last-child) {
    padding-right: 1.5rem;
}

.organization-directory :deep(.sip-tuntas-table th:nth-child(1)) {
    min-width: 17rem;
}

.organization-directory :deep(.sip-tuntas-table th:nth-child(2)) {
    min-width: 9rem;
}

.organization-directory :deep(.sip-tuntas-table th:nth-child(3)) {
    min-width: 15rem;
}

.organization-unit-name {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    min-height: 2rem;
    color: var(--foreground);
    font-weight: 650;
}

.organization-unit-name.is-child {
    padding-left: 1.5rem;
    font-weight: 560;
}

.organization-tree-branch {
    position: relative;
    width: 0.9rem;
    height: 1.1rem;
    flex: 0 0 auto;
    margin-top: -0.55rem;
    border-bottom: 1px solid var(--border);
    border-left: 1px solid var(--border);
    border-bottom-left-radius: 0.35rem;
}

.organization-code {
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    font-variant-numeric: tabular-nums;
}

.organization-status {
    display: inline-flex;
    min-height: 1.75rem;
    align-items: center;
    padding: 0.2rem 0.55rem;
    border: 1px solid var(--border);
    border-radius: 0.45rem;
    font-size: 0.75rem;
    font-weight: 650;
    white-space: nowrap;
}

.organization-status.is-active {
    border-color: #a7d8bc;
    background: #edf8f1;
    color: #14532d;
}

.dark .organization-status.is-active {
    border-color: #376b4d;
    background: #183a2a;
    color: #c1f0d1;
}

.organization-status.is-inactive {
    background: var(--muted);
    color: var(--muted-foreground);
}

.organization-row-actions {
    flex-wrap: nowrap;
    gap: 0.35rem;
}

.organization-row-actions :deep(.sip-tuntas-button) {
    min-height: 2.75rem;
    padding: 0.45rem 0.65rem;
    font-size: 0.8125rem;
    white-space: nowrap;
}

.organization-directory :deep(.sip-tuntas-empty) {
    padding: 3rem 1.25rem;
    line-height: 1.6;
}

.organization-directory :deep(.sip-tuntas-pagination) {
    margin: 0;
    padding: 1rem 1.5rem 1.25rem;
    border-top: 1px solid var(--border);
}

.dark .organization-directory {
    box-shadow: 0 12px 30px rgb(0 0 0 / 0.18);
}

.employee-directory,
.training-register {
    overflow: hidden;
    padding: 0;
    border-radius: 1rem;
    box-shadow: 0 10px 28px rgb(32 38 58 / 0.07);
}

.admin-custom-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    padding: 1.4rem 1.5rem;
    border-bottom: 1px solid var(--border);
}

.admin-custom-heading h2 {
    margin: 0;
    color: var(--foreground);
    font-size: 1.05rem;
    font-weight: 700;
    letter-spacing: -0.02em;
}

.admin-custom-heading p {
    max-width: 54ch;
    margin: 0.35rem 0 0;
    color: var(--muted-foreground);
    font-size: 0.875rem;
    line-height: 1.5;
}

.admin-custom-count {
    flex: 0 0 auto;
    min-width: 7.5rem;
    text-align: right;
}

.admin-custom-count strong,
.admin-custom-count span {
    display: block;
}

.admin-custom-count strong {
    color: var(--foreground);
    font-size: 1.5rem;
    font-variant-numeric: tabular-nums;
    font-weight: 700;
    letter-spacing: -0.04em;
    line-height: 1.1;
}

.admin-custom-count span {
    margin-top: 0.25rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}

.admin-custom-search {
    align-items: flex-end;
    margin: 0;
    padding: 1.25rem 1.5rem 0.75rem;
}

.admin-custom-search-submit {
    margin-top: 0 !important;
}

.admin-custom-result-range {
    margin: 0;
    padding: 0 1.5rem 0.75rem;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    font-variant-numeric: tabular-nums;
}

.admin-custom-scroll-hint {
    display: none;
    margin: 0;
    padding: 0 1.25rem 0.75rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}

.employee-directory :deep(.sip-tuntas-table-wrap),
.training-register :deep(.sip-tuntas-table-wrap) {
    overflow-x: auto;
    border: 0;
    border-top: 1px solid var(--border);
    border-radius: 0;
    scrollbar-color: var(--input) transparent;
    scrollbar-width: thin;
}

.employee-directory :deep(.sip-tuntas-table),
.training-register :deep(.sip-tuntas-table) {
    min-width: 70rem;
    border-collapse: separate;
    border-spacing: 0;
}

.employee-directory :deep(.sip-tuntas-table th),
.training-register :deep(.sip-tuntas-table th) {
    background: color-mix(in srgb, var(--muted) 72%, var(--card));
    color: var(--muted-foreground);
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.035em;
    text-transform: uppercase;
}

.employee-directory :deep(.sip-tuntas-table th),
.employee-directory :deep(.sip-tuntas-table td),
.training-register :deep(.sip-tuntas-table th),
.training-register :deep(.sip-tuntas-table td) {
    padding: 0.95rem 1rem;
}

.employee-directory :deep(.sip-tuntas-table td),
.training-register :deep(.sip-tuntas-table td) {
    color: var(--foreground);
    vertical-align: middle;
    transition: background-color 150ms ease;
}

.employee-directory :deep(.sip-tuntas-table tbody tr:hover td),
.training-register :deep(.sip-tuntas-table tbody tr:hover td) {
    background: color-mix(in srgb, var(--muted) 42%, var(--card));
}

.employee-directory :deep(.sip-tuntas-table th:first-child),
.employee-directory :deep(.sip-tuntas-table td:first-child),
.training-register :deep(.sip-tuntas-table th:first-child),
.training-register :deep(.sip-tuntas-table td:first-child) {
    padding-left: 1.5rem;
}

.employee-directory :deep(.sip-tuntas-table th:last-child),
.employee-directory :deep(.sip-tuntas-table td:last-child),
.training-register :deep(.sip-tuntas-table th:last-child),
.training-register :deep(.sip-tuntas-table td:last-child) {
    padding-right: 1.5rem;
}

.employee-directory :deep(.sip-tuntas-table th:nth-child(1)) {
    min-width: 18rem;
}

.employee-directory :deep(.sip-tuntas-table th:nth-child(2)) {
    min-width: 17rem;
}

.training-register :deep(.sip-tuntas-table th:nth-child(1)) {
    min-width: 19rem;
}

.training-register :deep(.sip-tuntas-table th:nth-child(2)) {
    min-width: 15rem;
}

.employee-name-cell,
.training-name-cell {
    display: flex;
    min-width: 12rem;
    flex-direction: column;
    gap: 0.25rem;
}

.employee-name-cell strong,
.training-name-cell strong {
    color: var(--foreground);
    font-size: 0.9rem;
    font-weight: 650;
}

.employee-name-cell span {
    color: var(--muted-foreground);
    font-size: 0.8rem;
}

.admin-record-code {
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    font-variant-numeric: tabular-nums;
}

.admin-record-status {
    display: inline-flex;
    min-height: 1.75rem;
    align-items: center;
    padding: 0.2rem 0.55rem;
    border: 1px solid var(--border);
    border-radius: 0.45rem;
    font-size: 0.75rem;
    font-weight: 650;
    white-space: nowrap;
}

.admin-record-status.is-active {
    border-color: #a7d8bc;
    background: #edf8f1;
    color: #14532d;
}

.dark .admin-record-status.is-active {
    border-color: #376b4d;
    background: #183a2a;
    color: #c1f0d1;
}

.admin-record-status.is-inactive {
    background: var(--muted);
    color: var(--muted-foreground);
}

.admin-record-actions {
    flex-wrap: nowrap;
    gap: 0.35rem;
}

.admin-record-actions :deep(.sip-tuntas-button) {
    min-height: 2.75rem;
    padding: 0.45rem 0.65rem;
    font-size: 0.8125rem;
    white-space: nowrap;
}

.employee-directory :deep(.sip-tuntas-empty),
.training-register :deep(.sip-tuntas-empty) {
    padding: 3rem 1.25rem;
    line-height: 1.6;
}

.employee-directory :deep(.sip-tuntas-pagination),
.training-register :deep(.sip-tuntas-pagination) {
    margin: 0;
    padding: 1rem 1.5rem 1.25rem;
    border-top: 1px solid var(--border);
}

.dark .employee-directory,
.dark .training-register {
    box-shadow: 0 12px 30px rgb(0 0 0 / 0.18);
}

.employee-roster {
    margin: 0 1.5rem 1.25rem;
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 0.9rem;
    background: var(--card);
}

.employee-roster-row {
    display: grid;
    grid-template-columns:
        2.5rem minmax(13rem, 1.6fr) minmax(8rem, 0.8fr)
        minmax(8rem, 0.8fr) auto minmax(10rem, auto);
    align-items: center;
    gap: 1.1rem;
    min-height: 6.6rem;
    padding: 1rem 1.2rem;
    border-bottom: 1px solid var(--border);
    transition:
        background-color 160ms ease,
        transform 160ms ease;
}

.employee-roster-row:last-child {
    border-bottom: 0;
}
.employee-roster-row:hover {
    background: color-mix(in srgb, var(--muted) 45%, var(--card));
}
.employee-roster-index {
    align-self: start;
    padding-top: 0.25rem;
    color: var(--muted-foreground);
    font-size: 0.72rem;
    font-variant-numeric: tabular-nums;
}
.employee-roster-identity {
    min-width: 0;
}
.employee-roster-kicker,
.training-entry-year,
.roster-label {
    display: block;
    color: var(--muted-foreground);
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.07em;
    text-transform: uppercase;
}
.employee-roster-identity h3,
.training-entry-main h3 {
    margin: 0.3rem 0 0;
    color: var(--foreground);
    font-size: 0.98rem;
    font-weight: 700;
    letter-spacing: -0.025em;
    line-height: 1.35;
}
.employee-roster-identity p {
    margin: 0.2rem 0 0;
    color: var(--muted-foreground);
    font-size: 0.82rem;
}
.employee-roster-detail {
    min-width: 0;
}
.employee-roster-detail strong {
    display: block;
    overflow-wrap: anywhere;
    margin-top: 0.35rem;
    color: var(--foreground);
    font-size: 0.84rem;
    font-weight: 600;
}
.employee-roster-detail .admin-record-code {
    color: var(--foreground);
}
.employee-roster-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
}
.employee-roster-actions :deep(.sip-tuntas-button),
.training-entry-actions :deep(.sip-tuntas-button) {
    min-height: 2.75rem;
    padding: 0.45rem 0.75rem;
    font-size: 0.8125rem;
    white-space: nowrap;
}
.employee-roster-empty,
.training-timeline-empty {
    padding: 2.75rem 1.25rem;
    color: var(--muted-foreground);
    text-align: center;
}

.training-timeline {
    position: relative;
    display: grid;
    gap: 0;
    margin: 0 1.5rem 1.25rem;
    padding: 0 0 0 1.1rem;
}

.training-timeline::before {
    position: absolute;
    top: 1.5rem;
    bottom: 1.5rem;
    left: 5.1rem;
    width: 1px;
    background: var(--border);
    content: '';
}
.training-entry {
    position: relative;
    display: grid;
    grid-template-columns: 3.2rem minmax(0, 1fr) auto;
    align-items: center;
    gap: 1.45rem;
    padding: 1.15rem 1.2rem 1.15rem 0;
    border-bottom: 1px solid var(--border);
}
.training-entry:last-child {
    border-bottom: 0;
}
.training-entry::before {
    position: absolute;
    left: 3.7rem;
    top: 50%;
    width: 0.7rem;
    height: 0.7rem;
    border: 2px solid var(--primary);
    border-radius: 50%;
    background: var(--card);
    box-shadow: 0 0 0 4px color-mix(in srgb, var(--primary) 11%, var(--card));
    content: '';
    transform: translateY(-50%);
}
.training-entry-date {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}
.training-entry-date strong {
    color: var(--foreground);
    font-size: 1.2rem;
    font-variant-numeric: tabular-nums;
    line-height: 1;
}
.training-entry-date span {
    margin-top: 0.35rem;
    color: var(--muted-foreground);
    font-size: 0.7rem;
    white-space: nowrap;
}
.training-entry-main {
    min-width: 0;
    padding-left: 1.15rem;
}
.training-entry-main h3 {
    font-size: 1.02rem;
}
.training-entry-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
    margin-top: 0.75rem;
}
.training-entry-meta span {
    min-width: 9rem;
}
.training-entry-meta strong {
    display: block;
    margin-top: 0.2rem;
    color: var(--foreground);
    font-size: 0.82rem;
    font-weight: 550;
}
.training-entry-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
}

.dark .employee-roster,
.dark .training-timeline {
    background: var(--card);
}
.dark .employee-roster-row:hover {
    background: color-mix(in srgb, var(--muted) 60%, var(--card));
}

:global(.access-user-page .sip-tuntas-heading) {
    align-items: center;
    gap: 1.25rem;
    margin-bottom: 1.25rem;
    padding: 1.2rem 1.45rem;
    border: 1px solid var(--border);
    border-radius: 1rem;
    background: var(--card);
    box-shadow: 0 8px 24px rgb(32 38 58 / 0.055);
}
:global(.access-user-page .sip-tuntas-heading h1) {
    margin-bottom: 0.35rem;
    font-size: clamp(1.7rem, 2.2vw, 2.1rem);
    letter-spacing: -0.035em;
}
:global(.access-user-page .sip-tuntas-heading .sip-tuntas-eyebrow) {
    margin-bottom: 0.4rem;
    color: var(--primary);
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.055em;
}
:global(.access-user-page .sip-tuntas-heading .sip-tuntas-muted) {
    max-width: 42rem;
    line-height: 1.55;
}
:global(.access-user-page .sip-tuntas-heading > .sip-tuntas-actions) {
    flex: 0 0 auto;
}
:global(.dark .access-user-page .sip-tuntas-heading) {
    box-shadow: 0 10px 28px rgb(0 0 0 / 0.2);
}
.access-directory {
    overflow: hidden;
    padding: 0;
    border-radius: 1rem;
    box-shadow: 0 10px 28px rgb(32 38 58 / 0.07);
}

.dark .access-directory {
    box-shadow: 0 12px 30px rgb(0 0 0 / 0.18);
}
.access-user-page :deep(.sip-tuntas-dialog.access-user-dialog) {
    width: min(46rem, calc(100vw - 2rem));
    max-width: none;
    padding: 1.4rem 1.55rem 1.5rem;
    border-radius: 1rem;
    box-shadow: 0 24px 64px rgb(22 28 48 / 0.2);
}
.access-user-page :deep(.sip-tuntas-dialog.access-user-dialog-editor) {
    width: min(54rem, calc(100vw - 2rem));
}
.dark .access-user-page :deep(.sip-tuntas-dialog.access-user-dialog) {
    box-shadow: 0 26px 70px rgb(0 0 0 / 0.52);
}
.access-user-page :deep(.access-user-dialog .sip-tuntas-dialog-header) {
    margin-bottom: 1.25rem;
    padding-bottom: 1.1rem;
}
.access-user-page :deep(.access-user-dialog-form .sip-tuntas-form-grid) {
    gap: 1.05rem 1.2rem;
}
.access-user-page :deep(.access-user-dialog-form .sip-tuntas-field > label) {
    color: var(--foreground);
    font-size: 0.82rem;
    font-weight: 650;
}
.access-user-page :deep(.access-user-dialog-form .sip-tuntas-field input:not([type='checkbox'])),
.access-user-page :deep(.access-user-dialog-form .sip-tuntas-field select),
.access-user-page :deep(.access-user-dialog-form .sip-tuntas-field textarea) {
    min-height: 2.9rem;
    border-radius: 0.65rem;
}
.access-user-page :deep(.access-user-dialog-intro) {
    margin-bottom: 1.15rem;
    padding: 0.95rem 1rem;
    border: 1px solid color-mix(in srgb, var(--primary) 18%, var(--border));
    border-radius: 0.75rem;
    background: color-mix(in srgb, var(--primary) 5%, var(--card));
}
.access-user-page :deep(.access-user-dialog-intro strong) {
    display: block;
    margin-bottom: 0.25rem;
    color: var(--foreground);
    font-size: 0.78rem;
    font-weight: 700;
}
.access-user-page :deep(.access-user-dialog-intro p) {
    margin: 0;
    color: var(--muted-foreground);
    font-size: 0.82rem;
    line-height: 1.5;
}
.access-user-page :deep(.access-user-dialog-profile),
.access-user-page :deep(.access-user-detail-profile) {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 0.8rem;
    margin-bottom: 1rem;
    padding: 0.9rem 1rem;
    border: 1px solid var(--border);
    border-radius: 0.8rem;
    background: color-mix(in srgb, var(--muted) 56%, var(--card));
}
.access-user-page :deep(.access-user-dialog-profile > div),
.access-user-page :deep(.access-user-detail-profile > div) {
    display: flex;
    min-width: 0;
    flex: 1 1 auto;
    flex-direction: column;
    gap: 0.16rem;
}
.access-user-page :deep(.access-user-dialog-profile strong),
.access-user-page :deep(.access-user-detail-profile strong) {
    overflow-wrap: anywhere;
    color: var(--foreground);
    font-size: 0.88rem;
    font-weight: 700;
}
.access-user-page :deep(.access-user-dialog-profile > div > span),
.access-user-page :deep(.access-user-detail-profile > div > span) {
    overflow-wrap: anywhere;
    color: var(--muted-foreground);
    font-size: 0.76rem;
}
.access-user-page :deep(.access-user-dialog-profile .admin-record-status),
.access-user-page :deep(.access-user-detail-profile .admin-record-status) {
    flex: 0 0 auto;
}
.access-user-page :deep(.access-user-dialog-form .sip-tuntas-actions) {
    justify-content: flex-end;
    gap: 0.65rem;
    margin-top: 1.25rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
}
.access-user-page :deep(.access-user-dialog-form .sip-tuntas-actions .sip-tuntas-button) {
    min-width: 8.25rem;
    border-radius: 0.65rem;
}
.access-user-page :deep(.access-user-detail-grid) {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
    margin: 0;
}
.access-user-page :deep(.access-user-detail-grid > div) {
    min-width: 0;
    padding: 0.9rem 1rem;
    border: 1px solid var(--border);
    border-radius: 0.75rem;
    background: color-mix(in srgb, var(--muted) 42%, var(--card));
}
.access-user-page :deep(.access-user-detail-grid dt) {
    margin-bottom: 0.35rem;
    color: var(--muted-foreground);
    font-size: 0.72rem;
    font-weight: 650;
}
.access-user-page :deep(.access-user-detail-grid dd) {
    overflow-wrap: anywhere;
    margin: 0;
    color: var(--foreground);
    font-size: 0.84rem;
    font-weight: 620;
    line-height: 1.45;
}
.access-directory-toolbar {
    display: grid;
    grid-template-columns: minmax(14rem, 1.65fr) repeat(3, minmax(9rem, 1fr)) auto;
    align-items: end;
    gap: 0.75rem;
    margin: 0;
    padding: 0.9rem 1.1rem 0.8rem;
    border-bottom: 1px solid var(--border);
    background: color-mix(in srgb, var(--muted) 48%, var(--card));
}
.access-directory-toolbar > .min-w-0 { min-width: 0; }
.access-directory-toolbar :deep(.sip-tuntas-label) { margin-bottom: 0.3rem; font-size: 0.72rem; }
.access-directory-toolbar :deep(.sip-tuntas-input),
.access-directory-toolbar :deep(.sip-tuntas-select) { min-height: 2.75rem; background-color: var(--card); }
.access-directory-toolbar .access-filter-select { min-width: 0; }
.access-directory-toolbar .admin-custom-search-submit { margin-top: 0 !important; }
.access-toolbar-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.65rem;
}
.access-view-switch {
    display: inline-flex;
    flex: 0 0 auto;
    align-items: center;
    gap: 0.2rem;
    min-height: 2.75rem;
    padding: 0.2rem;
    border: 1px solid var(--border);
    border-radius: 0.65rem;
    background: var(--card);
}
.access-view-switch button {
    min-height: 2.25rem;
    padding: 0.35rem 0.72rem;
    border: 0;
    border-radius: 0.45rem;
    background: transparent;
    color: var(--muted-foreground);
    font-size: 0.78rem;
    font-weight: 650;
    cursor: pointer;
    transition: background-color 150ms ease, color 150ms ease, box-shadow 150ms ease;
}
.access-view-switch button.selected {
    background: var(--primary);
    color: var(--primary-foreground);
    box-shadow: 0 1px 3px rgb(32 38 58 / 0.16);
}
.access-view-switch button:focus-visible { outline: 3px solid var(--ring); outline-offset: 2px; }
.access-directory .admin-custom-result-range {
    margin: 0;
    padding: 0.875rem 1.5rem;
    border: 0;
    font-size: 0.8125rem;
    font-weight: 500;
    line-height: 1.5;
    font-variant-numeric: tabular-nums;
}
.access-directory-roles .admin-custom-result-range {
    padding-inline: 2rem;
}
.access-directory :deep(.sip-tuntas-table-wrap) {
    margin: 0 1.1rem 0.75rem;
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 0.75rem;
    background: var(--card);
    scrollbar-color: var(--input) transparent;
    scrollbar-width: thin;
}
.access-directory :deep(.sip-tuntas-table) { width: 100%; min-width: 65rem; border-collapse: separate; border-spacing: 0; }
.access-directory-users :deep(.sip-tuntas-table) { min-width: 60rem; }
.access-directory-users :deep(.sip-tuntas-table th:nth-child(1)) { min-width: 14rem; }
.access-directory-users :deep(.sip-tuntas-table th:nth-child(2)) { min-width: 14rem; }
.access-directory-users :deep(.sip-tuntas-table th:nth-child(4)) { min-width: 12rem; }
.access-directory-roles :deep(.sip-tuntas-table) { min-width: 62rem; }
.access-directory-roles :deep(.sip-tuntas-table th:nth-child(1)) { min-width: 13rem; }
.access-directory-roles :deep(.sip-tuntas-table th:nth-child(2)) { min-width: 18rem; }
.access-directory :deep(.sip-tuntas-table th) {
    padding: 0.75rem 0.9rem;
    background: color-mix(in srgb, var(--muted) 84%, var(--card));
    color: var(--muted-foreground);
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.045em;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}
.access-directory :deep(.sip-tuntas-table td) { padding: 0.72rem 0.9rem; color: var(--foreground); font-size: 0.82rem; vertical-align: middle; }
.access-directory :deep(.sip-tuntas-table tbody tr:not(:last-child) td) { border-bottom: 1px solid color-mix(in srgb, var(--border) 76%, transparent); }
.access-directory :deep(.sip-tuntas-table tbody tr:not(:has(.sip-tuntas-empty)):hover td) { background: color-mix(in srgb, var(--muted) 44%, var(--card)); }
.access-directory :deep(.sip-tuntas-table td:last-child),
.access-directory :deep(.sip-tuntas-table th:last-child) { width: 8.5rem; text-align: right; }
.access-directory-users :deep(.sip-tuntas-table-wrap) {
    margin: 0;
    border: 0;
    border-top: 1px solid var(--border);
    border-radius: 0;
}
.access-directory-users :deep(.sip-tuntas-table th) {
    background: color-mix(in srgb, var(--muted) 72%, var(--card));
    font-size: 0.7rem;
    letter-spacing: 0.035em;
}
.access-directory-users :deep(.sip-tuntas-table th),
.access-directory-users :deep(.sip-tuntas-table td) {
    padding: 0.95rem 1rem;
}
.access-directory-users :deep(.sip-tuntas-table td) {
    font-size: 0.875rem;
}
.access-directory-users :deep(.sip-tuntas-table th:first-child),
.access-directory-users :deep(.sip-tuntas-table td:first-child) {
    padding-left: 1.5rem;
}
.access-directory-users :deep(.sip-tuntas-table th:last-child),
.access-directory-users :deep(.sip-tuntas-table td:last-child) {
    padding-right: 1.5rem;
}
.access-directory-users :deep(.sip-tuntas-table tbody tr:not(:last-child) td) {
    border-bottom-color: color-mix(in srgb, var(--border) 68%, transparent);
}
.access-directory-users :deep(.sip-tuntas-table tbody tr:not(:has(.sip-tuntas-empty)):hover td) {
    background: color-mix(in srgb, var(--muted) 42%, var(--card));
}
.access-directory-users :deep(.sip-tuntas-table tbody tr td) {
    transition: background-color 150ms ease;
}
.access-table-person { display: flex; min-width: 13rem; align-items: center; gap: 0.7rem; }
.access-table-person > span:last-child,
.access-table-role { display: flex; min-width: 0; flex-direction: column; gap: 0.17rem; }
.access-table-person strong,
.access-table-role strong,
.access-table-primary { color: var(--foreground); font-weight: 680; }
.access-table-person small,
.access-table-role small { color: var(--muted-foreground); font-size: 0.74rem; }
.access-table-permission-count { display: inline-grid; min-width: 1.75rem; min-height: 1.75rem; place-items: center; margin-right: 0.25rem; border-radius: 0.45rem; background: color-mix(in srgb, var(--primary) 10%, var(--card)); color: var(--primary); font-size: 0.76rem; font-weight: 700; font-variant-numeric: tabular-nums; }

.user-access-list,
.role-register {
    margin: 0 1.5rem 1.25rem;
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 0.85rem;
    background: var(--card);
}
.user-access-list.is-grid,
.role-register.is-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem; overflow: visible; border: 0; background: transparent; }
.user-access-list.is-grid {
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 19rem), 1fr));
    gap: 1rem;
    margin: 0.15rem 1.1rem 1.4rem;
}
.user-access-card {
    display: flex;
    min-width: 0;
    flex-direction: column;
    overflow: hidden;
    padding: 1.15rem;
    border: 1px solid var(--border);
    border-radius: 0.9rem;
    background: var(--card);
    box-shadow: 0 5px 16px rgb(32 38 58 / 0.035);
    transition: border-color 160ms ease, box-shadow 160ms ease, transform 160ms ease;
}
.user-access-card:hover {
    transform: translateY(-2px);
    border-color: color-mix(in srgb, var(--primary) 34%, var(--border));
    box-shadow: 0 10px 24px rgb(32 38 58 / 0.08);
}
.user-access-card-heading {
    display: flex;
    min-width: 0;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border);
}
.user-access-card-heading .user-access-identity { gap: 0.7rem; }
.user-access-card-heading .admin-record-status { flex: 0 0 auto; }
.user-access-card-heading .admin-record-status { margin-top: 0.1rem; }
.user-access-card-details {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 0.8fr);
    gap: 1rem;
    padding: 1rem 0 1.1rem;
}
.user-access-card-footer {
    display: flex;
    justify-content: flex-end;
    margin-top: auto;
    padding-top: 0.75rem;
    border-top: 1px solid var(--border);
}
.user-access-card-footer :deep(.sip-tuntas-button) {
    min-height: 2.55rem;
    padding: 0.4rem 0.7rem;
    font-size: 0.78rem;
}
.user-access-list.is-grid > .access-empty { grid-column: 1 / -1; }
.role-register.is-grid .role-register-main { width: 100%; }
.role-register-entry:last-of-type {
    border-bottom: 0;
}
.role-register-entry:hover {
    background: color-mix(in srgb, var(--muted) 48%, var(--card));
}
.user-access-identity {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 0.8rem;
}
.user-access-monogram {
    display: grid;
    flex: 0 0 2.65rem;
    width: 2.65rem;
    height: 2.65rem;
    place-items: center;
    border: 1px solid color-mix(in srgb, var(--primary) 28%, var(--border));
    border-radius: 0.7rem;
    background: color-mix(in srgb, var(--primary) 10%, var(--card));
    color: var(--primary);
    font-size: 1.05rem;
    font-weight: 750;
}
.user-access-name {
    min-width: 0;
}
.user-access-name h3,
.role-register-title h3 {
    overflow-wrap: anywhere;
    margin: 0;
    color: var(--foreground);
    font-size: 0.92rem;
    font-weight: 700;
    letter-spacing: -0.02em;
}
.user-access-name > span {
    display: block;
    overflow-wrap: anywhere;
    margin-top: 0.2rem;
    color: var(--muted-foreground);
    font-size: 0.78rem;
}
.user-access-contact,
.user-access-assignment {
    min-width: 0;
}
.user-access-contact strong,
.user-access-assignment strong {
    display: block;
    overflow-wrap: anywhere;
    margin-top: 0.32rem;
    color: var(--foreground);
    font-size: 0.82rem;
    font-weight: 600;
}
.user-access-assignment small {
    display: block;
    margin-top: 0.2rem;
    color: var(--muted-foreground);
    font-size: 0.74rem;
    line-height: 1.4;
}
.role-register-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 0.35rem;
}
.role-register-actions :deep(.sip-tuntas-button) {
    min-height: 2.65rem;
    padding: 0.4rem 0.62rem;
    font-size: 0.78rem;
    white-space: nowrap;
}

.role-register-entry {
    display: grid;
    grid-template-columns: 3.1rem minmax(14rem, 1fr) auto;
    align-items: center;
    gap: 1.1rem;
    padding: 1.2rem 1.15rem;
    border-bottom: 1px solid var(--border);
    transition: background-color 150ms ease;
}
.role-register-code {
    display: grid;
    width: 3rem;
    height: 3rem;
    place-items: center;
    border: 1px solid var(--border);
    border-radius: 0.8rem;
    background: var(--muted);
    color: var(--primary);
    font-size: 0.8rem;
    font-weight: 750;
    letter-spacing: 0.04em;
}
.role-register-main {
    min-width: 0;
}
.role-register-title {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.8rem;
}
.role-register-title code {
    display: block;
    margin-top: 0.2rem;
    color: var(--muted-foreground);
    font-family: inherit;
    font-size: 0.72rem;
}
.role-register-main > p {
    max-width: 65ch;
    margin: 0.5rem 0 0;
    color: var(--muted-foreground);
    font-size: 0.82rem;
    line-height: 1.5;
}
.role-register-permissions {
    display: flex;
    align-items: baseline;
    gap: 0.35rem;
    margin-top: 0.7rem;
    color: var(--muted-foreground);
    font-size: 0.74rem;
}
.role-register-permissions strong {
    color: var(--foreground);
    font-size: 0.95rem;
    font-variant-numeric: tabular-nums;
}
.access-empty {
    margin: 0;
    padding: 3rem 1.25rem;
    color: var(--muted-foreground);
    line-height: 1.6;
    text-align: center;
}
.permission-editor {
    max-height: min(65vh, 38rem);
    overflow-y: auto;
    padding: 0.8rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: 0.75rem;
    scrollbar-color: var(--input) transparent;
    scrollbar-width: thin;
}
.permission-module + .permission-module {
    margin-top: 1rem;
    padding-top: 0.9rem;
    border-top: 1px solid var(--border);
}
.permission-module h3 {
    margin: 0 0 0.5rem;
    color: var(--foreground);
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: capitalize;
}
.permission-module .sip-tuntas-check {
    min-height: 2.75rem;
    padding-block: 0.45rem;
}
.permission-module .sip-tuntas-check small {
    margin-top: 0.15rem;
    line-height: 1.35;
}

@media (min-width: 48rem) and (max-width: 72rem) {
    .access-directory-toolbar {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .access-directory-toolbar > .min-w-0 { grid-column: 1 / -1; }
    .access-toolbar-actions { grid-column: 2; justify-self: end; }
    .user-access-list.is-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 47.999rem) {
    :global(.access-user-page .sip-tuntas-heading) {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
        padding: 1.05rem;
    }
    :global(.access-user-page .sip-tuntas-heading > div:first-child) { width: 100%; }
    :global(.access-user-page .sip-tuntas-heading > .sip-tuntas-actions),
    :global(.access-user-page .sip-tuntas-heading > .sip-tuntas-actions .sip-tuntas-button) {
        width: 100%;
    }
    .access-user-page :deep(.sip-tuntas-dialog.access-user-dialog) {
        width: calc(100vw - 1rem);
        max-height: calc(100dvh - 1rem);
        padding: 1.1rem;
        border-radius: 0.85rem;
    }
    .access-user-page :deep(.access-user-detail-grid) {
        grid-template-columns: minmax(0, 1fr);
    }
    .access-user-page :deep(.access-user-dialog-profile),
    .access-user-page :deep(.access-user-detail-profile) {
        align-items: flex-start;
        flex-wrap: wrap;
        padding: 0.8rem;
    }
    .access-user-page :deep(.access-user-dialog-profile .admin-record-status),
    .access-user-page :deep(.access-user-detail-profile .admin-record-status) {
        margin-left: auto;
    }
    .access-user-page :deep(.access-user-dialog-form .sip-tuntas-actions) {
        flex-direction: column-reverse;
        align-items: stretch;
    }
    .access-user-page :deep(.access-user-dialog-form .sip-tuntas-actions .sip-tuntas-button) {
        width: 100%;
    }
    .organization-directory-heading {
        align-items: flex-start;
        padding: 1.1rem 1.1rem 1rem;
    }

    .organization-count {
        min-width: 4.5rem;
    }

    .organization-count strong {
        font-size: 1.25rem;
    }

    .organization-search {
        align-items: stretch;
        padding: 1rem 1.1rem 0.75rem;
    }

    .organization-search-submit {
        width: 100%;
        margin-top: 0 !important;
    }

    .organization-result-range {
        padding-inline: 1.1rem;
    }

    .organization-scroll-hint {
        display: block;
    }

    .organization-directory :deep(.sip-tuntas-table) {
        min-width: 66rem;
    }

    .organization-directory :deep(.sip-tuntas-pagination) {
        padding-inline: 1.1rem;
    }

    .admin-custom-heading {
        align-items: flex-start;
        padding: 1.1rem 1.1rem 1rem;
    }

    .admin-custom-count {
        min-width: 5.25rem;
    }

    .admin-custom-count strong {
        font-size: 1.25rem;
    }

    .admin-custom-search {
        align-items: stretch;
        flex-direction: column;
        padding: 1rem 1.1rem 0.75rem;
    }

    .admin-custom-search-submit {
        width: 100%;
    }

    .access-directory-toolbar {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        align-items: stretch;
        padding: 0.9rem 1rem;
    }
    .access-directory-toolbar > .min-w-0,
    .access-directory-toolbar .access-filter-select { width: 100%; min-width: 0; }
    .access-directory-toolbar .admin-custom-search-submit { width: 100%; }
    .access-toolbar-actions { flex-direction: column; align-items: stretch; }
    .access-view-switch { align-self: flex-end; }
    .access-directory-roles :deep(.sip-tuntas-table-wrap) { margin-inline: 0.75rem; }
    .access-directory-roles .admin-custom-result-range { padding-inline: 1.65rem; }
    .access-directory :deep(.sip-tuntas-pagination) { padding-inline: 0.75rem; }
    .user-access-list,
    .role-register {
        margin-inline: 1rem;
    }
    .user-access-list.is-grid,
    .role-register.is-grid { grid-template-columns: minmax(0, 1fr); }
    .user-access-card-details { grid-template-columns: minmax(0, 1fr); gap: 0.85rem; }
    .role-register-entry {
        grid-template-columns: 2.5rem minmax(0, 1fr);
        gap: 0.8rem;
        padding: 1rem 0.85rem;
    }
    .role-register-code {
        width: 2.45rem;
        height: 2.45rem;
        font-size: 0.72rem;
    }
    .role-register-main {
        grid-column: 2;
    }
    .role-register-actions {
        grid-column: 2;
        justify-content: flex-start;
    }
    .role-register-title {
        align-items: flex-start;
    }
    .role-register-title .admin-record-status {
        flex: 0 0 auto;
    }

    .admin-custom-result-range {
        padding-inline: 1.1rem;
    }

    .employee-roster {
        margin-inline: 1.1rem;
    }
    .employee-roster-row {
        grid-template-columns: 1.75rem minmax(0, 1fr) auto;
        gap: 0.7rem;
        padding: 1rem 0.8rem;
    }
    .employee-roster-index {
        grid-row: span 3;
    }
    .employee-roster-identity {
        grid-column: 2 / 4;
    }
    .employee-roster-detail {
        grid-column: 2;
    }
    .employee-roster-detail:nth-of-type(4) {
        grid-column: 3;
    }
    .employee-roster-row > .admin-record-status {
        grid-column: 2;
        justify-self: start;
    }
    .employee-roster-actions {
        grid-column: 2 / 4;
        justify-content: flex-start;
        flex-wrap: wrap;
    }
    .training-timeline {
        margin-inline: 1rem;
        padding-left: 0.55rem;
    }
    .training-timeline::before {
        left: 3.75rem;
    }
    .training-entry {
        grid-template-columns: 2.25rem minmax(0, 1fr);
        gap: 0.9rem;
        padding: 1rem 0.3rem 1rem 0;
    }
    .training-entry::before {
        left: 3.4rem;
    }
    .training-entry-date {
        grid-column: 1;
    }
    .training-entry-date strong {
        font-size: 1rem;
    }
    .training-entry-date span {
        white-space: normal;
    }
    .training-entry-main {
        grid-column: 2;
        padding-left: 1rem;
    }
    .training-entry-actions {
        grid-column: 2;
        justify-content: flex-start;
        flex-wrap: wrap;
        padding-left: 1rem;
    }

    .employee-directory :deep(.sip-tuntas-pagination),
    .training-register :deep(.sip-tuntas-pagination) {
        padding-inline: 1.1rem;
    }
}

@media (prefers-reduced-motion: reduce) {
    .user-access-card { transition: none; }
    .user-access-card:hover { transform: none; }
    .organization-directory :deep(.sip-tuntas-table tbody tr),
    .employee-directory :deep(.sip-tuntas-table tbody tr),
    .training-register :deep(.sip-tuntas-table tbody tr) {
        transition: none;
    }
}
</style>
