<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import Chart from 'chart.js/auto';
 
const props = defineProps({
    label: { type: Array, default: () => [] },
    jumlah: { type: Array, default: () => [] },
    judul: { type: String, default: 'Pemasukan' },
});
 
const kanvas = ref(null);
let grafik = null;
 
onMounted(() => {
    grafik = new Chart(kanvas.value, {
        type: 'bar',
        data: {
            labels: [...props.label],
            datasets: [{ label: props.judul, data: [...props.jumlah], backgroundColor: '#0f766e' }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } },
        },
    });
});
 
// Hancurkan instance saat pindah halaman agar tidak terjadi galat "Canvas is already in use".
onBeforeUnmount(() => {
    if (grafik) grafik.destroy();
});
</script>
 
<template>
    <div class="h-64"><canvas ref="kanvas"></canvas></div>
</template>
