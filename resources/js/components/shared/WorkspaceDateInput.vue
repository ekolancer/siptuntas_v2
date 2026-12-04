<script setup lang="ts">
import {
    formatCalendarDate,
    wibDateKey,
    wibDateTimeInput,
} from '@/lib/dateTime';
import {
    computed,
    nextTick,
    provide,
    ref,
    useAttrs,
    useId,
    watchEffect,
} from 'vue';
import { CalendarDays, ChevronLeft, ChevronRight, X } from '@lucide/vue';
import WorkspaceSelect from '@/components/shared/WorkspaceSelect.vue';
import { Input } from '@/components/ui/input';
defineOptions({ inheritAttrs: false });
const props = defineProps<{ withTime?: boolean }>();
const model = defineModel<string | number | null>();
const attrs = useAttrs();
const dialog = ref<HTMLDialogElement>();
const calendarOpen = ref(false);
provide('sip-tuntas-dialog-container', dialog);
const monthOptions = Array.from({ length: 12 }, (_, index) => ({
    value: index,
    label: new Date(Date.UTC(2026, index, 1)).toLocaleDateString('id-ID', {
        month: 'long',
        timeZone: 'UTC',
    }),
}));
const yearOptions = computed(() =>
    Array.from({ length: 121 }, (_, index) => year.value - 60 + index),
);
const selectedLabel = computed(() =>
    selected.value
        ? formatCalendarDate(selected.value, { weekday: 'long', month: 'long' })
        : 'Pilih tanggal pada kalender',
);
const input = ref<InstanceType<typeof Input>>();
const generatedId = useId();
const headingId = computed(() => `${attrs.id ?? generatedId}-calendar-title`);
const now = new Date(wibDateKey() + 'T00:00:00Z');
const month = ref(now.getUTCMonth());
const year = ref(now.getUTCFullYear());
const selected = ref('');
const hours = ref('00');
const minutes = ref('00');
const weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const pad = (n: number) => String(n).padStart(2, '0');
const iso = (day: number) =>
    `${year.value}-${pad(month.value + 1)}-${pad(day)}`;
