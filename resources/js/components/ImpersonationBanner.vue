<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Clock3, Eye, LogOut } from '@lucide/vue';
import { Button } from '@/components/ui/button';

const page = usePage();
const mode = computed(() => page.props.impersonation);
const form = useForm({});
const now = ref(Date.now());
const remainingTime = computed(() => {
    if (!mode.value) return '00:00';
    const seconds = Math.max(
        0,
        Math.ceil((Date.parse(mode.value.expires_at) - now.value) / 1000),
    );
    const minutes = Math.floor(seconds / 60)
        .toString()
        .padStart(2, '0');
    const remainder = (seconds % 60).toString().padStart(2, '0');

    return `${minutes}:${remainder}`;
});
let countdown: ReturnType<typeof setInterval>;

onMounted(() => {
    countdown = setInterval(() => {
        now.value = Date.now();
    }, 1000);
});
onUnmounted(() => clearInterval(countdown));

function end() {
    form.delete('/impersonasi', { preserveScroll: true });
}
</script>

<template>
    <div
        v-if="mode"
        role="status"
        class="impersonation-banner border-b border-warning-border bg-warning-surface text-warning-foreground"
    >
        <div class="impersonation-banner__content">
            <div class="impersonation-banner__identity">
                <Eye
                    class="impersonation-banner__icon"
                    :size="17"
                    aria-hidden="true"
                />
                <span class="impersonation-banner__label">Impersonate</span>
                <strong class="impersonation-banner__account">{{
                    mode.target.name
                }}</strong>
                <span class="impersonation-banner__separator" aria-hidden="true"
                    >—</span
                >
                <span class="impersonation-banner__unit">{{ mode.unit }}</span>
            </div>
            <div class="impersonation-banner__controls">
                <Button
                    as="span"
                    size="sm"
                    variant="outline"
                    class="impersonation-banner__timer"
                    role="timer"
                    aria-label="Waktu tersisa pada sesi impersonasi"
                >
                    <Clock3
                        class="impersonation-banner__control-icon"
                        :size="16"
                        aria-hidden="true"
                    />
                    {{ remainingTime }}
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    class="impersonation-banner__action"
                    :disabled="form.processing"
                    @click="end"
                >
                    <LogOut
                        class="impersonation-banner__control-icon"
                        :size="16"
                        aria-hidden="true"
                    />
                    Keluar
                </Button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.impersonation-banner {
    position: sticky;
    top: 0;
    z-index: 40;
    padding: 0.75rem var(--layout-page-gutter);
}

.impersonation-banner__content,
.impersonation-banner__identity {
    display: flex;
    align-items: center;
    min-width: 0;
}

.impersonation-banner__content {
    justify-content: space-between;
    gap: 0.75rem 1.5rem;
    max-width: 112rem;
    margin-inline: auto;
}

.impersonation-banner__icon {
    flex: 0 0 auto;
}

.impersonation-banner__identity {
    flex-wrap: wrap;
    gap: 0.375rem 0.75rem;
    font-size: 0.8125rem;
    line-height: 1.45;
}

.impersonation-banner__label {
    font-weight: 700;
}

.impersonation-banner__account {
    overflow-wrap: anywhere;
}

.impersonation-banner__separator {
    opacity: 0.65;
}

.impersonation-banner__unit {
    overflow-wrap: anywhere;
    opacity: 0.84;
}

.impersonation-banner__controls {
    display: flex;
    align-items: center;
    flex: 0 0 auto;
    gap: 0.5rem;
}

.impersonation-banner__timer,
.impersonation-banner__action {
    border: 1px solid var(--warning-border);
    color: var(--warning-foreground);
}

.impersonation-banner__timer {
    font-variant-numeric: tabular-nums;
    cursor: default;
    background: var(--card);
}

.impersonation-banner__timer:hover {
    background: var(--card);
    color: var(--warning-foreground);
}

.impersonation-banner__action {
    gap: 0.5rem;
}

.impersonation-banner__control-icon {
    width: 1rem;
    height: 1rem;
    flex: 0 0 auto;
}

.impersonation-banner__control-icon {
    flex: 0 0 auto;
}

@media (max-width: 42rem) {
    .impersonation-banner {
        padding-block: 0.625rem;
    }

    .impersonation-banner__content {
        align-items: flex-start;
        gap: 0.75rem;
    }

    .impersonation-banner__identity {
        align-items: center;
        align-content: flex-start;
        gap: 0.125rem;
        font-size: 0.75rem;
    }

    .impersonation-banner__unit {
        flex-basis: 100%;
        padding-left: 1.375rem;
    }

    .impersonation-banner__controls {
        flex-direction: column;
        align-items: stretch;
        gap: 0.375rem;
    }

    .impersonation-banner__control-icon {
        width: 1rem;
        height: 1rem;
    }
}
</style>
