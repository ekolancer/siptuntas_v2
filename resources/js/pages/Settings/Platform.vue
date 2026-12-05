<script setup lang="ts">
import ValidationSummary from '@/components/shared/ValidationSummary.vue';
import FormSelect from '@/components/shared/FormSelect.vue';
import FormInput from '@/components/shared/FormInput.vue';
import FormTextarea from '@/components/shared/FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref } from 'vue';
import { applyGlobalPalette } from '@/lib/globalPalette';
import {
    Building2,
    Palette,
    Mail,
    ShieldCheck,
    Database,
    Activity,
    Clock,
    Save,
} from '@lucide/vue';
import Page from '@/components/shared/Page.vue';
import { useAccess } from '@/composables/useAccess';
import { usePasswordConfirmation } from '@/composables/usePasswordConfirmation';
const props = defineProps<{
    settings: Record<string, string | number | boolean | null>;
    smtp_password_configured?: boolean;
    paletteFields: {
        key: string;
        token: string;
        label: string;
        type: string;
    }[];
}>();
const { can } = useAccess();
const groups = [
    {
        name: 'Identitas situs',
        permission: 'settings.site.manage',
        fields: [
            { key: 'site.name', label: 'Nama aplikasi', type: 'text' },
            {
                key: 'site.description',
                label: 'Deskripsi aplikasi',
                type: 'textarea',
            },
        ],
    },
    {
        name: 'Palette global',
        permission: 'settings.theme.manage',
        fields: props.paletteFields,
    },
    {
        name: 'SMTP',
        permission: 'settings.smtp.manage',
        fields: [
            { key: 'smtp.host', label: 'Host SMTP', type: 'text' },
            { key: 'smtp.port', label: 'Port SMTP', type: 'number' },
            { key: 'smtp.username', label: 'Username SMTP', type: 'text' },
            { key: 'smtp.password', label: 'Password SMTP', type: 'password' },
            {
                key: 'smtp.encryption',
                label: 'Enkripsi koneksi',
                type: 'text',
            },
            {
                key: 'smtp.from_address',
                label: 'Alamat pengirim',
                type: 'email',
            },
            { key: 'smtp.from_name', label: 'Nama pengirim', type: 'text' },
        ],
    },
    {
        name: 'Keamanan akun',
        permission: 'security_policy.manage',
        fields: [
            {
                key: 'security.totp_required',
                label: 'Wajibkan verifikasi dua langkah',
                type: 'checkbox',
            },
            {
                key: 'security.login_max_attempts',
                label: 'Jumlah percobaan login',
                type: 'number',
            },
            {
                key: 'security.login_window_minutes',
                label: 'Periode pembatasan (menit)',
                type: 'number',
            },
            {
                key: 'security.session_idle_minutes',
                label: 'Durasi sesi tidak aktif (menit)',
                type: 'number',
            },
        ],
    },
    {
        name: 'Retensi log',
        permission: 'log_retention.manage',
        fields: [
            {
                key: 'retention.audit_days',
                label: 'Retensi audit (hari)',
                type: 'number',
            },
            {
                key: 'retention.system_days',
                label: 'Retensi log operasional (hari)',
                type: 'number',
            },
        ],
    },
];
groups.push({
    name: 'Monitoring',
    permission: 'monitoring.manage',
    fields: [
        {
            key: 'monitoring.error_threshold',
            label: 'Ambang error monitoring',
            type: 'number',
        },
    ],
});
groups.push({
    name: 'SLA umur saran',
    permission: 'settings.site.manage',
    fields: [
        {
            key: 'sla.reminder_enabled',
            label: 'Tampilkan popup pengingat SLA',
            type: 'checkbox',
        },
        ...['normal', 'urgent', 'critical'].flatMap((category) => [
            {
                key: `sla.${category}_name`,
                label: 'Nama kategori',
                type: 'text',
            },
            {
                key: `sla.${category}_days`,
                label: 'Batas umur saran (hari)',
                type: 'number',
            },
        ]),
    ],
});
type SettingsData = {
    settings: Record<string, string | number | boolean | null>;
};
const sections = groups.map((group, index) => ({
    ...group,
    id: `config-${index}`,
    form: useForm<SettingsData>({
        settings: Object.fromEntries(
            group.fields.map((field) => [
                field.key,
                field.type === 'password'
                    ? ''
                    : (props.settings[field.key] ??
                      (field.type === 'checkbox' ? false : '')),
            ]),
        ),
    }),
}));
type SettingsSection = (typeof sections)[number];
const visibleGroups = computed(() =>
    sections.filter((group) => can(group.permission)),
);
const activeTab = ref(visibleGroups.value[0]?.id);
onMounted(() => {
    const savedTab = visibleGroups.value.find(
        (group) => group.id === window.location.hash.slice(1),
    );
    if (savedTab) activeTab.value = savedTab.id;
});
function selectTab(id: string) {
    activeTab.value = id;
    window.history.replaceState(window.history.state, '', `#${id}`);
}
async function moveTab(event: KeyboardEvent, index: number) {
    const last = visibleGroups.value.length - 1;
    const target =
        event.key === 'Home'
            ? 0
            : event.key === 'End'
              ? last
              : event.key === 'ArrowRight' || event.key === 'ArrowDown'
                ? (index + 1) % (last + 1)
                : event.key === 'ArrowLeft' || event.key === 'ArrowUp'
                  ? (index + last) % (last + 1)
                  : null;
    if (target === null) return;
    event.preventDefault();
    const id = visibleGroups.value[target].id;
    selectTab(id);
    await nextTick();
    document.getElementById(`${id}-tab`)?.focus();
}
const { run: withPasswordConfirmation, busy: checkingConfirmation } =
    usePasswordConfirmation();
