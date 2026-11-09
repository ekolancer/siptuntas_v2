<script setup lang="ts">
import { FileText, Loader2, Upload, X } from '@lucide/vue';
import { ref } from 'vue';
import ActionButton from './ActionButton.vue';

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

function sizeLabel(bytes: number) {
    if (bytes < 1024) return `${number.format(bytes)} B`;
    if (bytes < 1024 ** 2) return `${number.format(bytes / 1024)} KiB`;
    return `${number.format(bytes / 1024 ** 2)} MiB`;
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
        class="min-w-0 overflow-hidden rounded-lg border bg-card"
        :class="dragDepth && !busy ? 'border-primary' : 'border-input'"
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
        <div
            class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 bg-muted px-3 py-2"
        >
            <ActionButton
                v-bind="$attrs"
                type="button"
                variant="secondary"
                :disabled="busy"
                @click="input?.click()"
            >
                <Upload :size="16" aria-hidden="true" />
                {{
                    files.length && !maxFiles ? 'Ganti berkas' : 'Pilih berkas'
                }}
            </ActionButton>
            <span
                class="flex min-w-0 items-center gap-2 text-sm text-muted-foreground"
                role="status"
            >
                <Loader2
                    v-if="busy"
                    :size="16"
                    class="shrink-0 motion-safe:animate-spin"
                    aria-hidden="true"
                />
                {{
                    busy
                        ? (busyLabel ??
                          (progress === 100 ? 'Memproses…' : 'Mengunggah…'))
                        : 'atau seret berkas ke sini'
                }}
            </span>
        </div>
        <ul
            v-if="files.length"
            class="divide-y divide-border border-t border-border"
        >
            <li
                v-for="(file, index) in files"
                :key="index"
                class="flex items-center gap-3 px-3 py-2"
            >
                <FileText
                    :size="22"
                    class="shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium wrap-anywhere">
                        {{ file.name }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ sizeLabel(file.size) }}
                    </p>
                </div>
                <button
                    v-if="!busy"
                    type="button"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring"
                    :aria-label="`Hapus ${file.name} dari pilihan`"
                    @click="remove(index)"
                >
                    <X :size="18" aria-hidden="true" />
                </button>
            </li>
        </ul>
        <div
            v-if="busy && progress !== undefined"
            class="space-y-1 border-t border-border px-3 py-2"
        >
            <p class="text-xs text-muted-foreground tabular-nums">
                Unggahan {{ progress }}%
            </p>
            <div
                class="h-1 overflow-hidden rounded-full bg-muted"
                role="progressbar"
                aria-label="Kemajuan unggahan"
                :aria-valuenow="progress"
            >
                <div
                    class="h-full bg-primary"
                    :style="{ width: `${progress}%` }"
                />
            </div>
        </div>
        <p
            v-if="selectionError || error"
            role="alert"
            class="border-t border-border px-3 py-2 text-sm wrap-anywhere text-destructive"
        >
            {{ selectionError || error }}
        </p>
        <p
            v-else-if="status && !busy"
            role="status"
            class="border-t border-border px-3 py-2 text-sm text-success"
        >
            {{ status }}
        </p>
    </div>
</template>
