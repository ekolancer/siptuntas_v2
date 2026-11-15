<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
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
import Page from '@/components/sip-tuntas/Page.vue';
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
                label: 'Deskripsi situs',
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
                label: 'Enkripsi (tls atau ssl)',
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
                label: 'Wajibkan TOTP untuk pengguna',
                type: 'checkbox',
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
    fields: ['normal', 'urgent', 'critical'].flatMap((category, index) => [
        {
            key: `sla.${category}_name`,
            label: `Nama kategori ${index + 1}`,
            type: 'text',
        },
        {
            key: `sla.${category}_days`,
            label: `Batas akhir kategori ${index + 1} (hari)`,
            type: 'number',
        },
    ]),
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
              : event.key === 'ArrowRight'
                ? (index + 1) % (last + 1)
                : event.key === 'ArrowLeft'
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
</script>
<template>
    <Page
        class="platform-compact"
        title="Pengaturan aplikasi"
        description="Setiap perubahan konfigurasi tercatat dalam audit, sementara pengaturan rahasia tidak ditampilkan kembali."
    >
        <nav
            class="settings-tabs"
            role="tablist"
            aria-label="Bagian pengaturan aplikasi"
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
                    :size="16"
                    aria-hidden="true"
                />
                {{ group.name }}
                <span
                    v-if="group.form.isDirty"
                    class="settings-draft"
                    aria-label="Ada perubahan belum disimpan"
                    >•</span
                >
            </button>
        </nav>
        <section
            v-for="group in visibleGroups"
            v-show="activeTab === group.id"
            :id="group.id"
            :key="group.id"
            class="sip-tuntas-section workspace-config-section"
            role="tabpanel"
            :aria-labelledby="`${group.id}-tab`"
        >
            <form @submit.prevent="submitSettings(group)">
                <div
                    v-if="group.form.hasErrors"
                    class="sip-tuntas-notice danger"
                    role="alert"
                >
                    <strong>Periksa kembali isian pada bagian ini.</strong>
                    <ul>
                        <li
                            v-for="(error, key) in group.form.errors"
                            :key="key"
                        >
                            {{ error }}
                        </li>
                    </ul>
                </div>
                <header class="workspace-section-heading">
                    <component
                        :is="detailsFor(group.name)?.icon"
                        aria-hidden="true"
                    />
                    <div>
                        <h2>{{ group.name }}</h2>
                        <p>{{ detailsFor(group.name)?.description }}</p>
                    </div>
                </header>
                <p
                    v-if="group.permission === 'security_policy.manage'"
                    class="sip-tuntas-notice"
                >
                    Default kewajiban TOTP nonaktif. Saat diwajibkan, pengguna
                    yang belum aktif akan diminta menyelesaikan aktivasi pada
                    login berikutnya. Faktor yang sudah aktif tetap
                    dipertahankan saat kebijakan kembali opsional.
                </p>
                <div
                    class="sip-tuntas-form-grid"
                    :class="{
                        'palette-fields':
                            group.permission === 'settings.theme.manage',
                    }"
                >
                    <div
                        v-for="field in group.fields"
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
                        <template v-if="field.type === 'checkbox'"
                            ><label class="sip-tuntas-check" :for="field.key"
                                ><FormInput
                                    :id="field.key"
                                    v-model="group.form.settings[field.key]"
                                    type="checkbox"
                                />{{ field.label }}</label
                            ></template
                        ><template v-else
                            ><label :for="field.key">{{ field.label }}</label
                            ><FormTextarea
                                v-if="field.type === 'textarea'"
                                :id="field.key"
                                :value="
                                    String(group.form.settings[field.key] ?? '')
                                "
                                @input="
                                    group.form.settings[field.key] = (
                                        $event.target as HTMLTextAreaElement
                                    ).value
                                "
                            />
                            <div
                                v-else-if="field.type === 'color'"
                                class="palette-color-control"
                            >
                                <input
                                    :aria-label="'Pilih warna ' + field.label"
                                    type="color"
                                    :value="
                                        String(group.form.settings[field.key])
                                    "
                                    class="palette-color-picker"
                                    @input="
                                        group.form.settings[field.key] = (
                                            $event.target as HTMLInputElement
                                        ).value
                                    "
                                />
                                <FormInput
                                    :id="field.key"
                                    v-model="group.form.settings[field.key]"
                                    type="text"
                                    class="palette-color-hex"
                                    :aria-label="'Kode HEX ' + field.label"
                                    pattern="#[0-9a-fA-F]{6}"
                                    maxlength="7"
                                    required
                                    spellcheck="false"
                                    autocomplete="off"
                                />
                            </div>
                            <FormInput
                                v-else
                                :id="field.key"
                                v-model="group.form.settings[field.key]"
                                :type="field.type"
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
                    </div>
                </div>
                <div class="workspace-save settings-save">
                    <p v-if="group.form.recentlySuccessful" role="status">
                        {{ group.name }} berhasil disimpan.
                    </p>
                    <p v-else>
                        Hanya perubahan pada {{ group.name.toLowerCase() }} yang
                        akan disimpan.
                    </p>
                    <button
                        class="sip-tuntas-button"
                        :disabled="
                            group.form.processing ||
                            !group.form.isDirty ||
                            checkingConfirmation
                        "
                    >
                        <Save :size="16" class="mr-2" aria-hidden="true" />
                        {{
                            group.form.processing
                                ? 'Menyimpan…'
                                : 'Simpan ' + group.name
                        }}
                    </button>
                </div>
            </form>
            <section
                v-if="
                    group.permission === 'settings.smtp.manage' &&
                    can('settings.smtp.test')
                "
                class="settings-smtp-test"
            >
                <h2>Pengujian email SMTP</h2>
                <p class="sip-tuntas-muted mb-4">
                    Gunakan alamat penerima yang Anda setujui. Server SMTP
                    menerima pesan tidak berarti pesan telah masuk ke inbox.
                </p>
                <form
                    class="sip-tuntas-actions"
                    @submit.prevent="
                        withPasswordConfirmation(() =>
                            smtpTest.post('/pengaturan/aplikasi/uji-smtp', {
                                preserveScroll: true,
                            }),
                        )
                    "
                >
                    <div class="sip-tuntas-field min-w-0 flex-1">
                        <label for="test-recipient">Email penerima uji</label
                        ><FormInput
                            id="test-recipient"
                            v-model="smtpTest.recipient"
                            type="email"
                            required
                        />
                    </div>
                    <button
                        class="sip-tuntas-button secondary mt-6"
                        :disabled="smtpTest.processing || checkingConfirmation"
                    >
                        Kirim email uji
                    </button>
                </form>
                <p
                    v-for="(error, key) in smtpTest.errors"
                    :key="key"
                    role="alert"
                    class="mt-2 text-sm text-destructive"
                >
                    {{ error }}
                </p>
            </section>
        </section>
    </Page>
</template>

<style scoped>
.platform-compact :deep(.settings-tabs) { margin-bottom: 0.875rem; }
.platform-compact :deep(.settings-tabs > button) { padding-inline: 0.7rem; }
.platform-compact :deep(.workspace-section-heading) { margin-bottom: 0.75rem; }
.platform-compact :deep(.sip-tuntas-form-grid) { gap: 0.75rem; }
.platform-compact :deep(.workspace-save) { margin-top: 1rem; padding-top: 0.875rem; }
.platform-compact :deep(.settings-smtp-test) { margin-top: 1rem; padding-top: 0.875rem; }
</style>
