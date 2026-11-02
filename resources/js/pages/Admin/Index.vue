<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FormSelect from '@/components/sip-tuntas/FormSelect.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { computed, ref } from 'vue';
import { router, useForm, useHttp } from '@inertiajs/vue3';
import Page from '@/components/sip-tuntas/Page.vue';
import FormField from '@/components/sip-tuntas/FormField.vue';
import ModalDialog from '@/components/sip-tuntas/ModalDialog.vue';
import DataTable from '@/components/sip-tuntas/DataTable.vue';
import ActionButton from '@/components/sip-tuntas/ActionButton.vue';
import Pagination from '@/components/sip-tuntas/Pagination.vue';
import { dateTime } from '@/composables/useAccess';
type Option = { value: string | number; label: string };
type Field = {
    name: string;
    label: string;
    type: string;
    required?: boolean;
    options?: Option[];
};
type Row = Record<string, unknown> & { id: number };
type Value = string | number | boolean | null | File;
const props = defineProps<{
    resource: string;
    title: string;
    fields: Field[];
    records: { data: Row[]; links: [] };
    options?: {
        roles?: { id: number; name: string }[];
        permissions?: { id: number; code: string; description?: string }[];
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
const search = ref(props.filters?.search ?? '');
const exportUrl = computed(() => {
    const query = new URLSearchParams(
        Object.fromEntries(
            Object.entries(props.filters ?? {}).filter(
                ([, value]) => value !== '',
            ),
        ),
    ).toString();
    const base = props.downloadCSV ?? props.baseUrl + '/export';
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
    if (activeAction.value === 'access') {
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
        action.post(`${props.baseUrl}/${id}/archive`, opts);
    else if (activeAction.value === 'permissions')
        action.put(`/administrasi/roles/${id}/permissions`, opts);
    else
        action.post(
            activeAction.value === 'access'
                ? `/administrasi/users/${id}/access`
                : activeAction.value === 'password'
                  ? `/administrasi/users/${id}/reset-password`
                  : `/administrasi/users/${id}/reset-totp`,
            opts,
        );
}
const actionTitles: Record<string, string> = {
    archive: 'Arsipkan data',
    permissions: 'Permission role',
    access: 'Penugasan akses tunggal',
    password: 'Reset password',
    totp: 'Reset TOTP',
};
</script>
<template>
    <Page
        :title="title"
        description="Kelola data sesuai permission dan cakupan penugasan Anda."
        :errors="form.errors"
        ><template #actions
            ><ActionButton
                variant="primary"
                v-if="permissions.create"
                @click="openEditor()"
            >
                Tambah data</ActionButton
            ><ActionButton
                variant="secondary"
                as-child
                v-if="downloadCSV || permissions.export"
                ><a :href="exportUrl">Ekspor CSV</a></ActionButton
            ></template
        >
        <section class="sip-tuntas-section">
            <form
                class="sip-tuntas-actions mb-5"
                @submit.prevent="
                    router.get(
                        baseUrl,
                        {
                            search,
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
                    label="Cari data"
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
                        v-for="key in Object.keys(auditFilters)"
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
                ><ActionButton variant="secondary" type="submit" class="mt-6"
                    >Cari</ActionButton
                >
            </form>
            <DataTable
                :caption="title"
                :column-count="displayColumns.length + 1"
                :empty="records.data.length === 0"
                empty-text="Belum ada data yang sesuai pencarian dan cakupan Anda."
                ><template #header>
                    <th
                        scope="col"
                        v-for="column in displayColumns"
                        :key="column.name"
                    >
                        {{ column.label }}
                    </th>
                    <th scope="col">Aksi</th>
                </template>
                <tr v-for="row in records.data" :key="row.id">
                    <td v-for="column in displayColumns" :key="column.name">
                        <span class="line-clamp-3">{{
                            display(row, column.name)
                        }}</span>
                    </td>
                    <td>
                        <div class="sip-tuntas-actions">
                            <ActionButton
                                variant="secondary"
                                @click="
                                    details = row;
                                    detailDialog?.showModal();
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
                                    '/konten/files/' +
                                    String(
                                        row.file_asset_id ??
                                            row.photo_asset_id ??
                                            row.certificate_asset_id,
                                    )
                                "
                                >Unduh lampiran</a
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
            :title="`${editing ? 'Ubah data' : 'Tambah data'} · ${title}`"
        >
            <form @submit.prevent="save">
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
                            :value="String(form[field.name] ?? '')"
                            :required="field.required"
                            @input="
                                form[field.name] = (
                                    $event.target as HTMLTextAreaElement
                                ).value
                            "
                        /><FormSelect
                            v-else-if="field.type === 'select'"
                            v-bind="controlAttrs"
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
                        class="wide"
                        required
                        :error="form.errors.reason"
                        v-slot="{ controlAttrs }"
                    >
                        <FormTextarea
                            v-bind="controlAttrs"
                            :value="String(form.reason ?? '')"
                            required
                            maxlength="2000"
                            @input="
                                form.reason = (
                                    $event.target as HTMLTextAreaElement
                                ).value
                            "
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
                <div class="sip-tuntas-actions mt-5">
                    <ActionButton
                        variant="primary"
                        type="submit"
                        :disabled="form.processing"
                    >
                        {{
                            form.processing ? 'Menyimpan…' : 'Simpan'
                        }}</ActionButton
                    ><ActionButton
                        variant="secondary"
                        type="button"
                        @click="editor?.close()"
                    >
                        Batal
                    </ActionButton>
                </div>
            </form>
        </ModalDialog>
        <ModalDialog
            ref="actionDialog"
            @close="clearConfirmation"
            :title="actionTitles[activeAction] ?? 'Tindakan'"
            :description="
                String(target?.name ?? target?.title ?? 'Data #' + target?.id)
            "
        >
            <form @submit.prevent="submitAction">
                <fieldset
                    v-if="activeAction === 'permissions'"
                    :aria-describedby="
                        action.errors.permissions
                            ? 'role-permissions-error'
                            : undefined
                    "
                >
                    <legend class="sip-tuntas-label">
                        Tindakan yang diizinkan
                    </legend>
                    <label
                        v-for="permission in options?.permissions ?? []"
                        :key="permission.id"
                        class="sip-tuntas-check"
                        ><FormInput
                            v-model="action.permissions"
                            type="checkbox"
                            :value="permission.id"
                        /><span
                            >{{ permission.code
                            }}<small
                                v-if="permission.description"
                                class="sip-tuntas-muted block"
                                >{{ permission.description }}</small
                            ></span
                        ></label
                    >
                    <p
                        v-if="action.errors.permissions"
                        id="role-permissions-error"
                        class="text-sm font-medium"
                    >
                        {{ action.errors.permissions }}
                    </p>
                </fieldset>
                <div
                    v-if="activeAction === 'access'"
                    class="sip-tuntas-form-grid"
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
                    <p class="sip-tuntas-notice wide">
                        Konfirmasikan password akun Anda untuk menyimpan akses
                        pengguna ini. Penugasan baru menggantikan satu penugasan
                        aktif sebelumnya. Server memvalidasi tingkat dan
                        klasifikasi unit.
                    </p>
                </div>
                <div
                    v-if="activeAction === 'password'"
                    class="sip-tuntas-form-grid"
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
                <p
                    v-if="activeAction === 'totp'"
                    class="sip-tuntas-notice danger"
                >
                    Pastikan identitas pengguna sudah diverifikasi. Faktor aktif
                    akan direset dan pengguna wajib mendaftar ulang jika
                    kebijakan TOTP wajib berlaku.
                </p>
                <p
                    v-if="activeAction === 'archive'"
                    class="sip-tuntas-notice danger"
                >
                    Data akan diarsipkan sesuai aturan riwayat. Tindakan ini
                    tidak menghapus audit yang sudah tercatat.
                </p>
                <FormField
                    id="action-reason"
                    label="Alasan tindakan"
                    class="mt-4"
                    required
                    :error="action.errors.reason"
                    v-slot="{ controlAttrs }"
                >
                    <FormTextarea
                        v-bind="controlAttrs"
                        v-model="action.reason"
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
                <div class="sip-tuntas-actions mt-5">
                    <ActionButton
                        variant="primary"
                        type="submit"
                        :disabled="action.processing || confirmation.processing"
                    >
                        Konfirmasi</ActionButton
                    ><ActionButton
                        variant="secondary"
                        type="button"
                        @click="actionDialog?.close()"
                    >
                        Batal
                    </ActionButton>
                </div>
            </form>
        </ModalDialog>
        <ModalDialog ref="detailDialog" :title="`Detail ${title}`">
            <dl class="space-y-4">
                <template v-for="(value, key) in details" :key="key"
                    ><div>
                        <dt class="sip-tuntas-label">
                            {{
                                labels[key] ?? String(key).replaceAll('_', ' ')
                            }}
                        </dt>
                        <dd
                            class="mt-1 text-sm break-words whitespace-pre-wrap"
                        >
                            {{
                                typeof value === 'object'
                                    ? JSON.stringify(value, null, 2)
                                    : (value ?? 'Belum tersedia')
                            }}
                        </dd>
                    </div></template
                >
            </dl>
            <ActionButton
                variant="secondary"
                class="mt-5"
                @click="detailDialog?.close()"
            >
                Tutup
            </ActionButton>
        </ModalDialog>
    </Page>
</template>