const monthName = computed(() =>
    new Date(Date.UTC(year.value, month.value)).toLocaleDateString('id-ID', {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    }),
);
const offset = computed(
    () => (new Date(Date.UTC(year.value, month.value, 1)).getUTCDay() + 6) % 7,
);
const dayCount = computed(() =>
    new Date(Date.UTC(year.value, month.value + 1, 0)).getUTCDate(),
);
const value = computed(() =>
    (props.withTime
        ? wibDateTimeInput(String(model.value ?? ''))
        : String(model.value ?? '')
    )
        .replace(' ', 'T')
        .slice(0, props.withTime ? 16 : 10),
);
function outsideBounds(date: string) {
    return (
        (typeof attrs.min === 'string' && date < attrs.min.slice(0, 10)) ||
        (typeof attrs.max === 'string' && date > attrs.max.slice(0, 10))
    );
}
watchEffect(
    () => {
        const match = /^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?$/.exec(
            value.value,
        );
        let message = '';
        if (match) {
            const date = new Date(
                Date.UTC(
                    Number(match[1]),
                    Number(match[2]) - 1,
                    Number(match[3]),
                ),
            );
            if (
                date.getUTCFullYear() !== Number(match[1]) ||
                date.getUTCMonth() !== Number(match[2]) - 1 ||
                date.getUTCDate() !== Number(match[3]) ||
                (props.withTime &&
                    (Number(match[4]) > 23 || Number(match[5]) > 59))
            )
                message = 'Masukkan tanggal dan waktu yang valid.';
            else if (outsideBounds(value.value.slice(0, 10)))
                message = 'Tanggal berada di luar rentang yang diizinkan.';
        }
        (input.value?.$el as HTMLInputElement | undefined)?.setCustomValidity(
            message,
        );
    },
    { flush: 'post' },
);
function open() {
    const parsed = /^(\d{4})-(\d{2})-(\d{2})/.exec(value.value);
    const valid =
        parsed &&
        Number(parsed[2]) >= 1 &&
        Number(parsed[2]) <= 12 &&
        Number(parsed[3]) >= 1 &&
        Number(parsed[3]) <=
            new Date(
                Date.UTC(Number(parsed[1]), Number(parsed[2]), 0),
            ).getUTCDate();
    year.value = valid ? Number(parsed[1]) : now.getUTCFullYear();
    month.value = valid ? Number(parsed[2]) - 1 : now.getUTCMonth();
    selected.value = valid ? value.value.slice(0, 10) : '';
    hours.value = value.value.slice(11, 13) || '00';
    minutes.value = value.value.slice(14, 16) || '00';
    calendarOpen.value = true;
    dialog.value?.showModal();
    void nextTick(() =>
        dialog.value
            ?.querySelector<HTMLButtonElement>('[aria-pressed="true"]')
            ?.focus(),
    );
}
function moveMonth(delta: number) {
    const next = new Date(Date.UTC(year.value, month.value + delta, 1));
    year.value = next.getUTCFullYear();
    month.value = next.getUTCMonth();
}
function choose(day: number) {
    selected.value = iso(day);
    if (!props.withTime) apply();
}
function apply() {
    if (!selected.value || outsideBounds(selected.value)) return;
    const hour = Math.max(0, Math.min(23, Number(hours.value) || 0));
    const minute = Math.max(0, Math.min(59, Number(minutes.value) || 0));
    model.value =
        selected.value + (props.withTime ? `T${pad(hour)}:${pad(minute)}` : '');
    dialog.value?.close();
}
function navigate(event: KeyboardEvent, day: number) {
    const delta = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[
        event.key
    ];
    if (delta === undefined) return;
    event.preventDefault();
    const next = new Date(Date.UTC(year.value, month.value, day + delta));
    year.value = next.getUTCFullYear();
    month.value = next.getUTCMonth();
    void nextTick(() =>
        dialog.value
            ?.querySelector<HTMLButtonElement>(
                `[data-day="${next.getUTCDate()}"]`,
            )
            ?.focus(),
    );
}
function onEnter(event: KeyboardEvent) {
    if (event.target instanceof HTMLInputElement) {
        event.preventDefault();
        apply();
    }
}
</script>
<template>
    <div class="workspace-date-control">
        <Input
            ref="input"
            v-bind="$attrs"
            :model-value="value"
            type="text"
            :placeholder="withTime ? 'YYYY-MM-DDTHH:mm' : 'YYYY-MM-DD'"
            :pattern="
                withTime
                    ? '[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}'
                    : '[0-9]{4}-[0-9]{2}-[0-9]{2}'
            "
            :maxlength="withTime ? 16 : 10"
            @update:model-value="model = $event"
        />
        <button
            type="button"
            :disabled="Boolean(attrs.disabled)"
            :aria-label="
                'Buka kalender' + (attrs.id ? ' untuk ' + attrs.id : '')
            "
            @click="open"
        >
            <CalendarDays :size="18" aria-hidden="true" />
        </button>
        <dialog
            ref="dialog"
            class="premium-surface workspace-calendar"
            :aria-labelledby="headingId"
            @keydown.enter="onEnter"
            @close="calendarOpen = false"
        >
            <header>
                <h2 :id="headingId">
                    {{
                        withTime
                            ? 'Pilih tanggal dan waktu (WIB)'
                            : 'Pilih tanggal'
                    }}
                </h2>
                <button
                    type="button"
                    aria-label="Tutup kalender"
                    @click="dialog?.close()"
                >
                    <X :size="18" aria-hidden="true" />
                </button>
            </header>
            <div class="workspace-calendar-selection">
                <CalendarDays :size="22" aria-hidden="true" />
                <div>
                    <span>{{
                        withTime ? 'Tanggal & waktu (WIB)' : 'Tanggal pilihan'
                    }}</span
                    ><strong>{{ selectedLabel }}</strong>
                </div>
            </div>
            <div class="workspace-calendar-jump">
                <label
                    >Bulan<WorkspaceSelect
                        v-model="month"
                        :disabled="!calendarOpen"
                        aria-label="Pilih bulan"
                        ><option
                            v-for="item in monthOptions"
                            :key="item.value"
                            :value="item.value"
                        >
                            {{ item.label }}
                        </option></WorkspaceSelect
                    ></label
                >
                <label
                    >Tahun<WorkspaceSelect
                        v-model="year"
                        :disabled="!calendarOpen"
                        aria-label="Pilih tahun"
                        ><option
                            v-for="item in yearOptions"
                            :key="item"
                            :value="item"
                        >
                            {{ item }}
                        </option></WorkspaceSelect
                    ></label
                >
            </div>
            <div class="workspace-calendar-month">
                <button
                    type="button"
                    aria-label="Bulan sebelumnya"
                    @click="moveMonth(-1)"
                >
                    <ChevronLeft :size="18" /></button
                ><strong aria-live="polite">{{ monthName }}</strong
                ><button
                    type="button"
                    aria-label="Bulan berikutnya"
                    @click="moveMonth(1)"
                >
                    <ChevronRight :size="18" />
                </button>
            </div>
            <div
                class="workspace-calendar-days"
                role="group"
                aria-label="Tanggal, gunakan tombol panah untuk berpindah"
            >
                <span v-for="day in weekdays" :key="day" aria-hidden="true">{{
                    day
                }}</span>
                <span
                    v-for="blank in offset"
                    :key="'blank-' + blank"
                    aria-hidden="true"
                />
                <button
                    v-for="day in dayCount"
                    :key="day"
                    type="button"
                    :data-day="day"
                    :aria-label="`${day} ${monthName}`"
                    :aria-pressed="selected === iso(day)"
                    :disabled="outsideBounds(iso(day))"
                    @click="choose(day)"
                    @keydown="navigate($event, day)"
                >
                    {{ day }}
                </button>
            </div>
            <div v-if="withTime" class="workspace-calendar-time">
                <label
                    >Jam<Input
                        v-model="hours"
                        type="number"
                        min="0"
                        max="23"
                        inputmode="numeric"
                        :disabled="!calendarOpen" /></label
                ><span>:</span
                ><label
                    >Menit<Input
                        v-model="minutes"
                        type="number"
                        min="0"
                        max="59"
                        inputmode="numeric"
                        :disabled="!calendarOpen"
                /></label>
            </div>
            <footer>
                <button
                    type="button"
                    class="sip-tuntas-button secondary"
                    :disabled="
                        outsideBounds(
                            `${now.getUTCFullYear()}-${pad(now.getUTCMonth() + 1)}-${pad(now.getUTCDate())}`,
                        )
                    "
                    @click="
                        selected = `${now.getUTCFullYear()}-${pad(now.getUTCMonth() + 1)}-${pad(now.getUTCDate())}`;
                        year = now.getUTCFullYear();
                        month = now.getUTCMonth();
                    "
                >
                    Hari ini</button
                ><button
                    type="button"
                    class="sip-tuntas-button"
                    :disabled="!selected || outsideBounds(selected)"
                    @click="apply"
                >
                    Gunakan tanggal
                </button>
            </footer>
        </dialog>
    </div>
