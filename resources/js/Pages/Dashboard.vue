<script setup>
import KosLayout from '@/Layouts/KosLayout.vue';
import BarChart from '@/Components/BarChart.vue';
import { rupiah } from '@/format';

defineProps({ role: String, profil: Object, statistik: Object, grafik: Object });
</script>

<template>
    <KosLayout judul="Dashboard KosanKu">
        <template v-if="role === 'admin'">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <div class="k-card border-l-4 border-l-blue-500">
                    <p class="text-sm text-gray-500">Jumlah Kamar</p>
                    <p class="text-3xl font-bold text-gray-800">{{ statistik.jumlah_kamar }}</p>
                    <p class="mt-1 text-xs text-gray-500">Total kapasitas: {{ statistik.kapasitas_total }} penghuni</p>
                </div>

                <div class="k-card border-l-4 border-l-green-500">
                    <p class="text-sm text-gray-500">Penghuni Aktif</p>
                    <p class="text-3xl font-bold text-gray-800">{{ statistik.akun_penghuni }}</p>
                    <p class="mt-1 text-xs text-gray-500">Terdaftar di KosanKu</p>
                </div>

                <div class="k-card border-l-4 border-l-yellow-500">
                    <p class="text-sm text-gray-500">Belum Bayar</p>
                    <p class="text-3xl font-bold text-gray-800">{{ statistik.belum_bayar }}</p>
                    <p class="mt-1 text-xs text-red-600">{{ statistik.terlambat }} lewat jatuh tempo</p>
                </div>

                <div class="k-card border-l-4 border-l-teal-600">
                    <p class="text-sm text-gray-500">Lunas</p>
                    <p class="text-3xl font-bold text-gray-800">{{ statistik.lunas }}</p>
                    <p class="mt-1 text-xs text-gray-500">Pemasukan bulan ini: {{ rupiah(statistik.pemasukan_bulan_ini) }}</p>
                </div>

                <div class="k-card border-l-4 border-l-purple-500">
                    <p class="text-sm text-gray-500">Keluhan Aktif</p>
                    <p class="text-3xl font-bold text-gray-800">{{ statistik.keluhan_aktif }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ statistik.keluhan_menunggu }} menunggu tanggapan</p>
                </div>
            </div>

            <div class="k-card mt-4">
                <h2 class="mb-2 font-semibold">Pemasukan Tagihan Lunas (6 Bulan Terakhir)</h2>
                <BarChart :label="grafik.label" :jumlah="grafik.jumlah" judul="Pemasukan Lunas (Rp)" />
            </div>
        </template>

        <template v-else>
            <p v-if="!profil" class="k-card text-sm text-red-700">Akun Anda belum terhubung dengan data penghuni. Hubungi pemilik kos.</p>
            <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="k-card"><p class="text-xs text-gray-500">Kamar Anda</p><p class="text-2xl font-bold">{{ profil.room?.kode_kamar ?? '-' }}</p></div>
                <div class="k-card"><p class="text-xs text-gray-500">Tagihan Belum Lunas</p><p class="text-2xl font-bold text-red-600">{{ statistik.tagihan_aktif }}</p></div>
                <div class="k-card"><p class="text-xs text-gray-500">Keluhan Aktif</p><p class="text-2xl font-bold text-yellow-600">{{ statistik.keluhan_aktif }}</p></div>
            </div>
        </template>
    </KosLayout>
</template>