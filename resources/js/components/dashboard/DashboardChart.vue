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
    const probe = document.createElement('span');
    canvas.value.append(probe);
    const themeColor = (token: string) => {
        probe.style.color = `var(${token})`;
        return getComputedStyle(probe).color;
    };
    const colorTokens =
        props.kind === 'doughnut'
            ? ['--chart-status-ss', '--chart-status-bss', '--chart-status-btl']
            : ['--chart-1', '--chart-2', '--chart-3', '--chart-4', '--chart-5'];
    const colors = colorTokens.map((token) => themeColor(token));
    const text = themeColor('--muted-foreground');
    const border = themeColor('--border');
    chart = new Chart(canvas.value, {
        type: props.kind,
        data: {
            labels: props.labels,
            datasets: [
                {
                    data: props.values,
                    backgroundColor: colors,
                    hoverBackgroundColor: colors,
                    borderWidth: props.kind === 'doughnut' ? 4 : 0,
                    borderColor: themeColor('--card'),
                    borderRadius: props.kind === 'bar' ? 5 : 0,
                    hoverOffset: 6,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: motion?.matches
                ? false
                : { duration: 420, easing: 'easeOutQuart' },
            transitions: {
                active: { animation: { duration: motion?.matches ? 0 : 160 } },
            },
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
                    backgroundColor: themeColor('--chart-tooltip'),
                    titleColor: themeColor('--chart-tooltip-foreground'),
                    bodyColor: themeColor('--chart-tooltip-foreground'),
                    borderColor: border,
                    borderWidth: 1,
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
    probe.remove();
    if (props.activeIndex != null) {
        chart.setActiveElements([
            { datasetIndex: 0, index: props.activeIndex },
        ]);
    }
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
watch(
    () => JSON.stringify([props.values, props.labels]),
    () => {
        if (!chart) return;

        chart.data.labels = [...props.labels];
        chart.data.datasets[0].data = [...props.values];
        chart.update(motion?.matches ? 'none' : 'default');
    },
);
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