</template>
<style scoped>
.workspace-calendar-selection {
    display: flex;
    gap: 0.8rem;
    align-items: center;
    padding: 1rem;
    margin-top: 0.9rem;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: var(--muted);
}
.workspace-calendar-selection > svg {
    color: var(--link);
    flex-shrink: 0;
}
.workspace-calendar-selection > div {
    display: grid;
    gap: 0.25rem;
}
.workspace-calendar-selection span {
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.workspace-calendar-selection strong {
    font-size: 0.8rem;
    line-height: 1.5;
}
.workspace-calendar-jump {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 0.65rem;
    margin-top: 1rem;
}
.workspace-calendar-jump label {
    display: grid;
    gap: 0.35rem;
    min-width: 0;
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.workspace-calendar button:focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
}
.workspace-calendar button:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.workspace-date-control {
    position: relative;
}
.workspace-date-control > input {
    padding-right: 3rem;
}
.workspace-date-control > button {
    position: absolute;
    inset: 0 0 0 auto;
    display: grid;
    place-items: center;
    width: 44px;
    color: var(--muted-foreground);
    border-radius: 0 10px 10px 0;
}
.workspace-calendar {
    width: min(360px, calc(100vw - 2rem));
    max-height: calc(100dvh - 2rem);
    overflow: auto;
    padding: 1.25rem;
    margin: auto;
    border: 1px solid var(--border);
    border-radius: 16px;
    box-shadow: 0 24px 80px var(--shadow-strong);
}
.workspace-calendar::backdrop {
    background: var(--overlay);
}
.workspace-calendar header,
.workspace-calendar-month,
.workspace-calendar footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}
.workspace-calendar h2 {
    font-size: 1rem;
    font-weight: 700;
}
.workspace-calendar header button,
.workspace-calendar-month button {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border: 1px solid var(--border);
    border-radius: 10px;
}
.workspace-calendar-month {
    margin-block: 1rem;
}
.workspace-calendar-days {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 2px;
}
.workspace-calendar-days > span {
    text-align: center;
    font-size: 0.75rem;
    color: var(--muted-foreground);
}
.workspace-calendar-days button {
    aspect-ratio: 1;
    border-radius: 8px;
    font-variant-numeric: tabular-nums;
}
.workspace-calendar-days button:hover {
    background: var(--accent);
}
.workspace-calendar-days button[aria-pressed='true'] {
    background: var(--primary);
    color: var(--primary-foreground);
}
.workspace-calendar-time {
    display: flex;
    align-items: end;
    gap: 0.6rem;
    margin-top: 1rem;
}
.workspace-calendar-time label {
    display: grid;
    gap: 0.3rem;
    flex: 1;
    font-size: 0.75rem;
}
.workspace-calendar-time > span {
    padding-bottom: 0.6rem;
}
.workspace-calendar footer {
    margin-top: 1.25rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
}
.workspace-calendar footer button {
    font-size: 0.75rem;
    padding-inline: 0.75rem;
}
</style>
