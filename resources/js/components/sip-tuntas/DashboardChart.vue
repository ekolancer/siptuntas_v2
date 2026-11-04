<script setup lang="ts">
import { onMounted, onBeforeUnmount, ref, watch } from 'vue';
import {
    Chart,
    DoughnutController,
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(
    DoughnutController,
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
);
const props = defineProps<{
    kind: 'doughnut' | 'bar';
    values: number[];
    labels: string[];
    label: string;
    currency?: boolean;
    activeIndex?: number | null;
}>();
const canvas = ref<HTMLCanvasElement>();
let chart: Chart | undefined;
let observer: MutationObserver | undefined;
let motion: MediaQueryList | undefined;
function render() {
    if (!canvas.value) return;
    chart?.destroy();
    const style = getComputedStyle(canvas.value);
    const colors = ['--chart-2', '--chart-3', '--chart-5'].map((token) =>
        style.getPropertyValue(token).trim(),
    );
    const text = style.getPropertyValue('--muted-foreground').trim();
    const border = style.getPropertyValue('--border').trim();
    chart = new Chart(canvas.value, {
        type: props.kind,
        data: {
            labels: props.labels,
            datasets: [
                {
                    data: props.values,
                    backgroundColor: colors,
                    borderWidth: props.kind === 'doughnut' ? 4 : 0,
                    borderColor: style.getPropertyValue('--card').trim(),
                    borderRadius: props.kind === 'bar' ? 5 : 0,
                    hoverOffset: 6,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: motion?.matches ? false : { duration: 650 },
            ...(props.kind === 'doughnut'
                ? { cutout: '78%' }
                : {
                      indexAxis: 'y' as const,
                      scales: {
                          x: {
                              beginAtZero: true,
                              border: { display: false },
                              grid: { color: border },
                              ticks: {
                                  color: text,
                                  maxTicksLimit: 4,
                                  callback: (value) =>
                                      new Intl.NumberFormat('id-ID', {
                                          notation: 'compact',
                                          maximumFractionDigits: 1,
                                      }).format(Number(value)),
                              },
                          },
                          y: {
                              border: { display: false },
                              grid: { display: false },
                              ticks: { color: text },
                          },
                      },
                  }),
            plugins: {
                tooltip: {
                    callbacks: {
                        label: (context) => {
                            const value = props.values[context.dataIndex] ?? 0;
                            const sum = props.values.reduce((a, b) => a + b, 0);
                            return props.kind === 'bar' || props.currency
                                ? new Intl.NumberFormat('id-ID', {
                                      style: 'currency',
                                      currency: 'IDR',
                                      maximumFractionDigits: 2,
                                  }).format(value)
                                : value +
                                      ' saran · ' +
                                      (sum
                                          ? ((value / sum) * 100).toFixed(1)
                                          : '0') +
                                      '%';
                        },
                    },
                },
            },
        },
    });
}
onMounted(() => {
    motion = matchMedia('(prefers-reduced-motion: reduce)');
    motion.addEventListener('change', render);
    observer = new MutationObserver(render);
    observer.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class', 'style'],
    });
    render();
});
watch(() => [props.values, props.labels], render, { deep: true });
watch(
    () => props.activeIndex,
    (index) => {
        chart?.setActiveElements(
            index == null ? [] : [{ datasetIndex: 0, index }],
        );
        chart?.update(motion?.matches ? 'none' : 'active');
    },
);
onBeforeUnmount(() => {
    observer?.disconnect();
    motion?.removeEventListener('change', render);
    chart?.destroy();
});
</script>

<template>
    <canvas ref="canvas" role="img" :aria-label="label">{{
        labels.map((name, i) => name + ': ' + values[i]).join('; ')
    }}</canvas>
</template>
