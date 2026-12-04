<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ArrowLeft, CircleCheck, Mail } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Lupa password?',
        description:
            'Masukkan email akun Anda untuk menerima tautan pemulihan password.',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Lupa password" />

    <div v-if="status" class="fp-status" role="status">
        <CircleCheck class="fp-status-icon" aria-hidden="true" />
        <p>{{ status }}</p>
    </div>

    <div class="fp-stack">
        <Form v-bind="email.form()" v-slot="{ errors, processing }">
            <div class="fp-field">
                <Label for="email">Alamat email</Label>
                <div class="fp-control" :class="{ 'is-error': errors.email }">
                    <Mail class="fp-icon" aria-hidden="true" />
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        autocomplete="off"
                        v-focus
                        placeholder="email@example.com"
                        :aria-invalid="!!errors.email"
                    />
                </div>
                <InputError :message="errors.email" />
            </div>

            <div class="fp-actions">
                <Button
                    class="fp-submit w-full"
                    :disabled="processing"
                    data-test="email-password-reset-link-button"
                >
                    <Spinner v-if="processing" />
                    {{ processing ? 'Mengirim…' : 'Kirim tautan pemulihan' }}
                </Button>
            </div>
        </Form>

        <div class="fp-back">
            <span>Sudah ingat password?</span>
            <TextLink :href="login()" class="fp-back-link">
                <ArrowLeft class="fp-back-icon" aria-hidden="true" />
                Kembali masuk
            </TextLink>
        </div>
    </div>
</template>

<style scoped>
.fp-stack {
    display: grid;
    gap: 1.25rem;
}

/* ---------- Pesan berhasil ---------- */
.fp-status {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    margin-bottom: 1.25rem;
    padding: 0.875rem 1rem;
    border: 1px solid var(--success-border);
    border-radius: 1rem;
    background: var(--success-surface);
    color: var(--success-foreground);
    font-size: 0.875rem;
    font-weight: 500;
    line-height: 1.55;
    animation: fp-pop 0.5s cubic-bezier(0.34, 1.4, 0.64, 1) both;
}
.fp-status p {
    margin: 0;
}
.fp-status-icon {
    flex: none;
    width: 1.25rem;
    height: 1.25rem;
    margin-top: 0.0625rem;
}

/* ---------- Kolom email ---------- */
.fp-field {
    display: grid;
    gap: 0.5rem;
}
.fp-field :deep(label) {
    font-size: 0.8125rem;
    font-weight: 650;
}
.fp-control {
    position: relative;
}
.fp-icon {
    position: absolute;
    top: 50%;
    left: 1rem;
    z-index: 1;
    width: 1.125rem;
    height: 1.125rem;
    color: var(--muted-foreground);
    transform: translateY(-50%);
    pointer-events: none;
    transition:
        color 0.2s ease,
        transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.fp-control:focus-within .fp-icon {
    color: var(--primary);
    transform: translateY(-50%) scale(1.1);
}
.fp-control.is-error .fp-icon {
    color: var(--destructive);
}
.fp-control :deep(input) {
    padding-left: 2.75rem;
}
.fp-control.is-error :deep(input) {
    border-color: var(--destructive);
}
.fp-field :deep(p) {
    animation: fp-in 0.3s ease both;
}

/* ---------- Tombol ---------- */
.fp-actions {
    margin-block: 1.25rem;
}
.fp-submit {
    box-shadow: 0 12px 24px -12px
        color-mix(in srgb, var(--primary) 85%, transparent);
    transition:
        transform 0.2s cubic-bezier(0.16, 1, 0.3, 1),
        box-shadow 0.2s ease;
}
.fp-submit:not(:disabled):hover {
    transform: translateY(-1px);
    box-shadow: 0 16px 28px -12px
        color-mix(in srgb, var(--primary) 90%, transparent);
}

/* ---------- Kembali masuk ---------- */
.fp-back {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.25rem;
    color: var(--muted-foreground);
    font-size: 0.875rem;
}
.fp-back-link {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    font-weight: 650;
}
.fp-back-icon {
    width: 1rem;
    height: 1rem;
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
.fp-back-link:hover .fp-back-icon {
    transform: translateX(-4px);
}

@keyframes fp-pop {
    from {
        opacity: 0;
        transform: translateY(-6px) scale(0.97);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes fp-in {
    from {
        opacity: 0;
        transform: translateY(-4px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@media (prefers-reduced-motion: reduce) {
    .fp-status,
    .fp-field :deep(p) {
        animation: none;
    }
    .fp-icon,
    .fp-submit,
    .fp-back-icon {
        transition: none;
    }
}
</style>