function submitSettings(group: SettingsSection) {
    if (!group.form.isDirty || group.form.processing) return;
    void withPasswordConfirmation(() => {
        group.form
            .transform((data) => ({
                settings: Object.fromEntries(
                    Object.entries(data.settings).filter(
                        ([key, value]) =>
                            !key.startsWith('theme.') ||
                            value !== props.settings[key],
                    ),
                ),
            }))
            .put('/pengaturan/aplikasi', {
                preserveScroll: true,
                onSuccess: () => {
                    for (const field of group.fields) {
                        group.form.settings[field.key] =
                            field.type === 'password'
                                ? ''
                                : props.settings[field.key];
                    }
                    group.form.defaults();
                    selectTab(group.id);
                    if (group.permission === 'settings.theme.manage')
                        applyGlobalPalette(props.paletteFields, props.settings);
                },
            });
    });
}
const smtpTest = useForm({ recipient: '' });
const groupDetails = [
    {
        icon: Building2,
        description: 'Identitas yang ditampilkan kepada pengguna aplikasi.',
    },
    {
        icon: Palette,
        description:
            'Warna dasar untuk seluruh aplikasi. Perubahan langsung diterapkan setelah disimpan; pengguna lain menerimanya saat memuat halaman.',
    },
    {
        icon: Mail,
        description: 'Koneksi server dan identitas pengirim email aplikasi.',
    },
    {
        icon: ShieldCheck,
        description: 'Kebijakan autentikasi yang berlaku untuk pengguna.',
    },
    {
        icon: Database,
        description: 'Jangka penyimpanan catatan audit dan log operasional.',
    },
    {
        icon: Activity,
        description: 'Ambang kejadian error untuk pemantauan sistem.',
    },
    {
        icon: Clock,
        description:
            'Hari pembuatan saran dihitung sebagai hari pertama. Setiap kategori dimulai setelah batas kategori sebelumnya. Saran di atas batas terakhir masuk Lewat SLA.',
    },
];
function detailsFor(name: string) {
    return groupDetails[groups.findIndex((group) => group.name === name)];
}
const navigationHints = [
    'Nama dan deskripsi',
    'Warna seluruh aplikasi',
    'Koneksi dan pengujian email',
    'TOTP, batas login, dan sesi',
    'Penyimpanan catatan',
    'Pemantauan error',
    'Kategori dan pengingat',
];
const sectionNames = [
    'Identitas Aplikasi',
    'Warna Tema',
    'Layanan Email',
    'Keamanan Akun',
    'Retensi Log',
    'Monitoring',
    'Waktu Penyelesaian Saran',
];
function sectionTitle(group: SettingsSection) {
    return sectionNames[sections.indexOf(group)];
}
function navigationHint(group: SettingsSection) {
    return navigationHints[sections.indexOf(group)];
}
function fieldGroups(group: SettingsSection): {
    title: string;
    description?: string;
    note?: string;
    fields: SettingsSection['fields'];
}[] {
    if (group.permission === 'security_policy.manage')
        return [
            {
                title: 'Verifikasi dua langkah (TOTP)',
                description:
                    'Tambahkan kode dari aplikasi autentikator saat pengguna masuk.',
                note: 'Menonaktifkan kewajiban ini tidak menghapus TOTP yang sudah diaktifkan pengguna.',
                fields: group.fields.filter(
                    (field) => field.key === 'security.totp_required',
                ),
            },
            {
                title: 'Batas percobaan login',
                description:
                    'Tentukan jumlah percobaan yang diizinkan dalam satu periode. Saat batas tercapai, pengguna harus menunggu sebelum mencoba lagi.',
                fields: group.fields.filter((field) =>
                    field.key.startsWith('security.login_'),
                ),
            },
            {
                title: 'Sesi login',
                description:
                    'Tentukan berapa lama pengguna boleh tidak mengirim aktivitas sebelum harus masuk kembali.',
                note: 'Menurunkan durasi dapat mengakhiri sesi pengguna pada aktivitas berikutnya. Fitur Ingat saya dinonaktifkan agar pengguna wajib masuk kembali setelah sesi berakhir.',
                fields: group.fields.filter(
                    (field) => field.key === 'security.session_idle_minutes',
                ),
            },
        ];
    if (group.permission === 'settings.smtp.manage')
        return [
            {
                title: 'Koneksi server',
                fields: group.fields.filter(
                    (f) => !f.key.startsWith('smtp.from_'),
                ),
            },
            {
                title: 'Identitas pengirim',
                fields: group.fields.filter((f) =>
                    f.key.startsWith('smtp.from_'),
                ),
            },
        ];
    if (group.name === 'SLA umur saran')
        return [
            {
                title: 'Pengingat',
                fields: group.fields.filter((f) => f.type === 'checkbox'),
            },
            ...['normal', 'urgent', 'critical'].map((category, index) => ({
                title: ['Normal', 'Segera', 'Kritis'][index],
                fields: group.fields.filter((f) =>
                    f.key.startsWith(`sla.${category}_`),
                ),
            })),
        ];
    return [{ title: '', fields: group.fields }];
}
const fieldHints: Record<string, string> = {
    'site.name': 'Ditampilkan sebagai nama aplikasi di sidebar.',
    'site.description':
        'Ditampilkan pada topbar, setelah tombol buka/tutup sidebar.',
    'smtp.host':
        'Alamat server dari penyedia email, misalnya smtp.example.com.',
    'smtp.port':
        'Gunakan port yang ditentukan penyedia, biasanya 587 untuk TLS atau 465 untuk SSL.',
    'smtp.from_address': 'Alamat email yang digunakan sebagai pengirim.',
    'smtp.from_name': 'Nama pengirim yang dilihat penerima email.',
    'security.totp_required':
        'Berlaku saat login berikutnya. Pengguna yang belum menyiapkan TOTP akan diminta mengaktifkannya.',
    'security.login_max_attempts':
        '1–20 percobaan per email atau username dan alamat IP. Login berhasil maupun gagal ikut dihitung.',
    'security.login_window_minutes':
        '1–60 menit, dihitung sejak percobaan pertama. Setelah periode berakhir, pengguna dapat mencoba lagi.',
    'security.session_idle_minutes':
        '5–480 menit tanpa permintaan ke aplikasi. Memuat notifikasi secara otomatis tidak memperpanjang sesi; mengetik saja juga tidak memperpanjang sesi.',
    'sla.reminder_enabled':
        'Menampilkan pengingat untuk saran kritis atau lewat batas waktu saat pengguna membuka aplikasi.',
    'retention.audit_days':
        'Lama penyimpanan catatan audit. Rentang 30–3.650 hari.',
    'retention.system_days':
        'Lama penyimpanan log operasional. Rentang 7–3.650 hari.',
    'monitoring.error_threshold':
        'Jumlah error yang menjadi ambang pemantauan sistem. Rentang 1–100.000.',
};
function resetSection(group: SettingsSection) {
    group.form.reset();
    group.form.clearErrors();
}
</script>
<template>
    <Page
        class="platform-compact"
        title="Pengaturan aplikasi"
        description="Pilih bagian, ubah pengaturannya, lalu simpan perubahan pada bagian tersebut."
    >
        <div class="config-layout">
            <nav
                class="config-navigation"
                role="tablist"
                aria-label="Kategori pengaturan aplikasi"
            >
                <button
                    v-for="(group, index) in visibleGroups"
                    :id="`${group.id}-tab`"
                    :key="group.id"
                    role="tab"
                    type="button"
                    :aria-selected="activeTab === group.id"
                    :aria-controls="group.id"
                    :tabindex="activeTab === group.id ? 0 : -1"
                    @click="selectTab(group.id)"
                    @keydown="moveTab($event, index)"
                >
                    <component
                        :is="detailsFor(group.name)?.icon"
                        :size="18"
                        aria-hidden="true"
                    />
                    <span class="config-navigation-copy"
                        ><strong>{{ sectionTitle(group) }}</strong
                        ><small>{{ navigationHint(group) }}</small></span
                    >
                    <span
                        v-if="group.form.isDirty"
                        class="config-draft-dot"
                        aria-label="Ada perubahan belum disimpan"
                    />
                </button>
                <p class="config-navigation-note">
                    Perubahan disimpan per bagian dan tercatat dalam audit.
                </p>
            </nav>
            <div class="config-panels">
                <section
                    v-for="group in visibleGroups"
                    v-show="activeTab === group.id"
                    :id="group.id"
                    :key="group.id"
                    class="config-panel"
                    role="tabpanel"
                    :aria-labelledby="`${group.id}-tab`"
                >
                    <header class="config-panel-heading">
                        <span class="config-section-icon"
                            ><component
                                :is="detailsFor(group.name)?.icon"
                                :size="20"
                                aria-hidden="true"
                        /></span>
                        <div>
                            <h2>{{ sectionTitle(group) }}</h2>
                            <p>{{ detailsFor(group.name)?.description }}</p>
                        </div>
                    </header>
                    <form
                        class="config-form"
                        :aria-busy="group.form.processing"
                        @submit.prevent="submitSettings(group)"
                    >
                        <ValidationSummary :errors="group.form.errors" />
                        <fieldset
                            :disabled="
                                group.form.processing || checkingConfirmation
                            "
                            class="config-fields"
                        >
                            <legend class="sr-only">
                                {{ sectionTitle(group) }}
                            </legend>
                            <div
                                v-for="(fieldGroup, groupIndex) in fieldGroups(
                                    group,
                                )"
                                :key="groupIndex"
                                class="config-field-group"
                                role="group"
                                :aria-labelledby="
                                    fieldGroup.title
                                        ? `${group.id}-fields-${groupIndex}`
                                        : undefined
                                "
                            >
                                <h3
                                    v-if="fieldGroup.title"
                                    :id="`${group.id}-fields-${groupIndex}`"
                                >
                                    {{ fieldGroup.title }}
                                </h3>
                                <p
                                    v-if="fieldGroup.description"
                                    class="config-group-description"
                                >
                                    {{ fieldGroup.description }}
                                </p>
                                <div
                                    class="sip-tuntas-form-grid"
                                    :class="{
                                        'palette-fields':
                                            group.permission ===
                                            'settings.theme.manage',
                                    }"
                                >
                                    <div
                                        v-for="field in fieldGroup.fields"
                                        :key="field.key"
                                        :class="[
                                            'sip-tuntas-field',
                                            {
                                                wide:
                                                    field.type === 'textarea' ||
                                                    field.type === 'checkbox',
                                            },
                                        ]"
                                    >
                                        <template
                                            v-if="field.type === 'checkbox'"
                                        >
                                            <div class="config-switch-row">
                                                <label :for="field.key">{{
                                                    field.label
                                                }}</label>
                                                <button
                                                    :id="field.key"
                                                    type="button"
                                                    role="switch"
                                                    class="config-switch"
                                                    :aria-checked="
                                                        Boolean(
                                                            group.form.settings[
                                                                field.key
                                                            ],
                                                        )
                                                    "
                                                    :aria-describedby="
                                                        fieldHints[field.key]
                                                            ? field.key +
                                                              '-help'
                                                            : undefined
                                                    "
                                                    :disabled="
                                                        group.form.processing ||
                                                        checkingConfirmation
                                                    "
                                                    @click="
                                                        group.form.settings[
                                                            field.key
                                                        ] =
                                                            !group.form
                                                                .settings[
                                                                field.key
                                                            ]
                                                    "
                                                >
                                                    <span aria-hidden="true" />
                                                </button>
                                            </div> </template
                                        ><template v-else
                                            ><label :for="field.key">{{
                                                field.label
                                            }}</label
                                            ><FormTextarea
                                                v-if="field.type === 'textarea'"
                                                :id="field.key"
                                                v-model="
                                                    group.form.settings[
                                                        field.key
                                                    ]
                                                "
                                            />
                                            <div
                                                v-else-if="
                                                    field.type === 'color'
                                                "
                                                class="palette-color-control"
                                            >
                                                <input
                                                    :aria-label="
                                                        'Pilih warna ' +
                                                        field.label
                                                    "
                                                    type="color"
                                                    :value="
                                                        String(
                                                            group.form.settings[
                                                                field.key
                                                            ],
                                                        )
                                                    "
                                                    class="palette-color-picker"
                                                    @input="
                                                        group.form.settings[
                                                            field.key
                                                        ] = (
                                                            $event.target as HTMLInputElement
                                                        ).value
                                                    "
                                                />
                                                <FormInput
                                                    :id="field.key"
                                                    v-model="
                                                        group.form.settings[
                                                            field.key
                                                        ]
                                                    "
                                                    type="text"
                                                    class="palette-color-hex"
                                                    :aria-label="
                                                        'Kode HEX ' +
                                                        field.label
                                                    "
                                                    pattern="#[0-9a-fA-F]{6}"
                                                    maxlength="7"
                                                    required
                                                    spellcheck="false"
                                                    autocomplete="off"
                                                />
                                            </div>
                                            <FormSelect
                                                v-else-if="
                                                    field.key ===
                                                    'smtp.encryption'
                                                "
                                                :id="field.key"
                                                v-model="
                                                    group.form.settings[
                                                        field.key
                                                    ]
                                                "
                                            >
                                                <option value="tls">TLS</option>
                                                <option value="ssl">SSL</option>
                                                <option value="none">
                                                    Tanpa enkripsi
                                                </option>
                                            </FormSelect>
                                            <FormInput
                                                v-else
                                                :id="field.key"
                                                v-model="
                                                    group.form.settings[
                                                        field.key
                                                    ]
                                                "
                                                :type="field.type"
                                                :min="
                                                    field.key ===
                                                    'security.session_idle_minutes'
                                                        ? 5
                                                        : field.key.startsWith(
                                                                'security.login_',
                                                            )
                                                          ? 1
                                                          : undefined
                                                "
                                                :max="
                                                    field.key ===
                                                    'security.session_idle_minutes'
                                                        ? 480
                                                        : field.key ===
                                                            'security.login_max_attempts'
                                                          ? 20
                                                          : field.key ===
                                                              'security.login_window_minutes'
                                                            ? 60
                                                            : undefined
                                                "
                                                :step="
                                                    field.type === 'number'
                                                        ? 1
                                                        : undefined
                                                "
                                                :aria-describedby="
                                                    fieldHints[field.key]
                                                        ? field.key + '-help'
                                                        : undefined
                                                "
                                                :autocomplete="
                                                    field.type === 'password'
                                                        ? 'new-password'
                                                        : 'off'
                                                "
                                            />
                                            <p
                                                v-if="field.type === 'password'"
                                                class="sip-tuntas-muted"
                                            >
                                                {{
                                                    smtp_password_configured
                                                        ? 'Password sudah dikonfigurasi. Kosongkan untuk mempertahankan nilai saat ini.'
                                                        : 'Password SMTP belum dikonfigurasi.'
                                                }}
                                            </p></template
                                        >
                                        <p
                                            v-if="fieldHints[field.key]"
                                            :id="field.key + '-help'"
                                            class="config-field-help"
                                        >
                                            {{ fieldHints[field.key] }}
                                        </p>
                                    </div>
                                </div>
                                <p
                                    v-if="fieldGroup.note"
                                    class="config-group-note"
                                >
                                    {{ fieldGroup.note }}
                                </p>
                            </div>
                        </fieldset>
                        <p
                            v-if="group.permission === 'security_policy.manage'"
                            class="config-field-help"
                        >
                            Simpan perubahan untuk menerapkan ketiga kebijakan.
                            Batas percobaan login dan durasi sesi berlaku pada
                            permintaan berikutnya; kewajiban TOTP berlaku saat
                            login berikutnya.
                        </p>
                        <footer class="config-save-bar">
                            <div
                                class="config-save-status"
                                role="status"
                                aria-live="polite"
                            >
                                <strong>{{
                                    group.form.recentlySuccessful
                                        ? 'Perubahan berhasil disimpan'
                                        : group.form.isDirty
                                          ? 'Ada perubahan belum disimpan'
                                          : 'Belum ada perubahan'
                                }}</strong>
                                <p>
                                    Hanya pengaturan di bagian ini yang
                                    disimpan.
                                </p>
                            </div>
                            <div class="config-save-actions">
                                <button
                                    type="button"
                                    class="sip-tuntas-button secondary"
                                    :disabled="
                                        !group.form.isDirty ||
                                        group.form.processing ||
                                        checkingConfirmation
                                    "
                                    @click="resetSection(group)"
                                >
                                    Batalkan perubahan
                                </button>
                                <button
                                    type="submit"
                                    class="sip-tuntas-button"
                                    :disabled="
                                        !group.form.isDirty ||
                                        group.form.processing ||
                                        checkingConfirmation
                                    "
                                >
                                    <Save :size="16" aria-hidden="true" />{{
                                        group.form.processing
                                            ? 'Menyimpan…'
                                            : checkingConfirmation
                                              ? 'Memeriksa akses…'
                                              : 'Simpan perubahan'
                                    }}
                                </button>
                            </div>
                        </footer>
                    </form>
                    <section
                        v-if="
                            group.permission === 'settings.smtp.manage' &&
                            can('settings.smtp.test')
                        "
                        class="settings-smtp-test config-email-test"
                    >
                        <h2>Uji Pengiriman Email</h2>
                        <p class="sip-tuntas-muted mb-4">
                            Simpan koneksi SMTP terlebih dahulu, lalu kirim
                            email uji ke alamat yang Anda pilih. Penerimaan oleh
                            server belum memastikan email masuk ke inbox.
                        </p>
                        <form
                            class="config-email-test-form"
                            @submit.prevent="
                                withPasswordConfirmation(() =>
                                    smtpTest.post(
                                        '/pengaturan/aplikasi/uji-smtp',
                                        {
                                            preserveScroll: true,
                                        },
                                    ),
                                )
                            "
                        >
                            <div class="sip-tuntas-field min-w-0 flex-1">
                                <label for="test-recipient"
                                    >Email penerima uji</label
                                ><FormInput
                                    id="test-recipient"
                                    v-model="smtpTest.recipient"
                                    type="email"
                                    required
                                />
                            </div>
                            <button
                                class="sip-tuntas-button secondary"
                                :disabled="
                                    smtpTest.processing || checkingConfirmation
                                "
                            >
                                Kirim email uji
                            </button>
                        </form>
                        <ValidationSummary :errors="smtpTest.errors" />
                    </section>
                </section>
                <p v-if="!visibleGroups.length" class="sip-tuntas-notice">
                    Anda belum memiliki akses untuk mengubah pengaturan
                    aplikasi.
                </p>
            </div>
        </div>
    </Page>
