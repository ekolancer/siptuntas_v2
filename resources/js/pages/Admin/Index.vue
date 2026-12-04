<script setup lang="ts">
import { formatCalendarDate, formatInstantPart } from '@/lib/dateTime';
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
import FileUpload from '@/components/shared/FileUpload.vue';
import FormInput from '@/components/shared/WorkspaceInput.vue';
import FormSelect from '@/components/shared/WorkspaceSelect.vue';
import FormTextarea from '@/components/shared/FormTextarea.vue';
import { computed, nextTick, ref, watch, watchPostEffect } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Page from '@/components/shared/Page.vue';
import FormField from '@/components/shared/FormField.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import ModalDialog from '@/components/shared/WorkspaceDialog.vue';
import { auditModules } from '@/lib/auditPresentation';
import AuditTrailTable from '@/components/administration/AuditTrailTable.vue';
import DataTable from '@/components/shared/DataTable.vue';
import ActionButton from '@/components/shared/ActionButton.vue';
import AdminRowActions from '@/components/administration/AdminRowActions.vue';
import Pagination from '@/components/shared/Pagination.vue';
import WorkspaceValue from '@/components/shared/WorkspaceValue.vue';
import { dateTime } from '@/composables/useAccess';
import {
    Info,
    Plus,
    Download,
    ShieldCheck,
    KeyRound,
    LockKeyhole,
    ShieldOff,
    Archive,
    ChevronDown,
    Search,
    UserRound,
    Mail,
    Building2,
    CalendarDays,
    SquarePen,
    FileText,
    RotateCcw,
} from '@lucide/vue';
import { Check, CircleX } from '@lucide/vue';
type Option = {
    value: string | number;
    label: string;
    tree_depth?: number | null;
};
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
        roles?: { id: number; code: string; name: string }[];
        permissions?: {
            id: number;
            code: string;
            module?: string;
            description?: string;
        }[];
        units?: { id: number; name: string; organization_level: string }[];
        organizationParents?: { id: number; name: string }[];
    };
    permissions: {
        create?: boolean;
        update?: boolean;
        archive?: boolean;
        delete?: boolean;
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
const resourceNames: Record<string, string> = {
    organizations: 'unit organisasi',
    users: 'akun pengguna',
    roles: 'role',
};
const resourceName = computed(() => resourceNames[props.resource] ?? 'data');
const search = ref(props.filters?.search ?? '');
const isOrganizationDirectory = computed(
    () => props.resource === 'organizations',
);
const isUserDirectory = computed(() => props.resource === 'users');
const isRoleDirectory = computed(() => props.resource === 'roles');
const isAuditActivityDirectory = computed(
    () => props.resource === 'audit_logs',
);
const accountRoleFilter = ref(props.filters?.role_id ?? '');
const accountScopeFilter = ref(props.filters?.scope_unit_id ?? '');
const statusFilter = ref(props.filters?.status ?? '');
const organizationParentFilter = ref(props.filters?.parent_id ?? '');
const organizationLevelFilter = ref(props.filters?.organization_level ?? '');
const permissionModuleFilter = ref(props.filters?.permission_module ?? '');
let filterTimer: ReturnType<typeof setTimeout> | undefined;
const isApplyingFilters = ref(false);
let lastAppliedFilters = '';
function applyFilters() {
    if (filterTimer) clearTimeout(filterTimer);
    const debounceTextInput =
        search.value.trim() !== (props.filters?.search ?? '') ||
        Object.entries(auditFilters.value).some(
            ([key, value]) =>
                !['from', 'to', 'result', 'module'].includes(key) &&
                value !== (props.filters?.[key] ?? ''),
        );
    const values = {
        search: search.value.trim(),
        ...directoryFilters.value,
        ...(['audit_logs', 'system_logs'].includes(props.resource)
            ? auditFilters.value
            : {}),
    };
    filterTimer = setTimeout(
        () => {
            const current: Record<string, string> = {
                search: props.filters?.search ?? '',
                role_id: props.filters?.role_id ?? '',
                scope_unit_id: props.filters?.scope_unit_id ?? '',
                status: props.filters?.status ?? '',
                permission_module: props.filters?.permission_module ?? '',
                ...props.filters,
            };
            const serializedValues = JSON.stringify(values);
            if (
                isApplyingFilters.value &&
                serializedValues === lastAppliedFilters
            )
                return;
            if (
                Object.entries(values).every(
                    ([key, value]) => (value ?? '') === (current[key] ?? ''),
                )
            )
                return;
            isApplyingFilters.value = true;
            lastAppliedFilters = serializedValues;
            router.get(props.baseUrl, values, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => {
                    isApplyingFilters.value = false;
                },
            });
        },
        debounceTextInput ? 350 : 0,
    );
}
function resetDirectoryFilters() {
    search.value = '';
    accountRoleFilter.value = '';
    accountScopeFilter.value = '';
    organizationParentFilter.value = '';
    organizationLevelFilter.value = '';
    statusFilter.value = '';
    permissionModuleFilter.value = '';
}
function resetAuditFilters() {
    search.value = '';
    auditFilters.value = Object.fromEntries(
        Object.keys(auditFilters.value).map((key) => [key, '']),
    );
}
watch(
    () => [props.resource, props.filters] as const,
    ([, filters]) => {
        if (filterTimer) clearTimeout(filterTimer);
        search.value = filters?.search ?? '';
        accountRoleFilter.value = filters?.role_id ?? '';
        accountScopeFilter.value = filters?.scope_unit_id ?? '';
        statusFilter.value = filters?.status ?? '';
        organizationParentFilter.value = filters?.parent_id ?? '';
        organizationLevelFilter.value = filters?.organization_level ?? '';
        permissionModuleFilter.value = filters?.permission_module ?? '';
    },
);
watchPostEffect(() => {
    if (!isApplyingFilters.value) applyFilters();
});
const directoryLabels: Record<string, string> = {
    organizations: 'unit',
    roles: 'role',
    audit_logs: 'aktivitas',
    system_logs: 'entri log',
};
const usesDirectoryTable = computed(() =>
    Boolean(directoryLabels[props.resource]),
);
const permissionCategories: Record<string, string> = {
    reports: 'Laporan audit',
    findings: 'Temuan dan tindak lanjut',
    evidence: 'Bukti dan pemeriksaan',
    reviews: 'Bukti dan pemeriksaan',
    finalizations: 'Bukti dan pemeriksaan',
    organizational_units: 'Organisasi',
    users: 'Akun dan kewenangan',
    roles: 'Akun dan kewenangan',
    access_assignments: 'Akun dan kewenangan',
    impersonation: 'Akun dan kewenangan',
    dashboards: 'Ringkasan dan pengawasan',
    audit_logs: 'Ringkasan dan pengawasan',
    system_logs: 'Ringkasan dan pengawasan',
    monitoring: 'Ringkasan dan pengawasan',
    settings: 'Pengaturan aplikasi',
    security_policy: 'Pengaturan aplikasi',
    log_retention: 'Pengaturan aplikasi',
};
function permissionCategory(permission: Permission) {
    return (
        permissionCategories[permission.code.split('.')[0]] ??
        'Kewenangan lainnya'
    );
}
function togglePermissionGroup(permissions: Permission[]) {
    const ids = permissions.map((permission) => permission.id);
    const allSelected = ids.every((id) => action.permissions.includes(id));
    action.permissions = allSelected
        ? action.permissions.filter((id) => !ids.includes(id))
        : [...new Set([...action.permissions, ...ids])];
}
const permissionGroups = computed(() => {
    const groups = new Map<string, Permission[]>();
    for (const permission of props.options?.permissions ?? []) {
        const moduleName = permissionCategory(permission);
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
    access_assignments: 'Penugasan akses',
    audit_logs: 'Audit aktivitas',
    dashboards: 'Dashboard',
    evidence: 'Bukti tindak lanjut',
    finalizations: 'Finalisasi',
    findings: 'Temuan',
    log_retention: 'Retensi log',
    monitoring: 'Monitoring',
    organizational_units: 'Organisasi',
    reports: 'Laporan',
    reviews: 'Penilaian',
    roles: 'Role',
    security_policy: 'Kebijakan keamanan',
    settings: 'Pengaturan',
    system_logs: 'Log operasional',
    users: 'Akun pengguna',
};
function permissionLabel(permission: Permission) {
    const parts = permission.code.split('.');
    const verb = parts.pop() ?? '';
    const subject = parts.join('.');
    const verbs: Record<string, string> = {
        start: 'Lihat aplikasi sebagai pengguna lain',
        historical_import: 'Impor laporan audit terdahulu',
        delete: 'Hapus permanen',
        manage: 'Kelola',
        view: 'Lihat',
        export: 'Ekspor',
        import: 'Impor',
        create: 'Tambah',
        update: 'Ubah',
        archive: 'Arsipkan',
        download: 'Unduh',
        submit: 'Ajukan',
        review: 'Nilai',
        correct: 'Koreksi',
        finalize: 'Finalisasi',
        reassign: 'Alihkan penanggung jawab',
        close: 'Tutup',
        reopen: 'Buka kembali',
        publish: 'Terbitkan',
        reset_password: 'Atur ulang password',
        reset_totp: 'Atur ulang verifikasi dua langkah',
        statement_upload: 'Unggah surat pernyataan',
        statement_view: 'Lihat surat pernyataan',
        test: 'Uji koneksi',
    };
    if (verb === 'start' || verb === 'historical_import') return verbs[verb];
    const subjects: Record<string, string> = {
        'settings.site': 'identitas situs',
        'settings.smtp': 'pengiriman email',
        'settings.theme': 'tema aplikasi',
    };
    return `${verbs[verb] ?? verb.replaceAll('_', ' ')} ${subjects[subject] ?? (permissionModuleLabels[subject] ?? subject.replaceAll('_', ' ')).toLocaleLowerCase('id-ID')}`;
}
const permissionSearch = ref('');
const filteredPermissionGroups = computed(() => {
    const query = permissionSearch.value.trim().toLocaleLowerCase('id-ID');
    return permissionGroups.value
        .map((group) => ({
            ...group,
            permissions: group.permissions.filter(
                (permission) =>
                    !query ||
                    `${group.name} ${permissionLabel(permission)} ${permission.code} ${permission.description ?? ''}`
                        .toLocaleLowerCase('id-ID')
                        .includes(query),
            ),
        }))
        .filter((group) => group.permissions.length);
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
          : isOrganizationDirectory.value
            ? {
                  status: statusFilter.value,
                  parent_id: organizationParentFilter.value,
                  organization_level: organizationLevelFilter.value,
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
    if (
        search.value.trim() ||
        organizationParentFilter.value ||
        organizationLevelFilter.value ||
        statusFilter.value
    ) {
        return 'Tidak ada unit yang cocok. Coba kata kunci lain atau kosongkan pencarian.';
    }
    return 'Belum ada unit organisasi yang tercatat.';
});
const exportUrl = computed(() => {
    const query = new URLSearchParams(
        Object.fromEntries(
            Object.entries(props.filters ?? {}).filter(
                ([, value]) => value !== '',
            ),
        ),
    ).toString();
    const base = props.downloadCSV ?? props.baseUrl + '/ekspor';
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
const form = useForm<Record<string, Value>>({});
function fieldOptions(field: Field): Option[] {
    if (!isOrganizationDirectory.value || field.name !== 'parent_id')
        return field.options ?? [];
    const depth =
        form.organization_level === 'eselon1'
            ? 0
            : form.organization_level === 'eselon2'
              ? 1
              : -1;
    return (field.options ?? []).filter(
        (option) =>
            option.tree_depth === depth &&
            Number(option.value) !== editing.value,
    );
}
watch(
    () => form.organization_level,
    () => {
        if (!isOrganizationDirectory.value || !form.parent_id) return;
        const parentField = props.fields.find(
            (field) => field.name === 'parent_id',
        );
        if (
            parentField &&
            !fieldOptions(parentField).some(
                (option) => String(option.value) === String(form.parent_id),
            )
        ) {
            form.parent_id = '';
            form.clearErrors('parent_id');
        }
    },
);

const confirmation = useForm({ password: '' });
const confirmationError = ref('');
const action = useForm({
    reason: '',
    current_password: '',
    confirmation: '',
    permissions: [] as number[],
    role_id: '',
    scope_type: 'global',
    scope_unit_id: '',
    password: '',
    password_confirmation: '',
});
const assignmentUnits = computed(() =>
    (props.options?.units ?? []).filter((unit) => {
        if (action.scope_type === 'audited_eselon1')
            return unit.organization_level === 'eselon1';
        if (action.scope_type === 'audited_eselon2')
            return unit.organization_level === 'eselon2';
        return false;
    }),
);
const selectedAccessRole = computed(() =>
    (props.options?.roles ?? []).find(
        (role) => String(role.id) === String(action.role_id),
    ),
);
const isVerifierAccess = computed(
    () =>
        selectedAccessRole.value?.code === 'auditor' ||
        selectedAccessRole.value?.name?.toLowerCase() === 'verifikator',
);
watch(isVerifierAccess, (isVerifier) => {
    if (activeAction.value !== 'access') return;
    action.scope_type = isVerifier
        ? 'verifier_team'
        : action.scope_type === 'verifier_team'
          ? 'global'
          : action.scope_type;
    action.scope_unit_id = '';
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
    organizational_unit_id: 'Unit kerja',
    organizational_unit_name: 'Unit kerja',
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
const logColumns = [
    { name: 'id', label: 'ID' },
    { name: 'time', label: 'Waktu' },
    { name: 'level', label: 'Level' },
    { name: 'message', label: 'Pesan' },
    { name: 'request_id', label: 'ID permintaan' },
];
const displayColumns = computed(() => {
    if (props.resource === 'system_logs') return logColumns;
    return columns.value.length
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
              }));
});
function display(row: Row, key: string) {
    const value = row[key];
    if (value === null || value === undefined || value === '')
        return 'Belum diisi';
    if (typeof value === 'boolean') return value ? 'Ya' : 'Tidak';
    if (key.endsWith('_at')) return dateTime(value);
    if (key.endsWith('_date')) return formatCalendarDate(value);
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
const collapsedOrganizationIds = ref<number[]>([]);
watch(
    () => props.filters,
    () => {
        collapsedOrganizationIds.value = [];
    },
    { deep: true },
);
const organizationRows = computed(() => {
    if (!isOrganizationDirectory.value) return props.records.data;
    const byId = new Map(props.records.data.map((row) => [row.id, row]));
    return props.records.data.filter((row) => {
        const visited = new Set<number>();
        let parentId = Number(row.parent_id);
        while (parentId && !visited.has(parentId)) {
            if (collapsedOrganizationIds.value.includes(parentId)) return false;
            visited.add(parentId);
            parentId = Number(byId.get(parentId)?.parent_id);
        }
        return true;
    });
});
function toggleOrganization(id: number) {
    collapsedOrganizationIds.value = collapsedOrganizationIds.value.includes(id)
        ? collapsedOrganizationIds.value.filter((value) => value !== id)
        : [...collapsedOrganizationIds.value, id];
}
function isPrimaryUnit(row: Row) {
    return (
        row.parent_id === null ||
        row.parent_id === undefined ||
        row.parent_id === ''
    );
}
function systemLogLevelClass(row: Row) {
    const level = String(row.level ?? '').toUpperCase();
    if (['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'].includes(level))
        return 'is-critical';
    if (level === 'WARNING') return 'is-warning';
    if (level === 'DEBUG') return 'is-debug';
    return 'is-informational';
}
function formatSystemLogTime(value: unknown) {
    if (!value) return 'Belum tersedia';
    return `${formatInstantPart(value, { day: '2-digit', month: 'short', year: 'numeric' })}|${formatInstantPart(value, { hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' })} WIB`;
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
        const rank = (key: string) =>
            priority.includes(key) ? priority.indexOf(key) : priority.length;
        return rank(left) - rank(right);
    });
});
const roleDetailGroups = computed(() => {
    const ids = Array.isArray(details.value?.permission_ids)
        ? details.value.permission_ids
        : [];
    return permissionGroups.value
        .map((group) => ({
            ...group,
            permissions: group.permissions.filter((permission) =>
                ids.includes(permission.id),
            ),
        }))
        .filter((group) => group.permissions.length);
});
function openDetails(row: Row) {
    const detail = { ...row };
    if (isOrganizationDirectory.value) {
        detail.parent_id = organizationParent(row);
        delete detail.parent_name;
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
function openEditor(row?: Row) {
    editing.value = row?.id ?? null;
    form.defaults(
        Object.fromEntries(
            props.fields.map((f) => [
                f.name,
                ['password', 'file'].includes(f.type)
                    ? ''
                    : (row?.[f.name] ?? (f.type === 'checkbox' ? true : '')),
            ]),
        ) as Record<string, Value>,
    );
    form.reset();
    form.clearErrors();
    editor.value?.showModal();
}
function selectedFiles(value: Value): File[] {
    return value instanceof File ? [value] : [];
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
function submitAction() {
    if (!target.value || action.processing) return;
    confirmationError.value = '';
    if (action.scope_type === 'global') action.scope_unit_id = '';
    action.transform((data) => ({
        ...data,
        current_password: confirmation.password,
    }));
    const id = target.value.id;
    const opts = {
        preserveScroll: true,
        onSuccess: () => actionDialog.value?.close(),
        onError: () => {
            confirmationError.value = action.errors.current_password ?? '';
        },
        onFinish: () => {
            confirmation.password = '';
        },
    };
    if (activeAction.value === 'delete')
        action.delete(`${props.baseUrl}/${id}`, opts);
    else if (activeAction.value === 'archive')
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
    delete: 'Hapus permanen',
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
    delete: 'Hapus akun permanen',
    archive: 'Arsipkan akun',
};
const accountActionDescriptions: Record<string, string> = {
    access: 'Tentukan role dan cakupan unit yang berlaku untuk akun ini.',
    password: 'Masukkan password baru dan konfirmasi sebelum menyimpannya.',
    totp: 'Reset faktor autentikasi agar pengguna dapat menyiapkannya kembali.',
    archive: 'Akun akan dinonaktifkan. Riwayat audit tetap tersimpan.',
};
const actionIcon = computed(
    () =>
        ({
            permissions: ShieldCheck,
            access: KeyRound,
            password: LockKeyhole,
            totp: ShieldOff,
            archive: Archive,
        })[activeAction.value] ?? ShieldCheck,
);
const actionDescription = computed(() =>
    activeAction.value === 'permissions'
        ? 'Pilih kewenangan yang sesuai dengan tanggung jawab role ini.'
        : isUserDirectory.value
          ? (accountActionDescriptions[activeAction.value] ?? '')
          : `Tinjau tindakan untuk ${resourceName.value} ini.`,
);
const actionImpact = computed(
    () =>
        ({
            delete: 'Data ini akan dihapus permanen dan tidak dapat dipulihkan melalui aplikasi. Jika data masih digunakan oleh relasi atau riwayat transaksi, penghapusan ditolak. Audit aktivitas tetap disimpan.',
            permissions:
                'Perubahan permission berlaku bagi akun yang menggunakan role ini. Periksa kembali kewenangan sebelum menyimpan.',
            access: 'Penugasan baru menggantikan satu penugasan aktif sebelumnya. Role menentukan tindakan; cakupan menentukan data yang dapat diakses.',
            password:
                'Password masuk pengguna akan diganti dengan password baru yang Anda tentukan.',
            totp: 'Faktor autentikasi aktif akan direset. Verifikasi identitas pengguna terlebih dahulu; pendaftaran ulang diperlukan jika TOTP diwajibkan.',
            archive:
                'Data akan diarsipkan sesuai aturan riwayat. Catatan audit tetap tersimpan.',
        })[activeAction.value] ?? 'Perubahan dicatat dalam jejak audit.',
);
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
        verifier_team: 'Tim Verifikator',
    };
    if (scope === 'global') return labels.global;
    if (scope === 'verifier_team')
        return assignment.has_active_scope ? 'Sesuai Tim' : 'Belum ada Tim';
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
function assignmentScopeHint(row: Row) {
    const assignment = row.assignment as Record<string, unknown> | null;
    if (!assignment)
        return 'Tetapkan role dan cakupan agar akun memperoleh akses sesuai kewenangannya.';
    if (
        assignment.scope_type === 'verifier_team' &&
        !assignment.has_active_scope
    ) {
        return 'Role sudah ditetapkan, tetapi akun belum menjadi anggota tim aktif dengan unit penugasan aktif.';
    }
    return 'Batas data yang dapat diakses berdasarkan penugasan akun.';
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
const impersonationDialog = ref<InstanceType<typeof ModalDialog>>();
const impersonationTarget = ref<Row | null>(null);
const impersonationPassword = ref<InstanceType<typeof PasswordInput> | null>(
    null,
);
const impersonationForm = useForm({ target_id: 0, password: '' });

async function openImpersonation(row: Row) {
    impersonationTarget.value = row;
    impersonationForm.resetAndClearErrors();
    impersonationForm.target_id = row.id;
    await nextTick();
    requestAnimationFrame(() => {
        impersonationDialog.value?.showModal();
        impersonationPassword.value?.focus();
    });
}

function startImpersonation() {
    impersonationForm.post('/impersonasi', {
        preserveScroll: true,
        onSuccess: () => impersonationDialog.value?.close(),
        onFinish: () => impersonationForm.reset('password'),
    });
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
    if (props.resource === 'users' && row.can_impersonate)
        entries.push({ key: 'impersonate', label: 'Impersonate' });
    if (props.permissions.delete)
        entries.push({
            key: 'delete',
            label: 'Hapus permanen',
            destructive: true,
        });
    if (props.permissions.archive)
        entries.push({ key: 'archive', label: 'Arsipkan', destructive: true });
    return entries;
}
function recordLinks(row: Row) {
    const links: { label: string; href: string }[] = [];
    if (row.download_url)
        links.push({ label: 'Unduh berkas', href: String(row.download_url) });
    return links;
}
function handleRecordAction(key: string, row: Row) {
    if (key === 'detail') {
        openDetails(row);
    } else if (key === 'impersonate') openImpersonation(row);
    else if (key === 'edit') openEditor(row);
    else openAction(key, row);
}
</script>
<template>
    <Page
        class="admin-compact"
        :class="{ 'access-user-page': isUserDirectory }"
        :title="title"
        :description="
            isOrganizationDirectory
                ? 'Telusuri susunan unit, tingkat organisasi, dan klasifikasi yang tercatat.'
                : isUserDirectory
                  ? 'Kelola identitas masuk, status akun, dan cakupan akses pengguna.'
                  : isRoleDirectory
                    ? 'Atur role dan permission yang menentukan tindakan di dalam aplikasi.'
                    : resource === 'audit_logs'
                      ? 'Telusuri aktivitas, alasan tindakan, dan perubahan data yang tercatat.'
                      : 'Kelola data sesuai permission dan cakupan penugasan Anda.'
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
                ><a :href="exportUrl"
                    ><Download :size="16" aria-hidden="true" />Ekspor CSV</a
                ></ActionButton
            ></template
        >
        <section
            class="sip-tuntas-section"
            :class="{
                'organization-directory': isOrganizationDirectory,
                'system-log-directory': resource === 'system_logs',
                'standard-directory': usesDirectoryTable,
                'access-directory': isUserDirectory || usesDirectoryTable,
                'access-directory-users': isUserDirectory,
                'access-directory-roles': isRoleDirectory,
            }"
        >
            <form
                class="sip-tuntas-actions mb-5"
                :class="{
                    'standard-directory-toolbar': usesDirectoryTable,
                    'admin-custom-search': isUserDirectory,
                    'access-directory-toolbar':
                        isUserDirectory || usesDirectoryTable,
                }"
                @submit.prevent="applyFilters"
            >
                <FormField
                    id="admin-search"
                    :label="
                        isOrganizationDirectory
                            ? 'Cari unit organisasi'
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
                <FormField
                    v-if="isOrganizationDirectory"
                    id="organization-parent-filter"
                    label="Unit induk"
                    class="access-filter-select"
                    v-slot="{ controlAttrs }"
                >
                    <FormSelect
                        v-bind="controlAttrs"
                        v-model="organizationParentFilter"
                    >
                        <option value="">Semua unit induk</option>
                        <option
                            v-for="unit in options?.organizationParents ?? []"
                            :key="unit.id"
                            :value="unit.id"
                        >
                            {{ unit.name }}
                        </option>
                    </FormSelect>
                </FormField>
                <FormField
                    v-if="isOrganizationDirectory"
                    id="organization-level-filter"
                    label="Tingkat"
                    class="access-filter-select"
                    v-slot="{ controlAttrs }"
                >
                    <FormSelect
                        v-bind="controlAttrs"
                        v-model="organizationLevelFilter"
                    >
                        <option value="">Semua tingkat</option>
                        <option value="eselon1">Eselon I</option>
                        <option value="eselon2">Eselon II</option>
                    </FormSelect>
                </FormField>
                <FormField
                    v-if="isOrganizationDirectory"
                    id="directory-status-filter"
                    label="Status"
                    class="access-filter-select"
                    v-slot="{ controlAttrs }"
                >
                    <FormSelect v-bind="controlAttrs" v-model="statusFilter">
                        <option value="">Semua status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Tidak aktif</option>
                    </FormSelect>
                </FormField>
                <template
                    v-if="['audit_logs', 'system_logs'].includes(resource)"
                    ><FormField
                        v-for="key in resource === 'audit_logs'
                            ? ['from', 'to', 'result']
                            : Object.keys(auditFilters)"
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
                            " /></FormField
                ></template>
                <details
                    v-if="resource === 'audit_logs'"
                    class="audit-advanced-filters"
                    :open="
                        ['action', 'module', 'actor', 'request_id'].some(
                            (key) => Boolean(auditFilters[key]),
                        )
                    "
                >
                    <summary>
                        Filter lanjutan · aktivitas, modul, pelaku, dan ID
                        permintaan
                    </summary>
                    <div>
                        <FormField
                            v-for="key in [
                                'action',
                                'module',
                                'actor',
                                'request_id',
                            ]"
                            :key="key"
                            :id="'audit-filter-' + key"
                            :label="auditLabels[key] ?? key"
                            v-slot="{ controlAttrs }"
                        >
                            <FormSelect
                                v-if="key === 'module'"
                                v-bind="controlAttrs"
                                v-model="auditFilters[key]"
                                ><option value="">Semua modul</option>
                                <option
                                    v-for="key in [
                                        'users',
                                        'roles',
                                        'access_assignments',
                                        'organizations',
                                        'verifier_teams',
                                        'reports',
                                        'findings',
                                        'evidence',
                                        'audit_logs',
                                        'system_logs',
                                        'settings',
                                        'auth',
                                        'http',
                                        'smtp',
                                        'retention',
                                    ]"
                                    :key="key"
                                    :value="key"
                                >
                                    {{ auditModules[key] ?? key }}
                                </option></FormSelect
                            >
                            <FormInput
                                v-else
                                v-bind="controlAttrs"
                                v-model="auditFilters[key]"
                                :placeholder="
                                    key === 'action'
                                        ? 'Contoh: users.updated'
                                        : undefined
                                "
                            />
                        </FormField>
                    </div>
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
                            >
                                {{ role.name }}
                            </option></FormSelect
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
                            >
                                {{ unit.name }}
                            </option></FormSelect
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
                            >
                                {{ module.replaceAll('_', ' ') }}
                            </option></FormSelect
                        ></FormField
                    ></template
                ><ActionButton
                    v-if="
                        isOrganizationDirectory ||
                        isUserDirectory ||
                        isRoleDirectory ||
                        isAuditActivityDirectory ||
                        resource === 'system_logs'
                    "
                    variant="secondary"
                    type="button"
                    class="admin-filter-reset"
                    :aria-label="
                        isAuditActivityDirectory
                            ? 'Reset filter audit aktivitas'
                            : resource === 'system_logs'
                              ? 'Reset filter log operasional'
                              : isOrganizationDirectory
                                ? 'Reset filter unit kerja'
                                : isUserDirectory
                                  ? 'Reset filter akun pengguna'
                                  : 'Reset filter role'
                    "
                    title="Reset filter"
                    @click="
                        isAuditActivityDirectory || resource === 'system_logs'
                            ? resetAuditFilters()
                            : resetDirectoryFilters()
                    "
                    ><RotateCcw :size="17" aria-hidden="true" /></ActionButton
                ><ActionButton
                    v-else
                    variant="secondary"
                    type="submit"
                    class="mt-6"
                    :class="{
                        'admin-custom-search-submit': usesDirectoryTable,
                    }"
                    >Cari</ActionButton
                >
            </form>
            <p class="admin-custom-result-range" role="status">
                Menampilkan
                {{
                    (
                        records.from ?? (records.data.length ? 1 : 0)
                    ).toLocaleString('id-ID')
                }}–{{
                    (records.to ?? records.data.length).toLocaleString('id-ID')
                }}
                dari
                {{
                    (records.total ?? records.data.length).toLocaleString(
                        'id-ID',
                    )
                }}
                {{
                    directoryLabels[resource] ??
                    (isUserDirectory ? 'akun' : 'data')
                }}
            </p>
            <AuditTrailTable
                v-if="resource === 'audit_logs'"
                :records="records.data"
            />
            <DataTable
                v-if="resource !== 'audit_logs'"
                :caption="title"
                :column-count="
                    isOrganizationDirectory
                        ? 6
                        : isUserDirectory
                          ? 5
                          : isRoleDirectory
                            ? 5
                            : displayColumns.length + 1
                "
                :empty="records.data.length === 0"
                :empty-text="
                    isOrganizationDirectory
                        ? organizationEmptyText
                        : isUserDirectory
                          ? userEmptyText
                          : isRoleDirectory
                            ? roleEmptyText
                            : 'Belum ada data yang sesuai pencarian dan cakupan Anda.'
                "
                ><template #header>
                    <template v-if="isOrganizationDirectory">
                        <th scope="col">Nama unit</th>
                        <th scope="col">Unit induk</th>
                        <th scope="col">Tingkat</th>
                        <th scope="col">Klasifikasi</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </template>
                    <template v-else-if="isUserDirectory">
                        <th scope="col">Pengguna</th>
                        <th scope="col">Email</th>
                        <th scope="col">Role dan cakupan akses</th>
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
                <tr
                    v-for="row in organizationRows"
                    :key="row.id"
                    :class="{
                        'is-primary-unit':
                            isOrganizationDirectory && isPrimaryUnit(row),
                    }"
                >
                    <template v-if="isOrganizationDirectory">
                        <td>
                            <div
                                class="organization-unit-name"
                                :style="{
                                    paddingInlineStart: `${Number(row.tree_depth ?? 0) * 1.25}rem`,
                                }"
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
                                <button
                                    v-if="
                                        records.data.some(
                                            (unit) =>
                                                Number(unit.parent_id) ===
                                                row.id,
                                        )
                                    "
                                    type="button"
                                    class="organization-expand"
                                    :aria-expanded="
                                        !collapsedOrganizationIds.includes(
                                            row.id,
                                        )
                                    "
                                    :aria-label="`${collapsedOrganizationIds.includes(row.id) ? 'Buka' : 'Tutup'} cabang ${row.name}`"
                                    @click="toggleOrganization(row.id)"
                                >
                                    <ChevronDown
                                        :size="16"
                                        :style="{
                                            transform:
                                                collapsedOrganizationIds.includes(
                                                    row.id,
                                                )
                                                    ? 'rotate(-90deg)'
                                                    : undefined,
                                        }"
                                    />
                                </button>
                                <span
                                    >{{ display(row, 'name')
                                    }}<small
                                        v-if="row.is_context"
                                        class="block text-muted-foreground"
                                        >Unit induk · konteks hasil
                                        filter</small
                                    ></span
                                >
                            </div>
                        </td>
                        <td>{{ organizationParent(row) }}</td>
                        <td>{{ display(row, 'organization_level') }}</td>
                        <td>{{ display(row, 'classification') }}</td>
                        <td>
                            <span
                                class="directory-status-indicator"
                                :class="
                                    organizationIsActive(row)
                                        ? 'is-active'
                                        : 'is-inactive'
                                "
                                role="img"
                                :aria-label="
                                    organizationIsActive(row)
                                        ? 'Aktif'
                                        : 'Tidak aktif'
                                "
                                :title="
                                    organizationIsActive(row)
                                        ? 'Aktif'
                                        : 'Tidak aktif'
                                "
                            >
                                <span
                                    class="admin-record-status"
                                    :class="
                                        organizationIsActive(row)
                                            ? 'is-active'
                                            : 'is-inactive'
                                    "
                                    aria-hidden="true"
                                >
                                    <Check
                                        v-if="organizationIsActive(row)"
                                        :size="15"
                                        aria-hidden="true"
                                    />
                                    <CircleX
                                        v-else
                                        :size="15"
                                        aria-hidden="true"
                                    />
                                </span>
                            </span>
                        </td>
                    </template>
                    <template v-else-if="isUserDirectory">
                        <td>
                            <div class="access-table-person">
                                <span
                                    ><strong>{{ display(row, 'name') }}</strong
                                    ><small>{{
                                        row.username
                                            ? '@' + String(row.username)
                                            : 'Username belum diisi'
                                    }}</small></span
                                >
                            </div>
                        </td>
                        <td>{{ display(row, 'email') }}</td>
                        <td>
                            <div class="access-table-role">
                                <strong>{{ roleName(row) }}</strong>
                                <small>{{ scopeName(row) }}</small>
                            </div>
                        </td>
                        <td>
                            <span
                                class="directory-status-indicator"
                                :class="
                                    organizationIsActive(row)
                                        ? 'is-active'
                                        : 'is-inactive'
                                "
                                role="img"
                                :aria-label="
                                    organizationIsActive(row)
                                        ? 'Aktif'
                                        : 'Tidak aktif'
                                "
                                :title="
                                    organizationIsActive(row)
                                        ? 'Aktif'
                                        : 'Tidak aktif'
                                "
                            >
                                <span
                                    class="admin-record-status"
                                    :class="
                                        organizationIsActive(row)
                                            ? 'is-active'
                                            : 'is-inactive'
                                    "
                                    aria-hidden="true"
                                >
                                    <Check
                                        v-if="organizationIsActive(row)"
                                        :size="15"
                                        aria-hidden="true"
                                    />
                                    <CircleX
                                        v-else
                                        :size="15"
                                        aria-hidden="true"
                                    />
                                </span>
                            </span>
                        </td>
                    </template>
                    <template v-else-if="isRoleDirectory">
                        <td>
                            <div class="access-table-role">
                                <strong>{{ display(row, 'name') }}</strong>
                                <small>{{ display(row, 'code') }}</small>
                            </div>
                        </td>
                        <td>
                            {{ row.description || 'Deskripsi belum tersedia' }}
                        </td>
                        <td>
                            <span class="access-table-permission-count">{{
                                Array.isArray(row.permission_ids)
                                    ? row.permission_ids.length
                                    : 0
                            }}</span>
                            permission
                        </td>
                        <td>
                            <span
                                class="directory-status-indicator"
                                :class="
                                    organizationIsActive(row)
                                        ? 'is-active'
                                        : 'is-inactive'
                                "
                                role="img"
                                :aria-label="
                                    organizationIsActive(row)
                                        ? 'Aktif'
                                        : 'Tidak aktif'
                                "
                                :title="
                                    organizationIsActive(row)
                                        ? 'Aktif'
                                        : 'Tidak aktif'
                                "
                            >
                                <span
                                    class="admin-record-status"
                                    :class="
                                        organizationIsActive(row)
                                            ? 'is-active'
                                            : 'is-inactive'
                                    "
                                    aria-hidden="true"
                                >
                                    <Check
                                        v-if="organizationIsActive(row)"
                                        :size="15"
                                        aria-hidden="true"
                                    />
                                    <CircleX
                                        v-else
                                        :size="15"
                                        aria-hidden="true"
                                    />
                                </span>
                            </span>
                        </td>
                    </template>
                    <template v-else-if="resource === 'system_logs'">
                        <td>
                            <span class="system-log-id">{{
                                display(row, 'id')
                            }}</span>
                        </td>
                        <td>
                            <time
                                class="system-log-time"
                                :datetime="
                                    typeof row.time === 'string'
                                        ? row.time
                                        : undefined
                                "
                            >
                                <template
                                    v-for="(part, index) in formatSystemLogTime(
                                        row.time,
                                    ).split('|')"
                                    :key="index"
                                >
                                    <span>{{ part }}</span>
                                </template>
                            </time>
                        </td>
                        <td>
                            <span
                                class="system-log-level"
                                :class="systemLogLevelClass(row)"
                            >
                                <span aria-hidden="true"></span>
                                {{ display(row, 'level') }}
                            </span>
                        </td>
                        <td>
                            <span class="system-log-message">{{
                                display(row, 'message')
                            }}</span>
                        </td>
                        <td>
                            <span class="system-log-request-id">{{
                                display(row, 'request_id')
                            }}</span>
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
                            :actions="recordActions(row)"
                            :links="recordLinks(row)"
                            :compact="
                                isOrganizationDirectory ||
                                isUserDirectory ||
                                isRoleDirectory ||
                                resource === 'system_logs'
                            "
                            @select="handleRecordAction($event, row)"
                        />
                    </td>
                </tr>
            </DataTable>
            <Pagination :links="records.links" :compact="usesDirectoryTable" />
        </section>
        <ModalDialog
            ref="editor"
            :id-prefix="`admin-${resource}-editor`"
            class="admin-editor-dialog"
            show-close
            :title="
                isUserDirectory
                    ? editing
                        ? 'Ubah akun pengguna'
                        : 'Buat akun pengguna'
                    : `${editing ? 'Ubah' : 'Tambah'} ${resourceName}`
            "
            :description="
                isUserDirectory
                    ? 'Kelola identitas masuk dan status akun pengguna.'
                    : 'Lengkapi informasi berikut. Isian bertanda * wajib diisi.'
            "
        >
            <template #icon
                ><component
                    :is="isUserDirectory ? UserRound : SquarePen"
                    :size="22"
                    aria-hidden="true"
            /></template>
            <form class="admin-editor-form" @submit.prevent="save">
                <div class="admin-dialog-section-heading">
                    <h3>
                        {{
                            isUserDirectory
                                ? 'Identitas dan akun'
                                : 'Informasi ' + resourceName
                        }}
                    </h3>
                    <p>
                        {{
                            isUserDirectory
                                ? 'Kelola identitas masuk dan status akun secara mandiri.'
                                : 'Lengkapi data berikut sesuai informasi yang tercatat.'
                        }}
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
                            :disabled="
                                isOrganizationDirectory &&
                                field.name === 'parent_id' &&
                                !form.organization_level
                            "
                            v-model="form[field.name]"
                            :required="field.required"
                        >
                            <option value="">
                                Pilih {{ field.label.toLowerCase() }}
                            </option>
                            <option
                                v-for="option in fieldOptions(field)"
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
                        /><FileUpload
                            v-else-if="field.type === 'file'"
                            v-bind="controlAttrs"
                            accept=".png,.jpg,.jpeg"
                            :max-mi-b="5"
                            :files="selectedFiles(form[field.name])"
                            :busy="form.processing"
                            :progress="form.progress?.percentage"
                            @update:files="
                                form.clearErrors(field.name);
                                form[field.name] = $event[0] ?? null;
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
                </div>
                <ValidationSummary :errors="form.errors" />
                <div class="admin-dialog-footer">
                    <p>Perubahan dicatat dalam jejak audit.</p>
                    <div class="sip-tuntas-actions">
                        <ActionButton
                            variant="secondary"
                            type="button"
                            @click="editor?.close()"
                            >Batal</ActionButton
                        >
                        <ActionButton
                            variant="primary"
                            type="submit"
                            :disabled="form.processing"
                        >
                            {{
                                form.processing
                                    ? 'Menyimpan…'
                                    : isUserDirectory
                                      ? editing
                                          ? 'Simpan perubahan'
                                          : 'Buat akun'
                                      : 'Simpan'
                            }}</ActionButton
                        >
                    </div>
                </div>
            </form>
        </ModalDialog>
        <ModalDialog
            v-if="isUserDirectory"
            ref="impersonationDialog"
            title="Impersonate"
            compact
            @close="impersonationForm.resetAndClearErrors()"
        >
            <form
                class="admin-action-form"
                @submit.prevent="startImpersonation"
            >
                <p>
                    Anda akan melihat aplikasi sebagai
                    <strong>{{ impersonationTarget?.name }}</strong>
                    dalam mode baca saja selama maksimal 15 menit.
                </p>
                <FormField
                    id="impersonation-password"
                    label="Kata sandi akun Anda"
                    :error="impersonationForm.errors.password"
                    required
                    v-slot="{ controlAttrs }"
                >
                    <PasswordInput
                        ref="impersonationPassword"
                        v-bind="controlAttrs"
                        v-model="impersonationForm.password"
                        autocomplete="current-password"
                        required
                    />
                </FormField>
                <p
                    v-if="impersonationForm.errors.target_id"
                    role="alert"
                    class="text-sm text-destructive"
                >
                    {{ impersonationForm.errors.target_id }}
                </p>
                <div class="sip-tuntas-actions">
                    <ActionButton
                        type="button"
                        variant="secondary"
                        :disabled="impersonationForm.processing"
                        @click="impersonationDialog?.close()"
                    >
                        Batal
                    </ActionButton>
                    <ActionButton
                        type="submit"
                        :disabled="
                            impersonationForm.processing ||
                            !impersonationForm.password
                        "
                    >
                        Mulai impersonasi
                    </ActionButton>
                </div>
            </form>
        </ModalDialog>
        <ModalDialog
            ref="actionDialog"
            :id-prefix="`admin-${resource}-action`"
            class="admin-action-dialog"
            :class="{
                'permission-editor-dialog': activeAction === 'permissions',
            }"
            show-close
            @close="clearConfirmation"
            :title="
                isUserDirectory
                    ? (accountActionTitles[activeAction] ?? 'Tindakan akun')
                    : activeAction === 'archive'
                      ? 'Arsipkan ' + resourceName
                      : (actionTitles[activeAction] ?? 'Tindakan')
            "
            :description="actionDescription"
        >
            <template #icon
                ><component :is="actionIcon" :size="22" aria-hidden="true"
            /></template>
            <form class="admin-action-form" @submit.prevent="submitAction">
                <div v-if="target" class="admin-action-context">
                    <div>
                        <span class="admin-context-label">{{
                            isUserDirectory
                                ? 'Akun yang dipilih'
                                : resourceName + ' yang dipilih'
                        }}</span>
                        <strong>{{
                            target.name ?? target.title ?? `Data #${target.id}`
                        }}</strong>
                        <span v-if="isUserDirectory">{{
                            target.username
                                ? '@' + String(target.username)
                                : (target.email ?? 'Identitas masuk')
                        }}</span>
                        <span v-else-if="target.code">{{ target.code }}</span>
                    </div>
                    <span
                        class="organization-status"
                        :class="
                            organizationIsActive(target)
                                ? 'is-active'
                                : 'is-inactive'
                        "
                        >{{
                            organizationIsActive(target)
                                ? 'Aktif'
                                : 'Tidak aktif'
                        }}</span
                    >
                </div>
                <aside
                    class="admin-action-impact"
                    :class="{
                        'is-caution': ['archive', 'totp'].includes(
                            activeAction,
                        ),
                    }"
                >
                    <Info :size="18" aria-hidden="true" />
                    <div>
                        <strong>{{
                            ['archive', 'totp'].includes(activeAction)
                                ? 'Periksa sebelum melanjutkan'
                                : 'Dampak perubahan'
                        }}</strong>
                        <p>{{ actionImpact }}</p>
                    </div>
                </aside>
                <p
                    v-if="action.errors.reason"
                    role="alert"
                    class="text-sm text-destructive"
                >
                    {{ action.errors.reason }}
                </p>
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
                        Pilih hak akses untuk peran ini
                    </legend>
                    <div class="admin-permission-toolbar">
                        <label for="permission-search">Cari hak akses</label>
                        <div class="admin-permission-search">
                            <Search :size="17" aria-hidden="true" /><FormInput
                                id="permission-search"
                                v-model="permissionSearch"
                                type="search"
                                placeholder="Contoh: kelola tim, unduh bukti"
                                @keydown.enter.prevent
                            />
                        </div>
                        <p aria-live="polite">
                            <strong>{{ action.permissions.length }}</strong> hak
                            akses dipilih dari
                            {{ options?.permissions?.length ?? 0 }} tersedia
                        </p>
                    </div>
                    <div class="admin-permission-grid">
                        <details
                            v-for="group in filteredPermissionGroups"
                            :key="group.name"
                            class="admin-permission-group"
                            open
                        >
                            <summary>
                                <span>{{ group.name }}</span
                                ><small
                                    >{{
                                        group.permissions.filter((permission) =>
                                            action.permissions.includes(
                                                permission.id,
                                            ),
                                        ).length
                                    }}/{{
                                        group.permissions.length
                                    }}
                                    dipilih</small
                                ><ChevronDown :size="17" aria-hidden="true" />
                            </summary>
                            <div class="admin-permission-group-tools">
                                <button
                                    type="button"
                                    @click="
                                        togglePermissionGroup(group.permissions)
                                    "
                                >
                                    {{
                                        group.permissions.every((permission) =>
                                            action.permissions.includes(
                                                permission.id,
                                            ),
                                        )
                                            ? 'Batalkan semua'
                                            : 'Pilih semua'
                                    }}
                                </button>
                            </div>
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
                                    <span>{{
                                        permissionLabel(permission)
                                    }}</span>
                                </label>
                            </div>
                        </details>
                    </div>
                    <p
                        v-if="!filteredPermissionGroups.length"
                        class="admin-permission-empty"
                    >
                        Tidak ada hak akses yang cocok. Coba kata kunci lain.
                    </p>
                    <p
                        v-if="action.errors.permissions"
                        id="role-permissions-error"
                        class="text-sm font-medium"
                    >
                        {{ action.errors.permissions }}
                    </p>
                </fieldset>
                <section
                    v-if="
                        ['permissions', 'password', 'totp'].includes(
                            activeAction,
                        )
                    "
                    class="admin-action-confirmation"
                >
                    <FormField
                        id="permission-confirm-password"
                        label="Password Anda"
                        hint="Konfirmasikan password akun Anda agar perubahan permission dapat disimpan."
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
                    <div
                        v-if="isVerifierAccess"
                        class="admin-verifier-scope wide"
                        aria-labelledby="verifier-scope-title"
                    >
                        <Info :size="19" aria-hidden="true" />
                        <div>
                            <h3 id="verifier-scope-title">
                                Cakupan mengikuti tim verifikator
                            </h3>
                            <p>
                                Role dapat diberikan sekarang. Akses laporan
                                tersedia setelah akun menjadi anggota tim aktif
                                yang memiliki penugasan unit aktif.
                            </p>
                            <p>
                                Atur keanggotaan dan unit penugasan melalui
                                <strong>Organisasi → Tim Verifikator</strong>.
                            </p>
                            <p
                                v-if="action.errors.scope_type"
                                class="admin-verifier-scope-error"
                                role="alert"
                            >
                                {{ action.errors.scope_type }}
                            </p>
                        </div>
                    </div>
                    <FormField
                        v-else
                        id="access-scope"
                        label="Jenis cakupan"
                        :error="action.errors.scope_type"
                        v-slot="{ controlAttrs }"
                        ><FormSelect
                            v-bind="controlAttrs"
                            v-model="action.scope_type"
                            @update:model-value="action.scope_unit_id = ''"
                        >
                            <option v-if="!isVerifierAccess" value="global">
                                Global
                            </option>
                            <option
                                v-if="!isVerifierAccess"
                                value="audited_eselon1"
                            >
                                Unit diperiksa · Eselon I
                            </option>
                            <option
                                v-if="!isVerifierAccess"
                                value="audited_eselon2"
                            >
                                Unit diperiksa · Eselon II
                            </option>
                        </FormSelect>
                    </FormField>
                    <FormField
                        id="access-unit"
                        label="Unit penugasan"
                        v-if="
                            !['global', 'verifier_team'].includes(
                                action.scope_type,
                            )
                        "
                        class="wide"
                        required
                        :error="action.errors.scope_unit_id"
                        v-slot="{ controlAttrs }"
                        ><FormSelect
                            v-bind="controlAttrs"
                            v-model="action.scope_unit_id"
                            required
                        >
                            <option value="">
                                {{
                                    assignmentUnits.length
                                        ? 'Pilih unit'
                                        : 'Tidak ada unit sesuai cakupan'
                                }}
                            </option>
                            <option
                                v-for="unit in assignmentUnits"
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
                    <p class="sip-tuntas-muted wide">
                        Gunakan password akun Anda sebagai pengelola untuk
                        mengonfirmasi penugasan ini.
                    </p>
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
                    v-if="activeAction === 'delete'"
                    id="permanent-delete-confirmation"
                    label="Ketik HAPUS untuk mengonfirmasi"
                    required
                    :error="action.errors.confirmation"
                    v-slot="{ controlAttrs }"
                >
                    <FormInput
                        v-bind="controlAttrs"
                        v-model="action.confirmation"
                        required
                        pattern="HAPUS"
                        autocomplete="off"
                    />
                </FormField>

                <ValidationSummary :errors="action.errors" />
                <div class="admin-dialog-footer">
                    <p>Tinjau kembali sebelum mengonfirmasi.</p>
                    <div class="sip-tuntas-actions">
                        <ActionButton
                            variant="secondary"
                            type="button"
                            @click="actionDialog?.close()"
                            >Batal</ActionButton
                        >
                        <ActionButton
                            :variant="
                                ['archive', 'delete'].includes(activeAction)
                                    ? 'danger'
                                    : 'primary'
                            "
                            type="submit"
                            :disabled="
                                action.processing || confirmation.processing
                            "
                        >
                            {{
                                confirmation.processing
                                    ? 'Memverifikasi…'
                                    : action.processing
                                      ? 'Memproses…'
                                      : activeAction === 'delete'
                                        ? 'Hapus permanen'
                                        : activeAction === 'archive'
                                          ? 'Arsipkan ' + resourceName
                                          : activeAction === 'access'
                                            ? 'Simpan akses'
                                            : activeAction === 'password'
                                              ? 'Atur ulang password'
                                              : activeAction === 'totp'
                                                ? 'Atur ulang verifikasi dua langkah'
                                                : 'Simpan perubahan'
                            }}</ActionButton
                        >
                    </div>
                </div>
            </form>
        </ModalDialog>
        <ModalDialog
            ref="detailDialog"
            :id-prefix="`admin-${resource}-detail`"
            class="admin-detail-dialog"
            :class="{ 'role-detail-dialog': isRoleDirectory }"
            show-close
            :compact="resource === 'system_logs' || isUserDirectory"
            :title="
                isUserDirectory
                    ? 'Detail akun pengguna'
                    : isRoleDirectory
                      ? 'Detail role dan permission'
                      : resource === 'system_logs'
                        ? 'Detail log operasional'
                        : `Detail ${title}`
            "
            :description="
                isUserDirectory
                    ? 'Identitas dan penugasan akses yang tercatat untuk akun ini.'
                    : undefined
            "
        >
            <template #icon
                ><component
                    :is="
                        isUserDirectory
                            ? UserRound
                            : isRoleDirectory || resource === 'system_logs'
                              ? ShieldCheck
                              : FileText
                    "
                    :size="22"
                    aria-hidden="true"
            /></template>
            <div
                v-if="resource === 'system_logs' && details"
                class="system-log-detail"
            >
                <header class="system-log-detail-heading">
                    <div>
                        <h3>{{ details.level ?? 'Level tidak tersedia' }}</h3>
                        <p>Entri log operasional</p>
                    </div>
                    <span
                        class="system-log-level"
                        :class="systemLogLevelClass(details)"
                    >
                        <span aria-hidden="true"></span>
                        {{ details.level ?? 'Tidak diketahui' }}
                    </span>
                </header>
                <dl class="system-log-detail-facts">
                    <div>
                        <dt>Waktu kejadian</dt>
                        <dd>
                            {{
                                formatSystemLogTime(details.time).replace(
                                    '|',
                                    ' · ',
                                )
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt>ID permintaan</dt>
                        <dd>{{ details.request_id || 'Tidak tercatat' }}</dd>
                    </div>
                </dl>
                <section class="system-log-detail-message">
                    <h4>Pesan log</h4>
                    <p>
                        {{
                            details.message || 'Tidak ada pesan yang tercatat.'
                        }}
                    </p>
                </section>
            </div>
            <div v-if="isRoleDirectory && details" class="system-log-detail">
                <header class="system-log-detail-heading">
                    <div>
                        <h3>{{ details.name ?? 'Role tanpa nama' }}</h3>
                        <p>
                            {{
                                details.description || 'Rincian kewenangan role'
                            }}
                        </p>
                    </div>
                    <span class="system-log-level is-informational">
                        <span aria-hidden="true"></span>
                        {{
                            Array.isArray(details.permission_ids)
                                ? details.permission_ids.length
                                : 0
                        }}
                        hak akses
                    </span>
                </header>
                <dl class="system-log-detail-facts">
                    <div>
                        <dt>Status</dt>
                        <dd>
                            {{
                                organizationIsActive(details)
                                    ? 'Aktif'
                                    : 'Tidak aktif'
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt>Kode role</dt>
                        <dd>{{ details.code || 'Tidak tersedia' }}</dd>
                    </div>
                </dl>
                <section class="system-log-detail-message">
                    <h4>Hak akses yang dimiliki</h4>
                    <p class="role-detail-help">
                        Dikelompokkan berdasarkan tugas dalam aplikasi.
                    </p>
                    <div class="role-detail-grid">
                        <section
                            v-for="group in roleDetailGroups"
                            :key="group.name"
                            class="role-detail-group"
                        >
                            <header>
                                <h5>{{ group.name }}</h5>
                                <span
                                    >{{ group.permissions.length }} hak
                                    akses</span
                                >
                            </header>
                            <ul>
                                <li
                                    v-for="permission in group.permissions"
                                    :key="permission.id"
                                >
                                    <Check
                                        :size="15"
                                        aria-hidden="true"
                                    /><span>{{
                                        permissionLabel(permission)
                                    }}</span>
                                </li>
                            </ul>
                        </section>
                    </div>
                    <p v-if="!roleDetailGroups.length">
                        Belum ada hak akses yang ditetapkan.
                    </p>
                </section>
            </div>
            <template v-if="isUserDirectory && details">
                <div class="account-detail-layout">
                    <aside
                        class="account-detail-identity"
                        aria-label="Ringkasan identitas akun"
                    >
                        <span
                            class="account-detail-monogram"
                            aria-hidden="true"
                            >{{ initials(details.name) }}</span
                        >
                        <h3>{{ details.name ?? 'Nama belum diisi' }}</h3>
                        <span class="account-detail-username">{{
                            details.username
                                ? '@' + String(details.username)
                                : 'Username belum diisi'
                        }}</span>
                        <span
                            class="organization-status"
                            :class="
                                organizationIsActive(details)
                                    ? 'is-active'
                                    : 'is-inactive'
                            "
                            >{{
                                organizationIsActive(details)
                                    ? 'Akun aktif'
                                    : 'Akun tidak aktif'
                            }}</span
                        >
                        <div class="account-detail-created">
                            <CalendarDays :size="16" aria-hidden="true" />
                            <div>
                                <span>Akun dibuat</span
                                ><time
                                    :datetime="
                                        typeof details.created_at === 'string'
                                            ? details.created_at
                                            : undefined
                                    "
                                    >{{
                                        details.created_at
                                            ? dateTime(details.created_at)
                                            : 'Belum tersedia'
                                    }}</time
                                >
                            </div>
                        </div>
                    </aside>
                    <div class="account-detail-information">
                        <section class="account-detail-section">
                            <header>
                                <Mail :size="18" aria-hidden="true" />
                                <h3>Identitas masuk</h3>
                            </header>
                            <dl class="account-detail-facts">
                                <div>
                                    <dt>Nama lengkap</dt>
                                    <dd>{{ details.name ?? 'Belum diisi' }}</dd>
                                </div>
                                <div>
                                    <dt>Username</dt>
                                    <dd>
                                        {{ details.username ?? 'Belum diisi' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt>Alamat email</dt>
                                    <dd>
                                        {{ details.email ?? 'Belum diisi' }}
                                    </dd>
                                </div>
                            </dl>
                        </section>
                        <section class="account-detail-section">
                            <header>
                                <ShieldCheck :size="18" aria-hidden="true" />
                                <h3>Penugasan akses</h3>
                            </header>
                            <div class="account-detail-role">
                                <span>Role saat ini</span
                                ><strong>{{ roleName(details) }}</strong>
                                <p>
                                    Menentukan tindakan yang dapat dilakukan
                                    oleh akun ini.
                                </p>
                            </div>
                            <div class="account-detail-scope">
                                <Building2 :size="18" aria-hidden="true" />
                                <div>
                                    <span>Cakupan data</span
                                    ><strong>{{ scopeName(details) }}</strong>
                                    <p>{{ assignmentScopeHint(details) }}</p>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
                <footer class="admin-dialog-footer account-detail-footer">
                    <p>Informasi akun dan penugasan yang tercatat.</p>
                    <div class="sip-tuntas-actions">
                        <ActionButton
                            variant="secondary"
                            type="button"
                            @click="detailDialog?.close()"
                            >Tutup</ActionButton
                        ><ActionButton
                            v-if="permissions.assignAccess"
                            variant="secondary"
                            type="button"
                            @click="assignDetailedAccount"
                            ><KeyRound :size="16" aria-hidden="true" />Atur
                            akses</ActionButton
                        ><ActionButton
                            v-if="permissions.update"
                            type="button"
                            @click="editDetailedAccount"
                            ><SquarePen :size="16" aria-hidden="true" />Ubah
                            akun</ActionButton
                        >
                    </div>
                </footer>
            </template>
            <dl
                v-else-if="!isRoleDirectory && resource !== 'system_logs'"
                class="record-detail-facts"
            >
                <template v-for="[key, value] in detailEntries" :key="key"
                    ><div
                        :class="{
                            'record-detail-wide':
                                typeof value === 'object' ||
                                [
                                    'body',
                                    'description',
                                    'message',
                                    'instructions',
                                ].includes(String(key)),
                        }"
                    >
                        <dt class="sip-tuntas-label">
                            {{
                                labels[key] ??
                                fields.find(
                                    (field) => field.name === String(key),
                                )?.label ??
                                String(key).replaceAll('_', ' ')
                            }}
                        </dt>
                        <dd
                            class="mt-1 text-sm break-words whitespace-pre-wrap"
                        >
                            <ul
                                v-if="
                                    key === 'permission_ids' &&
                                    Array.isArray(value)
                                "
                                class="record-permission-list"
                            >
                                <li
                                    v-for="(permission, index) in value"
                                    :key="index"
                                >
                                    <ShieldCheck
                                        :size="15"
                                        aria-hidden="true"
                                    />{{ permission }}
                                </li>
                                <li v-if="!value.length">
                                    Belum ada permission yang ditetapkan.
                                </li>
                            </ul>
                            <WorkspaceValue
                                v-else
                                :value="
                                    value !== null && typeof value === 'object'
                                        ? value
                                        : value == null
                                          ? null
                                          : display(details as Row, String(key))
                                "
                                :labels="labels"
                            />
                        </dd></div
                ></template>
            </dl>
            <footer
                v-if="!isUserDirectory"
                class="admin-dialog-footer record-detail-footer"
            >
                <p>Detail data yang tercatat dalam sistem.</p>
                <ActionButton
                    variant="secondary"
                    type="button"
                    @click="detailDialog?.close()"
                    >Tutup detail</ActionButton
                >
            </footer>
        </ModalDialog>
    </Page>
</template>

<style scoped>
.audit-advanced-filters {
    grid-column: 1 / -1;
    grid-row: 2;
    padding: 0.9rem 0 0;
    border-top: 1px solid var(--border);
}
.audit-advanced-filters summary {
    cursor: pointer;
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.audit-advanced-filters > div {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}
@media (max-width: 1199px) {
    .audit-advanced-filters {
        grid-row: auto;
    }
    .audit-advanced-filters > div {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 639px) {
    .audit-advanced-filters > div {
        grid-template-columns: minmax(0, 1fr);
    }
}

.record-detail-facts {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    column-gap: 2rem;
}
.record-detail-facts > div {
    min-width: 0;
    padding: 1rem 0;
    border-bottom: 1px solid var(--border);
}
.record-detail-facts > div:first-child {
    grid-column: 1 / -1;
    padding-top: 0;
}
.record-detail-facts > div:first-child dd {
    font-size: 1.05rem;
    font-weight: 650;
}
.record-detail-facts .record-detail-wide {
    grid-column: 1 / -1;
}
.record-permission-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.6rem 1rem;
}
.record-permission-list li {
    display: flex;
    gap: 0.5rem;
    align-items: start;
    min-width: 0;
    font-size: 0.8rem;
}
.record-permission-list svg {
    flex-shrink: 0;
    margin-top: 0.2rem;
    color: var(--link);
}
@media (max-width: 639px) {
    .record-permission-list {
        grid-template-columns: minmax(0, 1fr);
    }
}
.record-detail-facts dt {
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--muted-foreground);
}
.record-detail-facts dd {
    margin-top: 0.5rem;
    line-height: 1.7;
}
.record-detail-footer p {
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
@media (max-width: 639px) {
    .record-detail-facts {
        grid-template-columns: minmax(0, 1fr);
    }
}

.account-detail-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 0.8rem;
    align-items: start;
}
.account-detail-identity {
    display: grid;
    grid-template-columns: 48px minmax(0, 1fr) auto;
    grid-template-rows: auto auto;
    column-gap: 0.75rem;
    align-items: center;
    min-width: 0;
    padding: 0.8rem 0.9rem;
    border: 1px solid var(--info-border);
    border-radius: 14px;
    background: var(--info-surface);
}
.account-detail-monogram {
    display: grid;
    grid-row: span 2;
    place-items: center;
    width: 44px;
    height: 44px;
    border: 1px solid var(--border-accent);
    border-radius: 14px;
    background: var(--accent);
    color: var(--accent-foreground);
    font-size: 1rem;
    font-weight: 700;
    letter-spacing: -0.05em;
}
.account-detail-identity h3 {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    line-height: 1.3;
    letter-spacing: -0.025em;
    overflow-wrap: anywhere;
}
.account-detail-username {
    margin-top: 0.15rem;
    font-size: 0.76rem;
    color: var(--muted-foreground);
    overflow-wrap: anywhere;
}
.account-detail-identity > .organization-status {
    grid-column: 3;
    grid-row: 1 / span 2;
    margin: 0;
}
.account-detail-created {
    display: flex;
    grid-column: 1 / -1;
    align-items: center;
    gap: 0.6rem;
    width: 100%;
    min-width: 0;
    margin-top: 0;
    padding: 0.7rem 0.2rem;
    color: var(--muted-foreground);
}
.account-detail-created > svg {
    flex-shrink: 0;
    margin-top: 0.15rem;
}
.account-detail-created > div {
    display: grid;
    min-width: 0;
    gap: 0.25rem;
}
.account-detail-created span {
    font-size: 0.75rem;
}
.account-detail-created time {
    color: var(--foreground);
    font-size: 0.75rem;
    line-height: 1.65;
    overflow-wrap: anywhere;
}
.account-detail-information {
    min-width: 0;
    padding: 0.75rem 0.9rem;
    border: 1px solid var(--border);
    border-radius: 12px;
}
.account-detail-section + .account-detail-section {
    margin-top: 0.85rem;
    padding-top: 0.85rem;
    border-top: 1px solid var(--border);
}
.account-detail-section > header {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    margin-bottom: 0.7rem;
}
.account-detail-section > header > svg {
    color: var(--link);
    flex-shrink: 0;
}
.account-detail-section h3 {
    font-size: 0.9rem;
    font-weight: 700;
    letter-spacing: -0.015em;
}
.account-detail-facts {
    display: grid;
    gap: 0.55rem;
}
.account-detail-facts > div {
    display: grid;
    grid-template-columns: 100px minmax(0, 1fr);
    gap: 0.75rem;
    align-items: baseline;
}
.account-detail-facts dt {
    color: var(--muted-foreground);
    font-size: 0.78rem;
}
.account-detail-facts dd {
    font-weight: 550;
    font-size: 0.85rem;
    overflow-wrap: anywhere;
}
.account-detail-role > span,
.account-detail-scope span {
    display: block;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.account-detail-role > strong {
    display: block;
    margin-top: 0.3rem;
    font-size: 1rem;
    font-weight: 700;
    letter-spacing: -0.025em;
}
.account-detail-role p,
.account-detail-scope p {
    max-width: 48ch;
    margin-top: 0.35rem;
    font-size: 0.76rem;
    line-height: 1.6;
    color: var(--muted-foreground);
}
.account-detail-scope {
    display: flex;
    align-items: start;
    gap: 0.7rem;
    margin-top: 0.9rem;
}
.account-detail-scope > svg {
    flex-shrink: 0;
    margin-top: 0.15rem;
    color: var(--link);
}
.account-detail-scope strong {
    display: block;
    margin-top: 0.3rem;
    font-size: 0.9rem;
    font-weight: 650;
}
@media (max-width: 767px) {
    .account-detail-layout {
        gap: 0.65rem;
    }
    .account-detail-identity {
        grid-template-columns: 42px minmax(0, 1fr);
        padding: 0.75rem;
    }
    .account-detail-monogram {
        grid-row: span 2;
        width: 40px;
        height: 40px;
        border-radius: 12px;
        font-size: 0.95rem;
    }
    .account-detail-identity > .organization-status {
        grid-column: 2;
        grid-row: 3;
        justify-self: start;
        margin-top: 0.35rem;
    }
    .account-detail-created {
        grid-column: 1 / -1;
        margin-top: 0;
    }
    .account-detail-facts > div {
        grid-template-columns: 96px minmax(0, 1fr);
        gap: 0.75rem;
    }
    .account-detail-footer > .sip-tuntas-actions {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .account-detail-footer > .sip-tuntas-actions > :last-child:nth-child(3) {
        grid-column: 1 / -1;
    }
}
.admin-dialog-section-heading {
    margin-bottom: 1.4rem;
}
.admin-dialog-section-heading h3 {
    margin: 0;
    font-size: 0.95rem;
    font-weight: 700;
    letter-spacing: -0.02em;
}
.admin-dialog-section-heading p {
    margin-top: 0.35rem;
    color: var(--muted-foreground);
    font-size: 0.8rem;
}
.admin-change-reason,
.admin-action-audit {
    margin-top: 0.5rem;
    padding-top: 1.4rem;
    border-top: 1px solid var(--border);
}
.admin-action-audit {
    margin-top: 1.5rem;
}
.admin-action-context {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.2rem;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: var(--muted);
}
.admin-action-context > div {
    display: grid;
    gap: 0.15rem;
    min-width: 0;
}
.admin-context-label {
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.admin-action-context strong {
    font-size: 1rem;
    font-weight: 700;
}
.admin-action-context > div > span:last-child:not(.admin-context-label) {
    font-size: 0.8rem;
    color: var(--muted-foreground);
}
.admin-action-impact {
    display: flex;
    align-items: start;
    gap: 0.7rem;
    padding: 1rem 0;
    margin-bottom: 1.1rem;
}
.admin-action-impact > svg {
    flex-shrink: 0;
    margin-top: 0.15rem;
    color: var(--link);
}
.admin-action-impact strong {
    font-size: 0.8rem;
    font-weight: 650;
}
.admin-action-impact p {
    margin-top: 0.25rem;
    font-size: 0.8rem;
    color: var(--muted-foreground);
    line-height: 1.65;
}
.admin-action-impact.is-caution {
    padding: 1rem;
    margin-top: 1rem;
    border: 1px solid var(--destructive-border);
    border-radius: 10px;
}
.admin-action-impact.is-caution > svg {
    color: var(--destructive);
}
.admin-action-fields {
    padding-top: 0.25rem;
}
.admin-action-fields > .admin-verifier-scope {
    grid-column: 1 / -1;
}
.admin-verifier-scope {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 1rem;
    border: 1px solid var(--border);
    border-radius: 0.75rem;
    background: var(--muted);
    min-width: 0;
}
.admin-verifier-scope > svg {
    flex-shrink: 0;
    color: var(--primary);
    margin-top: 0.125rem;
}
.admin-verifier-scope h3 {
    font-size: 0.875rem;
    font-weight: 650;
    line-height: 1.5;
}
.admin-verifier-scope p {
    margin-top: 0.375rem;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.6;
}
.admin-verifier-scope strong {
    color: var(--foreground);
    font-weight: 600;
}
.admin-verifier-scope .admin-verifier-scope-error {
    color: var(--destructive);
}
.admin-action-confirmation {
    margin-top: 1.5rem;
    padding-top: 1.4rem;
    border-top: 1px solid var(--border);
}
.admin-permission-editor {
    min-width: 0;
}
.admin-permission-editor > legend {
    margin-bottom: 0.75rem;
    font-size: 0.95rem;
    font-weight: 700;
}
.admin-permission-toolbar {
    display: grid;
    gap: 0.5rem;
    margin-bottom: 1rem;
}
.admin-permission-toolbar > label {
    font-size: 0.8rem;
    font-weight: 600;
}
.admin-permission-search {
    position: relative;
}
.admin-permission-search > svg {
    position: absolute;
    top: 50%;
    left: 0.8rem;
    transform: translateY(-50%);
    color: var(--muted-foreground);
    pointer-events: none;
}
.admin-permission-search :deep(input) {
    padding-left: 2.4rem;
}
.admin-permission-toolbar > p {
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.admin-permission-toolbar > p strong {
    color: var(--foreground);
    font-variant-numeric: tabular-nums;
}
.admin-permission-group {
    margin-bottom: 0.7rem;
    border: 1px solid var(--border);
    border-radius: 10px;
    overflow: clip;
}
.admin-permission-group > summary {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.9rem 1rem;
    background: var(--muted);
    list-style: none;
    cursor: pointer;
}
.admin-permission-group > summary::-webkit-details-marker {
    display: none;
}
.admin-permission-group > summary > span {
    flex: 1;
    font-weight: 650;
    font-size: 0.82rem;
    text-transform: capitalize;
}
.admin-permission-group > summary > small {
    font-size: 0.75rem;
    color: var(--muted-foreground);
    font-variant-numeric: tabular-nums;
}
.admin-permission-group[open] > summary {
    border-bottom: 1px solid var(--border);
}
.admin-permission-group[open] > summary > svg {
    transform: rotate(180deg);
}
.admin-permission-options {
    padding: 0.35rem 1rem;
}
.admin-permission-options .sip-tuntas-check {
    align-items: flex-start;
    gap: 0.8rem;
    padding-block: 0.85rem;
}
.admin-permission-options .sip-tuntas-check + .sip-tuntas-check {
    border-top: 1px solid var(--border);
}
.admin-permission-options :deep([data-slot='checkbox']) {
    flex-shrink: 0;
    margin-top: 0.15rem;
}
.admin-permission-options .sip-tuntas-check > span {
    min-width: 0;
    font-size: 0.8rem;
    font-weight: 600;
    overflow-wrap: anywhere;
}
.admin-permission-options small {
    margin-top: 0.2rem;
    font-size: 0.75rem;
    font-weight: 400;
    line-height: 1.5;
}
.admin-permission-empty {
    padding: 1.5rem;
    border: 1px dashed var(--input);
    border-radius: 10px;
    color: var(--muted-foreground);
    text-align: center;
}
.admin-dialog-footer {
    position: sticky;
    bottom: -1.5rem;
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 0.8rem;
    margin: 1.75rem -1.75rem -1.5rem;
    padding: 1rem 1.75rem;
    border-top: 1px solid var(--border);
    background: var(--card);
}
.admin-dialog-footer > p {
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.admin-dialog-footer > .sip-tuntas-actions {
    margin-left: auto;
}
@media (max-width: 767px) {
    .admin-dialog-footer {
        bottom: -1.25rem;
        margin-inline: -1.25rem;
        margin-bottom: -1.25rem;
        padding: 1rem 1.25rem;
    }
    .admin-dialog-footer > p {
        width: 100%;
    }
    .admin-dialog-footer > .sip-tuntas-actions {
        width: 100%;
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
    }
    .admin-action-context {
        align-items: start;
        padding: 1rem;
    }
    .admin-permission-group > summary {
        padding: 0.8rem;
        gap: 0.5rem;
    }
    .admin-permission-options {
        padding-inline: 0.8rem;
    }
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
    border-color: var(--success-border);
    background: var(--success-surface);
    color: var(--success-foreground);
}

.dark .organization-status.is-active {
    border-color: var(--success-border);
    background: var(--success-surface);
    color: var(--success-foreground);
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
.admin-record-code {
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    font-variant-numeric: tabular-nums;
}

.admin-record-status {
    display: inline-flex;
    width: 1.7rem;
    height: 1.7rem;
    align-items: center;
    justify-content: center;
    padding: 0;
    border: 1px solid var(--border);
    border-radius: 50%;
}

.admin-record-status.is-active {
    border-color: var(--success-border);
    background: var(--success-surface);
    color: var(--success-foreground);
}

.dark .admin-record-status.is-active {
    border-color: var(--success-border);
    background: var(--success-surface);
    color: var(--success-foreground);
}

.admin-record-status.is-inactive {
    background: var(--muted);
    color: var(--muted-foreground);
}
.directory-status-indicator {
    display: inline-flex;
    width: 2.25rem;
    height: 2.25rem;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}
.directory-status-indicator.is-active {
    background: var(--success-surface);
    color: var(--success-foreground);
}
.directory-status-indicator.is-inactive {
    background: var(--destructive-surface);
    color: var(--destructive-foreground);
}
.directory-status-indicator .admin-record-status {
    border: 0;
    background: transparent;
    color: inherit;
}
.organization-directory
    :deep(.sip-tuntas-table tbody tr:not(:has(.sip-tuntas-empty)) td) {
    background-color: var(--card) !important;
}
.organization-directory :deep(.sip-tuntas-table tbody tr.is-primary-unit td) {
    background-color: var(--muted) !important;
}
.organization-directory
    :deep(.sip-tuntas-table tbody tr:hover:not(:has(.sip-tuntas-empty)) td) {
    background-color: var(--surface-selected) !important;
}
.organization-directory :deep(.sip-tuntas-table th:nth-child(n + 2)),
.organization-directory :deep(.sip-tuntas-table td:nth-child(n + 3)) {
    text-align: center;
    vertical-align: middle;
}
.organization-directory :deep(.sip-tuntas-table td:nth-child(2)) {
    text-align: left;
    vertical-align: middle;
}
.organization-directory :deep(.sip-tuntas-table thead th:nth-child(2)) {
    text-align: left;
}
.organization-directory :deep(.sip-tuntas-table thead th:last-child) {
    text-align: center;
}

.access-directory {
    overflow: hidden;
    padding: 0;
    border-radius: 1rem;
    box-shadow: 0 10px 28px var(--shadow-soft);
}

.dark .access-directory {
    box-shadow: 0 12px 30px var(--shadow-medium);
}
.access-user-page :deep(.sip-tuntas-dialog.access-user-dialog) {
    width: min(46rem, calc(100vw - 2rem));
    max-width: none;
    padding: 1.4rem 1.55rem 1.5rem;
    border-radius: 1rem;
    box-shadow: 0 24px 64px var(--shadow-medium);
}
.access-user-page :deep(.sip-tuntas-dialog.access-user-dialog-editor) {
    width: min(54rem, calc(100vw - 2rem));
}
.dark .access-user-page :deep(.sip-tuntas-dialog.access-user-dialog) {
    box-shadow: 0 26px 70px var(--shadow-strong);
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
.access-user-page
    :deep(
        .access-user-dialog-form .sip-tuntas-field input:not([type='checkbox'])
    ),
.access-user-page :deep(.access-user-dialog-form .sip-tuntas-field select),
.access-user-page :deep(.access-user-dialog-form .sip-tuntas-field textarea) {
    min-height: 2.9rem;
    border-radius: 0.65rem;
}
.access-user-page :deep(.access-user-dialog-intro) {
    margin-bottom: 1.15rem;
    padding: 0.95rem 1rem;
    border: 1px solid var(--border-accent);
    border-radius: 0.75rem;
    background: var(--surface-selected);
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
    background: var(--surface-subtle);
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
.access-user-page
    :deep(.access-user-dialog-form .sip-tuntas-actions .sip-tuntas-button) {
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
    background: var(--surface-subtle);
}
.access-user-page :deep(.access-user-detail-grid dt) {
    margin-bottom: 0.35rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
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
    grid-template-columns:
        minmax(14rem, 1.65fr) repeat(3, minmax(9rem, 1fr))
        auto;
    align-items: end;
    gap: 0.75rem;
    margin: 0;
    padding: 0.9rem 1.1rem 0.8rem;
    border-bottom: 1px solid var(--border);
    background: var(--surface-subtle);
}
.access-directory-toolbar > .min-w-0 {
    min-width: 0;
}
.access-directory-toolbar :deep(.sip-tuntas-label) {
    margin-bottom: 0.3rem;
    font-size: 0.75rem;
}
.access-directory-toolbar :deep(.sip-tuntas-input),
.access-directory-toolbar :deep(.sip-tuntas-select) {
    min-height: 2.75rem;
    background-color: var(--card);
}
.access-directory-toolbar .access-filter-select {
    min-width: 0;
}
.access-directory-toolbar .admin-custom-search-submit {
    margin-top: 0 !important;
}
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
.access-directory :deep(.sip-tuntas-table) {
    width: 100%;
    min-width: 65rem;
    border-collapse: separate;
    border-spacing: 0;
}
.access-directory-users :deep(.sip-tuntas-table) {
    min-width: 60rem;
}
.access-directory-users :deep(.sip-tuntas-table th:nth-child(1)) {
    min-width: 14rem;
}
.access-directory-users :deep(.sip-tuntas-table th:nth-child(2)) {
    min-width: 14rem;
}
.access-directory-users :deep(.sip-tuntas-table th:nth-child(3)) {
    min-width: 12rem;
}
.access-directory-roles :deep(.sip-tuntas-table) {
    min-width: 62rem;
}
.access-directory-roles :deep(.sip-tuntas-table th:nth-child(1)) {
    min-width: 13rem;
}
.access-directory-roles :deep(.sip-tuntas-table th:nth-child(2)) {
    min-width: 18rem;
}
.access-directory :deep(.sip-tuntas-table th) {
    padding: 0.75rem 0.9rem;
    background: var(--surface-subtle);
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.045em;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}
.access-directory :deep(.sip-tuntas-table td) {
    padding: 0.72rem 0.9rem;
    color: var(--foreground);
    font-size: 0.82rem;
    vertical-align: middle;
}
.access-directory :deep(.sip-tuntas-table tbody tr:not(:last-child) td) {
    border-bottom: 1px solid var(--border-subtle);
}
.access-directory
    :deep(.sip-tuntas-table tbody tr:not(:has(.sip-tuntas-empty)):hover td) {
    background: var(--surface-subtle);
}
.access-directory :deep(.sip-tuntas-table td:last-child),
.access-directory :deep(.sip-tuntas-table th:last-child) {
    width: 8.5rem;
    text-align: right;
}
:is(.access-directory-users, .standard-directory)
    :deep(.sip-tuntas-table-wrap) {
    margin: 0;
    border: 0;
    border-top: 1px solid var(--border);
    border-radius: 0;
}
:is(.access-directory-users, .standard-directory) :deep(.sip-tuntas-table th) {
    background: var(--surface-subtle);
    font-size: 0.75rem;
    letter-spacing: 0.035em;
}
:is(.access-directory-users, .standard-directory) :deep(.sip-tuntas-table th),
:is(.access-directory-users, .standard-directory) :deep(.sip-tuntas-table td) {
    padding: 0.95rem 1rem;
}
:is(.access-directory-users, .standard-directory) :deep(.sip-tuntas-table td) {
    font-size: 0.875rem;
}
:is(.access-directory-users, .standard-directory)
    :deep(.sip-tuntas-table th:first-child),
:is(.access-directory-users, .standard-directory)
    :deep(.sip-tuntas-table td:first-child) {
    padding-left: 1.5rem;
}
:is(.access-directory-users, .standard-directory)
    :deep(.sip-tuntas-table th:last-child),
:is(.access-directory-users, .standard-directory)
    :deep(.sip-tuntas-table td:last-child) {
    padding-right: 1.5rem;
}
:is(.access-directory-users, .standard-directory)
    :deep(.sip-tuntas-table tbody tr:not(:last-child) td) {
    border-bottom-color: var(--border-subtle);
}
:is(.access-directory-users, .standard-directory)
    :deep(.sip-tuntas-table tbody tr:not(:has(.sip-tuntas-empty)):hover td) {
    background: var(--surface-subtle);
}
:is(.access-directory-users, .standard-directory)
    :deep(.sip-tuntas-table tbody tr td) {
    transition: background-color 150ms ease;
}
:is(.access-directory-users, .access-directory-roles)
    :deep(
        .sip-tuntas-table
            tbody
            tr:nth-child(even):not(:has(.sip-tuntas-empty))
            td
    ) {
    background-color: var(--surface-subtle) !important;
}
:is(.access-directory-users, .access-directory-roles)
    :deep(
        .sip-tuntas-table
            tbody
            tr:nth-child(odd):not(:has(.sip-tuntas-empty))
            td
    ) {
    background-color: var(--card) !important;
}
:is(.access-directory-users, .access-directory-roles)
    :deep(.sip-tuntas-table tbody tr:hover:not(:has(.sip-tuntas-empty)) td) {
    background-color: var(--surface-selected) !important;
}
.access-directory-users :deep(.sip-tuntas-table th:nth-child(4)),
.access-directory-users :deep(.sip-tuntas-table td:nth-child(4)),
.access-directory-roles :deep(.sip-tuntas-table th:nth-child(4)),
.access-directory-roles :deep(.sip-tuntas-table td:nth-child(4)),
.access-directory-users :deep(.sip-tuntas-table th:last-child),
.access-directory-users :deep(.sip-tuntas-table td:last-child),
.access-directory-roles :deep(.sip-tuntas-table th:last-child),
.access-directory-roles :deep(.sip-tuntas-table td:last-child) {
    text-align: center;
    vertical-align: middle;
}
.access-table-person {
    display: flex;
    min-width: 13rem;
    align-items: center;
    gap: 0.7rem;
}
.access-table-person > span:last-child,
.access-table-role {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 0.17rem;
}
.access-table-person strong,
.access-table-role strong {
    color: var(--foreground);
    font-weight: 680;
}
.access-table-person small,
.access-table-role small {
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.access-table-permission-count {
    display: inline-grid;
    min-width: 1.75rem;
    min-height: 1.75rem;
    place-items: center;
    margin-right: 0.25rem;
    border-radius: 0.45rem;
    background: var(--surface-selected);
    color: var(--link);
    font-size: 0.76rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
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

/* Keep directory content visible without shrinking interactive controls. */
.admin-custom-search {
    padding: 0.9rem 1.25rem 0.625rem;
}
.access-directory-toolbar {
    padding: 0.8rem 1rem;
    gap: 0.75rem;
}
.access-directory :deep(.sip-tuntas-table th) {
    padding: 0.65rem 0.75rem;
}
.access-directory :deep(.sip-tuntas-table td) {
    padding: 0.6rem 0.75rem;
}

@media (min-width: 48rem) and (max-width: 72rem) {
    .access-directory-toolbar {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .access-directory-toolbar > .min-w-0 {
        grid-column: 1 / -1;
    }
}

@media (max-width: 47.999rem) {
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
    .access-user-page
        :deep(.access-user-dialog-form .sip-tuntas-actions .sip-tuntas-button) {
        width: 100%;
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
    .access-directory-toolbar .access-filter-select {
        width: 100%;
        min-width: 0;
    }
    .access-directory-toolbar .admin-custom-search-submit {
        width: 100%;
    }
    .access-directory-roles :deep(.sip-tuntas-table-wrap) {
        margin-inline: 0.75rem;
    }
    .access-directory-roles .admin-custom-result-range {
        padding-inline: 1.65rem;
    }
    .access-directory :deep(.sip-tuntas-pagination) {
        padding-inline: 0.75rem;
    }

    .admin-custom-result-range {
        padding-inline: 1.1rem;
    }
}

.standard-directory .standard-directory-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
}
.standard-directory-toolbar > :deep(.sip-tuntas-field) {
    flex: 1 1 10rem;
    min-width: 0;
}
.standard-directory-toolbar > :deep(.sip-tuntas-field:first-child) {
    flex-basis: 15rem;
}
.standard-directory-toolbar > :deep(.sip-tuntas-button) {
    margin-top: 0;
    min-height: 2.75rem;
}
:is(.standard-directory-toolbar, .access-directory-toolbar)
    :deep(.admin-filter-reset) {
    width: 2.25rem;
    min-height: 2.25rem;
    height: 2.25rem;
    padding: 0;
    border-radius: 0.6rem;
    box-shadow: none;
}
:is(.standard-directory-toolbar, .access-directory-toolbar)
    :deep(.admin-filter-reset svg) {
    width: 0.95rem;
    height: 0.95rem;
}
:is(.standard-directory-toolbar, .access-directory-toolbar)
    :deep(.admin-filter-reset:hover) {
    border-color: var(--border-accent);
    background: var(--surface-selected);
    color: var(--link);
}
:is(.standard-directory-toolbar, .access-directory-toolbar)
    :deep(.admin-filter-reset:focus-visible) {
    outline: 3px solid var(--ring);
    outline-offset: 2px;
}
.standard-directory-toolbar .audit-advanced-filters {
    order: 1;
    flex: 1 0 100%;
}
.standard-directory :deep(.sip-tuntas-table) {
    min-width: 48rem;
}
.standard-directory :deep(.sip-tuntas-table-wrap) {
    margin: 0;
}
.standard-directory .admin-custom-result-range {
    padding-inline: 1.5rem;
}
.system-log-directory
    :deep(
        .sip-tuntas-table
            tbody
            tr:nth-child(even):not(:has(.sip-tuntas-empty))
            td
    ) {
    background-color: var(--surface-subtle) !important;
}
.system-log-directory
    :deep(
        .sip-tuntas-table
            tbody
            tr:nth-child(odd):not(:has(.sip-tuntas-empty))
            td
    ) {
    background-color: var(--card) !important;
}
.system-log-directory
    :deep(.sip-tuntas-table tbody tr:hover:not(:has(.sip-tuntas-empty)) td) {
    background-color: var(--surface-selected) !important;
}
.system-log-directory :deep(.sip-tuntas-table th:nth-child(3)),
.system-log-directory :deep(.sip-tuntas-table td:nth-child(3)),
.system-log-directory :deep(.sip-tuntas-table th:last-child),
.system-log-directory :deep(.sip-tuntas-table td:last-child) {
    text-align: center;
    vertical-align: middle;
}
.system-log-id,
.system-log-request-id {
    font-variant-numeric: tabular-nums;
}
.system-log-time {
    display: grid;
    gap: 0.15rem;
    white-space: nowrap;
}
.system-log-time span + span {
    color: var(--muted-foreground);
    font-size: 0.875em;
}
.system-log-request-id,
.system-log-message {
    display: block;
    overflow-wrap: anywhere;
}
.system-log-level {
    display: inline-flex;
    min-width: 5.25rem;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    padding: 0.3rem 0.55rem;
    border: 1px solid transparent;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 680;
    line-height: 1.2;
    white-space: nowrap;
}
.system-log-level > span {
    width: 0.4rem;
    height: 0.4rem;
    flex: 0 0 auto;
    border-radius: 50%;
    background: currentColor;
}
.system-log-level.is-critical {
    border-color: var(--destructive-border);
    background: var(--destructive-surface);
    color: var(--destructive-foreground);
}
.system-log-level.is-warning {
    border-color: var(--warning-border);
    background: var(--warning-surface);
    color: var(--warning-foreground);
}
.system-log-level.is-informational {
    border-color: var(--info-border);
    background: var(--info-surface);
    color: var(--info-foreground);
}
.system-log-level.is-debug {
    border-color: var(--border-subtle);
    background: var(--surface-subtle);
    color: var(--muted-foreground);
}
.system-log-detail {
    display: grid;
    gap: 0.8rem;
}
.system-log-detail-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.8rem 0.9rem;
    border: 1px solid var(--info-border);
    border-radius: 14px;
    background: var(--info-surface);
}
.system-log-detail-heading h3 {
    margin: 0;
    color: var(--primary);
    font-size: 1rem;
    font-weight: 700;
}
.system-log-detail-heading p {
    margin-top: 0.35rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.system-log-detail-facts {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.7rem 1rem;
    padding-block: 0.2rem 0.7rem;
}
.system-log-detail-facts dt {
    color: var(--muted-foreground);
    font-size: 0.75rem;
}
.system-log-detail-facts dd {
    margin-top: 0.3rem;
    overflow-wrap: anywhere;
    font-size: 0.8rem;
}
.system-log-detail-message {
    padding-top: 0.8rem;
    border-top: 1px solid var(--border);
}
.system-log-detail-message h4 {
    margin-bottom: 0.5rem;
    color: var(--primary);
    font-size: 0.85rem;
    font-weight: 650;
}
.system-log-detail-message p {
    overflow-wrap: anywhere;
    white-space: pre-wrap;
    font-size: 0.8rem;
    line-height: 1.55;
}
@media (max-width: 767px) {
    .system-log-detail-facts {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>

<style scoped>
.permission-editor-dialog {
    width: min(76rem, calc(100vw - 2rem)) !important;
}
.permission-editor-dialog :deep(.workspace-dialog-header h2) {
    overflow-wrap: anywhere;
}
.permission-editor-dialog :deep(.workspace-dialog-close) {
    min-width: 44px;
    min-height: 44px;
}
.permission-editor-dialog :deep(.workspace-dialog-body) {
    scrollbar-gutter: stable;
}
.permission-editor-dialog .admin-action-form,
.permission-editor-dialog .admin-permission-editor,
.admin-permission-grid > * {
    min-width: 0;
}
.permission-editor-dialog .admin-dialog-footer {
    bottom: -0.875rem;
    margin: 1rem -1rem -0.875rem;
    padding: 0.8rem 1rem;
}
.admin-permission-group > summary > span {
    min-width: 0;
    overflow-wrap: anywhere;
}
.admin-permission-group > summary > small,
.admin-permission-group > summary > svg {
    flex-shrink: 0;
}
.admin-permission-options .sip-tuntas-check {
    min-height: 44px;
    cursor: pointer;
}
.admin-permission-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1rem;
    align-items: start;
}
.admin-permission-group-tools {
    display: flex;
    justify-content: flex-end;
    padding: 0.5rem 1rem 0;
}
.admin-permission-group-tools button {
    min-height: 44px;
    color: var(--link);
    font-size: 0.8rem;
    padding: 0.5rem 0.65rem;
    border-radius: 6px;
}
.admin-permission-group-tools button:hover {
    background: var(--surface-selected);
}
.admin-permission-group-tools button:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
@media (max-width: 1023px) {
    .admin-permission-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 767px) {
    .permission-editor-dialog {
        width: calc(100vw - 1rem) !important;
    }
    .admin-permission-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 0.75rem;
    }
    .permission-editor-dialog .admin-action-context {
        flex-wrap: wrap;
        padding: 0.8rem;
    }
    .permission-editor-dialog .admin-action-context strong {
        overflow-wrap: anywhere;
    }
    .permission-editor-dialog .admin-permission-search :deep(input) {
        font-size: 1rem;
    }
    .permission-editor-dialog .admin-dialog-footer {
        bottom: -1rem;
        margin-bottom: -1rem;
        padding-bottom: max(0.8rem, env(safe-area-inset-bottom));
    }
    .permission-editor-dialog .admin-dialog-footer > .sip-tuntas-actions {
        display: grid;
        width: 100%;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .permission-editor-dialog .admin-dialog-footer :deep(button) {
        min-height: 44px;
        white-space: normal;
    }
}
</style>

<style scoped>
.role-detail-dialog {
    width: min(70rem, calc(100vw - 2rem)) !important;
}
.role-detail-dialog .system-log-detail-heading {
    flex-wrap: wrap;
}
.role-detail-dialog .system-log-detail-heading > div {
    flex: 1;
    min-width: 12rem;
    overflow-wrap: anywhere;
}
.role-detail-help {
    color: var(--muted-foreground);
    margin-bottom: 1rem;
}
.role-detail-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1.25rem;
}
.role-detail-group {
    min-width: 0;
}
.role-detail-group > header {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem 0.75rem;
    align-items: baseline;
    justify-content: space-between;
    padding-bottom: 0.6rem;
    border-bottom: 1px solid var(--border);
}
.role-detail-group h5 {
    font-size: 0.85rem;
    font-weight: 650;
}
.role-detail-group header > span {
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.role-detail-group li {
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    padding-block: 0.55rem;
    font-size: 0.8rem;
    overflow-wrap: anywhere;
}
.role-detail-group li svg {
    flex-shrink: 0;
    margin-top: 0.15rem;
    color: var(--success-foreground);
}
.role-detail-dialog .record-detail-footer {
    position: static;
    margin: 1rem 0 0;
    padding: 0.8rem 0 0;
}
@media (max-width: 1023px) {
    .role-detail-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 767px) {
    .role-detail-dialog {
        width: calc(100vw - 1rem) !important;
    }
    .role-detail-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 1rem;
    }
    .role-detail-dialog .record-detail-footer :deep(button) {
        min-height: 44px;
    }
}
</style>

<style scoped>
.organization-expand {
    display: inline-grid;
    place-items: center;
    flex: 0 0 44px;
    width: 44px;
    height: 44px;
    border-radius: 8px;
    color: var(--link);
}
.organization-expand:hover {
    background: var(--surface-selected);
}
.organization-expand:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
</style>
