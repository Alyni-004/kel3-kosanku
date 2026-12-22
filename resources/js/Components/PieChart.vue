<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps({
    label: { type: Array, default: () => [] },
    jumlah: { type: Array, default: () => [] },
    warna: { type: Array, default: () => ['#16a34a', '#eab308', '#dc2626'] },
    tengahLabel: { type: String, default: 'Total' },
});

const kanvas = ref(null);
let grafik = null;

const total = computed(() =>
    (props.jumlah ?? []).reduce((acc, n) => acc + Number(n || 0), 0)
);

const centerTextPlugin = {
    id: 'centerText',
    afterDraw(chart) {
        const meta = chart.getDatasetMeta(0);
        if (!meta?.data?.length) return;

        const { x, y } = meta.data[0];
        const { ctx } = chart;

        ctx.save();
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';

        ctx.fillStyle = '#111827';
        ctx.font = '700 24px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText(String(total.value), x, y - 8);

        ctx.fillStyle = '#6b7280';
        ctx.font = '500 11px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText(props.tengahLabel, x, y + 14);
        ctx.restore();
    },
};

function renderChart() {
    if (!kanvas.value) return;
    if (grafik) grafik.destroy();

    grafik = new Chart(kanvas.value, {
        type: 'doughnut',
        data: {
            labels: [...props.label],
            datasets: [
                {
                    data: [...props.jumlah],
                    backgroundColor: [...props.warna],
                    borderColor: '#ffffff',
                    borderWidth: 2,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '72%',
            plugins: {
                legend: { position: 'bottom' },
            },
        },
        plugins: [centerTextPlugin],
    });
}

onMounted(renderChart);

watch(
    () => [props.label, props.jumlah, props.warna, props.tengahLabel],
    renderChart,
    { deep: true }
);

onBeforeUnmount(() => {
    if (grafik) grafik.destroy();
});
</script>

<template>
    <div class="h-64"><canvas ref="kanvas"></canvas></div>
</template>