</template>

<style scoped>
.config-layout {
    display: grid;
    grid-template-columns: 15rem minmax(0, 1fr);
    align-items: start;
    gap: 1.25rem;
}
.config-navigation {
    display: grid;
    gap: 0.375rem;
    position: sticky;
    top: 1rem;
    min-width: 0;
}
.config-navigation > button {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    min-height: 3.5rem;
    padding: 0.75rem;
    border: 1px solid transparent;
    border-radius: 0.75rem;
    text-align: left;
    color: var(--muted-foreground);
    transition:
        background-color 140ms ease,
        color 140ms ease;
}
.config-navigation > button > svg {
    flex-shrink: 0;
}
.config-navigation > button:hover {
    background: var(--surface-subtle);
    color: var(--foreground);
}
.config-navigation > button[aria-selected='true'] {
    background: var(--surface-selected);
    border-color: var(--border-accent);
    color: var(--link);
}
.config-navigation > button:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
.config-navigation-copy {
    min-width: 0;
    flex: 1;
}
.config-navigation-copy strong {
    display: block;
    font-size: 0.8125rem;
    font-weight: 650;
    line-height: 1.4;
}
.config-navigation-copy small {
    display: block;
    margin-top: 0.125rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
    line-height: 1.4;
}
.config-draft-dot {
    width: 0.375rem;
    height: 0.375rem;
    border-radius: 50%;
    background: var(--brand-accent);
    flex-shrink: 0;
}
.config-navigation-note {
    padding: 0.75rem;
    font-size: 0.75rem;
    color: var(--muted-foreground);
    line-height: 1.6;
}
.config-panels,
.config-panel {
    min-width: 0;
}
.config-panel {
    border: 1px solid var(--border);
    border-radius: 1rem;
    background: var(--card);
    overflow: clip;
}
.config-panel-heading {
    display: flex;
    gap: 0.75rem;
    align-items: start;
    padding: 1.25rem;
    border-bottom: 1px solid var(--border-subtle);
}
.config-panel-heading h2 {
    font-size: 0.875rem;
    font-weight: 700;
    line-height: 1.4;
}
.config-panel-heading p {
    margin-top: 0.375rem;
    font-size: 0.8125rem;
    line-height: 1.6;
    color: var(--muted-foreground);
    max-width: 70ch;
}
.config-section-icon {
    display: grid;
    place-items: center;
    width: 2.5rem;
    height: 2.5rem;
    flex-shrink: 0;
    border-radius: 0.75rem;
    background: var(--surface-selected);
    color: var(--link);
}
.config-form {
    padding: 1.25rem;
}
.config-fields {
    display: grid;
    gap: 1.5rem;
    min-width: 0;
}
.config-field-group {
    min-width: 0;
}
.config-field-group + .config-field-group {
    padding-top: 1.25rem;
    border-top: 1px solid var(--border-subtle);
}
.config-field-group h3 {
    font-size: 0.8125rem;
    font-weight: 650;
    margin-bottom: 0.875rem;
}
.config-group-description {
    max-width: 65ch;
    margin-top: -0.375rem;
    margin-bottom: 1.25rem;
    color: var(--muted-foreground);
    font-size: 0.8125rem;
    line-height: 1.6;
}
.config-group-note {
    max-width: 75ch;
    margin-top: 0.875rem;
    color: var(--muted-foreground);
    font-size: 0.75rem;
    line-height: 1.6;
}
.config-field-group .sip-tuntas-form-grid {
    gap: 1rem;
}
.config-field-help {
    font-size: 0.75rem;
    color: var(--muted-foreground);
    line-height: 1.6;
}
.config-form > .config-field-help {
    margin-top: 0.75rem;
}
.config-save-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-top: 1.5rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
}
.config-save-status strong {
    font-size: 0.75rem;
    font-weight: 600;
}
.config-save-status p {
    font-size: 0.75rem;
    margin-top: 0.25rem;
    color: var(--muted-foreground);
}
.config-save-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}
.config-save-actions .sip-tuntas-button {
    gap: 0.5rem;
}
.config-email-test {
    margin: 0 1.25rem 1.25rem;
    padding-top: 1.25rem;
    border-top: 1px solid var(--border);
}
.config-email-test h2 {
    font-size: 0.875rem;
    font-weight: 650;
    margin-bottom: 0.375rem;
}
.config-email-test-form {
    display: flex;
    align-items: end;
    gap: 0.75rem;
}
.config-email-test-form > button {
    flex-shrink: 0;
}

