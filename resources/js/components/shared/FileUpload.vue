<script setup lang="ts">
import {
    AlertCircle,
    CheckCircle2,
    CloudUpload,
    Loader2,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ActionButton from '@/components/shared/ActionButton.vue';

defineOptions({ inheritAttrs: false });

const props = defineProps<{
    accept: string;
    maxMiB: number;
    maxFiles?: number;
    busy?: boolean;
    progress?: number;
    busyLabel?: string;
    status?: string;
    error?: string;
}>();
const files = defineModel<File[]>('files', { required: true });
const input = ref<HTMLInputElement>();
const dragDepth = ref(0);
const selectionError = ref('');
const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

const isDragging = computed(() => dragDepth.value > 0 && !props.busy);
const formats = computed(() =>
    props.accept
        .split(',')
        .map((extension) => extension.trim().replace('.', '').toUpperCase())
        .join(', '),
);
const message = computed(() => selectionError.value || props.error);
const processing = computed(() => props.busy && props.progress === 100);

function sizeLabel(bytes: number) {
    if (bytes < 1024) return `${number.format(bytes)} B`;
    if (bytes < 1024 ** 2) return `${number.format(bytes / 1024)} KiB`;
    return `${number.format(bytes / 1024 ** 2)} MiB`;
}

function extensionOf(name: string) {
    const dot = name.lastIndexOf('.');
    return dot > -1 ? name.slice(dot + 1, dot + 5).toUpperCase() : 'FILE';
}

function select(incoming: File[]) {
    if (props.busy || !incoming.length) return;

    const extensions = props.accept.split(',');
    const limit = props.maxFiles ?? 1;
    const next = limit > 1 ? [...files.value, ...incoming] : incoming;
    const invalid = incoming.find(
        (file) =>
            !extensions.some((extension) =>
                file.name.toLowerCase().endsWith(extension),
            ),
    );
    const oversized = incoming.find(
        (file) => file.size > props.maxMiB * 1024 ** 2,
    );

    if (invalid) {
        selectionError.value = `Format ${invalid.name} tidak didukung.`;
    } else if (oversized) {
        selectionError.value = `${oversized.name} melebihi ${props.maxMiB} MiB.`;
    } else if (next.length > limit) {
        selectionError.value = `Pilih maksimal ${limit} berkas.`;
    } else {
        selectionError.value = '';
        files.value = next;
    }
}

function pick(event: Event) {
    const target = event.target as HTMLInputElement;
    select(Array.from(target.files ?? []));
    target.value = '';
}

function drop(event: DragEvent) {
    dragDepth.value = 0;
    select(Array.from(event.dataTransfer?.files ?? []));
}

function remove(index: number) {
    selectionError.value = '';
    files.value = files.value.filter((_, position) => position !== index);
}
</script>

<template>
    <div
        class="upload group/upload min-w-0 overflow-hidden rounded-2xl border bg-card shadow-sm transition-[border-color,box-shadow] duration-300"
        :class="[
            isDragging
                ? 'border-primary shadow-lg ring-4 ring-primary/10'
                : 'border-input hover:shadow-md',
            message ? 'border-destructive/60' : '',
        ]"
        @dragenter.prevent="dragDepth++"
        @dragleave.prevent="dragDepth = Math.max(0, dragDepth - 1)"
        @dragover.prevent
        @drop.prevent="drop"
    >
        <input
            ref="input"
            type="file"
            hidden
            :accept="accept"
            :multiple="(maxFiles ?? 1) > 1"
            :disabled="busy"
            @change="pick"
        />

        <!-- Dropzone -->
        <div
            class="relative flex flex-col items-center gap-4 px-4 py-6 text-center transition-colors duration-300 sm:flex-row sm:gap-5 sm:px-6 sm:text-left"
            :class="isDragging ? 'bg-primary/5' : 'bg-muted/40'"
        >
            <span
                class="upload-icon relative grid size-14 shrink-0 place-items-center rounded-2xl bg-background text-primary shadow-sm ring-1 ring-border transition-all duration-300"
                :class="[
                    isDragging
                        ? 'scale-110 bg-primary text-primary-foreground ring-primary'
                        : 'group-hover/upload:-translate-y-0.5',
                    isDragging ? 'is-dragging' : '',
                ]"
                aria-hidden="true"
            >
                <Loader2
                    v-if="busy"
                    :size="26"
                    class="motion-safe:animate-spin"
                />
                <CloudUpload v-else :size="26" />
            </span>

            <div class="min-w-0 flex-1 space-y-1">
                <p
                    class="text-base font-semibold text-foreground"
                    role="status"
                >
                    <template v-if="busy">
                        {{
                            busyLabel ??
                            (processing ? 'Memproses…' : 'Mengunggah…')
                        }}
                    </template>
                    <template v-else-if="isDragging">
                        Lepaskan untuk memilih berkas
                    </template>
                    <template v-else>Seret berkas ke sini</template>
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ formats }}, maksimal {{ number.format(maxMiB) }} MiB
                    <template v-if="(maxFiles ?? 1) > 1">
                        per berkas, hingga {{ maxFiles }} berkas
                    </template>
                </p>
            </div>

            <ActionButton
                v-bind="$attrs"
                type="button"
                variant="secondary"
                class="w-full transition-transform duration-150 active:scale-95 sm:w-auto"
                :disabled="busy"
                @click="input?.click()"
            >
                {{
                    files.length && !maxFiles ? 'Ganti berkas' : 'Pilih berkas'
                }}
            </ActionButton>
        </div>

        <!-- Files -->
        <TransitionGroup
            v-if="files.length"
            tag="ul"
            name="file"
            class="divide-y divide-border border-t border-border"
        >
            <li
                v-for="(file, index) in files"
                :key="`${file.name}-${file.size}-${file.lastModified}`"
                class="flex items-center gap-3 px-4 py-3 transition-colors duration-200 hover:bg-muted/40 sm:px-6"
            >
                <span
                    class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/10 text-xs font-bold text-primary"
                    aria-hidden="true"
                >
                    {{ extensionOf(file.name) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium wrap-anywhere">
                        {{ file.name }}
                    </p>
                    <p class="text-xs text-muted-foreground tabular-nums">
                        {{ sizeLabel(file.size) }}
                    </p>
                </div>
                <button
                    v-if="!busy"
                    type="button"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-all duration-200 hover:rotate-90 hover:bg-destructive/10 hover:text-destructive focus-visible:outline-2 focus-visible:outline-ring active:scale-90"
                    :aria-label="`Hapus ${file.name} dari pilihan`"
                    @click="remove(index)"
                >
                    <X :size="18" aria-hidden="true" />
                </button>
            </li>
        </TransitionGroup>

        <!-- Progress -->
        <div
            v-if="busy && progress !== undefined"
            class="space-y-2 border-t border-border px-4 py-3 sm:px-6"
        >
            <div class="flex items-baseline justify-between gap-3">
                <p class="text-xs text-muted-foreground">
                    {{ processing ? 'Unggahan selesai' : 'Mengunggah' }}
                </p>
                <p class="text-sm font-semibold tabular-nums">
                    {{ progress }}%
                </p>
            </div>
            <div
                class="h-1.5 overflow-hidden rounded-full bg-muted"
                role="progressbar"
                aria-label="Kemajuan unggahan"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-valuenow="progress"
            >
                <div
                    class="progress-bar h-full rounded-full bg-primary transition-[width] duration-300 ease-out"
                    :class="{ 'is-processing': processing }"
                    :style="{ width: `${progress}%` }"
                />
            </div>
        </div>

        <!-- Feedback -->
        <Transition name="feedback" mode="out-in">
            <p
                v-if="message"
                key="error"
                role="alert"
                class="flex items-start gap-2 border-t border-destructive/20 bg-destructive/5 px-4 py-3 text-sm wrap-anywhere text-destructive sm:px-6"
            >
                <AlertCircle
                    :size="18"
                    class="mt-0.5 shrink-0"
                    aria-hidden="true"
                />
                {{ message }}
            </p>
            <p
                v-else-if="status && !busy"
                key="status"
                role="status"
                class="flex items-start gap-2 border-t border-success/20 bg-success/5 px-4 py-3 text-sm text-success sm:px-6"
            >
                <CheckCircle2
                    :size="18"
                    class="success-icon mt-0.5 shrink-0"
                    aria-hidden="true"
                />
                {{ status }}
            </p>
        </Transition>
    </div>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
    .file-enter-active,
    .file-leave-active {
        transition:
            opacity 0.25s ease,
            transform 0.25s ease;
    }
    .file-enter-from {
        opacity: 0;
        transform: translateY(8px);
    }
    .file-leave-to {
        opacity: 0;
        transform: translateX(16px);
    }
    .file-move {
        transition: transform 0.25s ease;
    }

    .feedback-enter-active,
    .feedback-leave-active {
        transition:
            opacity 0.2s ease,
            transform 0.2s ease;
    }
    .feedback-enter-from,
    .feedback-leave-to {
        opacity: 0;
        transform: translateY(-4px);
    }

    .upload-icon.is-dragging {
        animation: lift 0.9s ease-in-out infinite;
    }

    .success-icon {
        animation: pop 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .progress-bar.is-processing {
        background-image: linear-gradient(
            90deg,
            transparent 0%,
            color-mix(in srgb, var(--primary-foreground) 45%, transparent) 50%,
            transparent 100%
        );
        background-size: 200% 100%;
        background-color: var(--color-primary, currentColor);
        animation: shimmer 1.2s linear infinite;
    }
}

@keyframes lift {
    0%,
    100% {
        translate: 0 0;
    }
    50% {
        translate: 0 -4px;
    }
}

@keyframes pop {
    0% {
        transform: scale(0);
    }
    100% {
        transform: scale(1);
    }
}

@keyframes shimmer {
    from {
        background-position: 200% 0;
    }
    to {
        background-position: -200% 0;
    }
}
</style>
