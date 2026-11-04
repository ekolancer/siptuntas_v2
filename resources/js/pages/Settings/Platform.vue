<script setup lang="ts">
import FormInput from '@/components/sip-tuntas/FormInput.vue';
import FormTextarea from '@/components/sip-tuntas/FormTextarea.vue';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    Building2,
    Palette,
    Mail,
    ShieldCheck,
    Database,
    Activity,
    Save,
} from '@lucide/vue';
import Page from '@/components/sip-tuntas/Page.vue';
import { useAccess } from '@/composables/useAccess';
const props = defineProps<{
    settings: Record<string, string | number | boolean | null>;
    smtp_password_configured?: boolean;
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
        name: 'Tema',
        permission: 'settings.theme.manage',
        fields: [
            {
                key: 'theme.primary_color',
                label: 'Warna utama (hex)',
                type: 'color',
            },
        ],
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
        name: 'Retensi dan monitoring',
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
    name: 'Pengaturan monitoring',
    permission: 'monitoring.manage',
    fields: [
        {
            key: 'monitoring.error_threshold',
            label: 'Ambang error monitoring',
            type: 'number',
        },
    ],
});
const visibleGroups = computed(() => groups.filter((g) => can(g.permission)));
const form = useForm({
    settings: Object.fromEntries(
        groups
            .filter((g) => can(g.permission))
            .flatMap((g) =>
                g.fields.map((f) => [
                    f.key,
                    f.type === 'password'
                        ? ''
                        : (props.settings[f.key] ??
                          (f.type === 'checkbox' ? false : '')),
                ]),
            ) as [string, string | number | boolean | null][],
    ),
    reason: '',
});
const smtpTest = useForm({ recipient: '' });
const groupDetails = [
    {
        icon: Building2,
        description: 'Identitas yang ditampilkan kepada pengguna aplikasi.',
    },
    {
        icon: Palette,
        description: 'Warna merek untuk tindakan utama di dalam aplikasi.',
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
];
function detailsFor(name: string) {
    return groupDetails[groups.findIndex((group) => group.name === name)];
}
</script>
<template>
    <Page
        title="Pengaturan aplikasi"
        description="Perubahan konfigurasi dicatat dalam audit. Pengaturan rahasia tidak ditampilkan kembali."
        :errors="form.errors"
    >
        <nav class="workspace-index" aria-label="Bagian pengaturan aplikasi">
            <a
                v-for="group in visibleGroups"
                :key="group.name"
                :href="'#config-' + groups.indexOf(group)"
                ><component
                    :is="detailsFor(group.name)?.icon"
                    :size="16"
                    aria-hidden="true"
                />{{ group.name }}</a
            >
        </nav>
        <form
            @submit.prevent="
                form.put('/pengaturan/aplikasi', {
                    preserveScroll: true,
                    onSuccess: () => {
                        if ('smtp.password' in form.settings)
                            form.settings['smtp.password'] = '';
                    },
                })
            "
        >
            <section
                v-for="group in visibleGroups"
                :key="group.name"
                :id="'config-' + groups.indexOf(group)"
                class="sip-tuntas-section workspace-config-section"
            >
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
                <div class="sip-tuntas-form-grid">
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
                                    v-model="form.settings[field.key]"
                                    type="checkbox"
                                />{{ field.label }}</label
                            ></template
                        ><template v-else
                            ><label :for="field.key">{{ field.label }}</label
                            ><FormTextarea
                                v-if="field.type === 'textarea'"
                                :id="field.key"
                                :value="String(form.settings[field.key] ?? '')"
                                @input="
                                    form.settings[field.key] = (
                                        $event.target as HTMLTextAreaElement
                                    ).value
                                "
                            />
                            <div
                                v-else-if="field.type === 'color'"
                                class="workspace-color"
                            >
                                <span
                                    :style="{
                                        backgroundColor: /^#[0-9a-f]{6}$/i.test(
                                            String(form.settings[field.key]),
                                        )
                                            ? String(form.settings[field.key])
                                            : 'transparent',
                                    }"
                                    aria-hidden="true"
                                />
                                <FormInput
                                    :id="field.key"
                                    v-model="form.settings[field.key]"
                                    type="text"
                                    pattern="#[0-9a-fA-F]{6}"
                                    maxlength="7"
                                    spellcheck="false"
                                    placeholder="#7627e8"
                                    aria-describedby="theme-color-hint"
                                />
                            </div>
                            <FormInput
                                v-else
                                :id="field.key"
                                v-model="form.settings[field.key]"
                                :type="field.type"
                                :autocomplete="
                                    field.type === 'password'
                                        ? 'new-password'
                                        : 'off'
                                "
                            />
                            <p
                                v-if="field.type === 'color'"
                                id="theme-color-hint"
                                class="sip-tuntas-muted"
                            >
                                Gunakan kode hex enam digit, misalnya #7627e8.
                            </p>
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
            </section>
            <section v-if="visibleGroups.length" class="sip-tuntas-section">
                <div class="sip-tuntas-field">
                    <label for="setting-reason"
                        >Alasan perubahan konfigurasi</label
                    ><FormTextarea
                        id="setting-reason"
                        v-model="form.reason"
                        required
                        maxlength="2000"
                    />
                </div>
                <div class="workspace-save">
                    <p>Perubahan disimpan bersama alasan untuk jejak audit.</p>
                    <button
                        class="sip-tuntas-button"
                        :disabled="form.processing"
                    >
                        <Save :size="16" class="mr-2" aria-hidden="true" />
                        {{
                            form.processing ? 'Menyimpan…' : 'Simpan pengaturan'
                        }}
                    </button>
                </div>
            </section>
        </form>
        <section v-if="can('settings.smtp.test')" class="sip-tuntas-section">
            <h2>Pengujian email SMTP</h2>
            <p class="sip-tuntas-muted mb-4">
                Gunakan alamat penerima yang Anda setujui. Server SMTP menerima
                pesan tidak berarti pesan telah masuk ke inbox.
            </p>
            <form
                class="sip-tuntas-actions"
                @submit.prevent="
                    smtpTest.post('/pengaturan/aplikasi/uji-smtp', {
                        preserveScroll: true,
                    })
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
                    :disabled="smtpTest.processing"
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
        </section></Page
    >
</template>