.config-switch-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}
.config-switch-row > label {
    cursor: pointer;
}
.config-switch {
    display: flex;
    align-items: center;
    flex-shrink: 0;
    width: 3.25rem;
    min-height: 2.75rem;
    position: relative;
    border: 0;
    padding: 0 0.25rem;
    border-radius: 1rem;
}
.config-switch::before {
    content: '';
    position: absolute;
    inset: 0.5rem 0;
    border-radius: 1rem;
    background: var(--muted);
    border: 1px solid var(--input);
}
.config-switch[aria-checked='true']::before {
    background: var(--primary);
    border-color: var(--primary);
}
.config-switch > span {
    position: relative;
    width: 1.25rem;
    height: 1.25rem;
    border-radius: 50%;
    background: var(--foreground);
    transition: transform 150ms ease;
}
.config-switch[aria-checked='true'] > span {
    transform: translateX(1.5rem);
    background: var(--primary-foreground);
}
.config-switch:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}

@media (max-width: 1100px) {
    .config-layout {
        grid-template-columns: minmax(0, 1fr);
        gap: 1rem;
    }
    .config-navigation {
        display: flex;
        position: static;
        overflow-x: auto;
        padding: 0.25rem 0.25rem 0.75rem;
        scrollbar-width: thin;
        scrollbar-color: var(--input) transparent;
    }
    .config-navigation > button {
        flex-shrink: 0;
        min-height: 2.75rem;
        padding: 0.625rem 0.75rem;
    }
    .config-navigation-copy small,
    .config-navigation-note {
        display: none;
    }
}
@media (max-width: 639px) {
    .config-panel-heading,
    .config-form {
        padding: 1rem;
    }
    .config-field-group .sip-tuntas-form-grid {
        grid-template-columns: minmax(0, 1fr);
    }
    .config-save-bar,
    .config-save-actions {
        align-items: stretch;
        flex-direction: column;
    }
    .config-save-actions > button {
        justify-content: center;
        width: 100%;
        min-height: 2.75rem;
    }
    .config-email-test {
        margin-inline: 1rem;
    }
    .config-email-test-form {
        flex-direction: column;
        align-items: stretch;
    }
}
@media (prefers-reduced-motion: reduce) {
    .config-navigation > button,
    .config-switch > span {
        transition: none;
    }
}
</style>
