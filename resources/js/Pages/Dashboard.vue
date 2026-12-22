<script setup>
import KosLayout from '@/Layouts/KosLayout.vue';
import { Link } from '@inertiajs/vue3';
import BarChart from '@/Components/BarChart.vue';
import PieChart from '@/Components/PieChart.vue';
import { rupiah, tanggal } from '@/format';

defineProps({
    role: String,
    profil: Object,
    statistik: Object,
    grafik: Object,
    grafikStatus: Object,
    hunianLantai: Array,
    tagihanTerdekat: Array,
});

const labelStatus = {
    belum_bayar: 'Belum bayar',
    menunggu_verifikasi: 'Menunggu verifikasi',
    lunas: 'Lunas',
};

const warnaStatus = {
    belum_bayar: 'bg-red-100 text-red-700',
    menunggu_verifikasi: 'bg-amber-100 text-amber-800',
    lunas: 'bg-emerald-100 text-emerald-700',
};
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

            <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div class="k-card lg:col-span-2">
                    <h2 class="mb-2 font-semibold">Pemasukan Tagihan Lunas (6 Bulan Terakhir)</h2>
                    <BarChart :label="grafik.label" :jumlah="grafik.jumlah" judul="Pemasukan Lunas (Rp)" />
                </div>
                <div class="k-card">
                    <h2 class="mb-2 font-semibold">Status Seluruh Tagihan</h2>
                    <PieChart :label="grafikStatus.label" :jumlah="grafikStatus.jumlah" />
                </div>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="k-card overflow-x-auto p-0">
                    <h2 class="px-3 pt-3 font-semibold">Ringkasan Hunian per Lantai</h2>
                    <table class="mt-2 min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="k-th">Lantai</th>
                                <th class="k-th">Kamar</th>
                                <th class="k-th">Kapasitas</th>
                                <th class="k-th">Terisi</th>
                                <th class="k-th">Sisa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="l in hunianLantai" :key="l.lantai">
                                <td class="k-td">{{ l.lantai }}</td>
                                <td class="k-td">{{ l.jumlah_kamar }}</td>
                                <td class="k-td">{{ l.kapasitas }}</td>
                                <td class="k-td">{{ l.terisi }}</td>
                                <td class="k-td">{{ l.kapasitas - l.terisi }}</td>
                            </tr>
                            <tr v-if="!hunianLantai.length">
                                <td colspan="5" class="k-td text-center text-gray-400">Belum ada data kamar.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="k-card overflow-x-auto p-0">
                    <div class="flex items-center justify-between px-3 pt-3">
                        <h2 class="font-semibold">Tagihan Belum Lunas Terdekat</h2>
                        <Link :href="route('bills.index')" class="text-xs text-teal-700 underline">Lihat semua</Link>
                    </div>
                    <table class="mt-2 min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="k-th">Penghuni</th>
                                <th class="k-th">Kamar</th>
                                <th class="k-th">Periode</th>
                                <th class="k-th">Nominal</th>
                                <th class="k-th">Jatuh Tempo</th>
                                <th class="k-th">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="t in tagihanTerdekat" :key="t.id">
                                <td class="k-td">{{ t.penghuni }}</td>
                                <td class="k-td">{{ t.kamar }}</td>
                                <td class="k-td">{{ t.periode }}</td>
                                <td class="k-td">{{ rupiah(t.nominal) }}</td>
                                <td class="k-td" :class="t.terlambat ? 'font-semibold text-red-600' : ''">{{ tanggal(t.jatuh_tempo) }}</td>
                                <td class="k-td">{{ labelStatus[t.status] ?? t.status }}</td>
                            </tr>
                            <tr v-if="!tagihanTerdekat.length">
                                <td colspan="6" class="k-td text-center text-gray-400">Semua tagihan sudah lunas.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>

        <template v-else>
            <div v-if="!profil" class="k-card border-l-4 border-l-red-500 text-sm text-red-700">
                Akun Anda belum terhubung dengan data penghuni. Hubungi pemilik kos.
            </div>

            <template v-else>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="k-card border-l-4 border-l-teal-700">
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Kamar Anda</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ profil.room?.kode_kamar ?? '-' }}</p>
                        <p class="mt-1 text-xs text-gray-500">Status hunian aktif</p>
                    </div>

                    <div class="k-card border-l-4 border-l-red-500">
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Tagihan Belum Lunas</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ statistik?.tagihan_aktif ?? 0 }}</p>
                        <p class="mt-1 text-xs text-gray-500">Cek menu Data Tagihan</p>
                    </div>

                    <div class="k-card border-l-4 border-l-amber-500">
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Keluhan Aktif</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ statistik?.keluhan_aktif ?? 0 }}</p>
                        <p class="mt-1 text-xs text-gray-500">Menunggu / diproses</p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <div class="k-card overflow-x-auto p-0 lg:col-span-2">
                        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                            <h2 class="text-sm font-semibold text-gray-800">Ringkasan Tagihan Terakhir</h2>
                            <Link :href="route('bills.index')" class="text-xs font-medium text-teal-700 hover:underline">
                                Lihat semua
                            </Link>
                        </div>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="k-th">Periode</th>
                                    <th class="k-th">Nominal</th>
                                    <th class="k-th">Jatuh Tempo</th>
                                    <th class="k-th">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="t in tagihanTerdekat ?? []" :key="t.id" class="hover:bg-slate-50/70">
                                    <td class="k-td font-medium text-gray-800">{{ t.periode }}</td>
                                    <td class="k-td">{{ rupiah(t.nominal) }}</td>
                                    <td class="k-td" :class="t.terlambat ? 'font-semibold text-red-600' : ''">
                                        {{ tanggal(t.jatuh_tempo) }}
                                    </td>
                                    <td class="k-td">
                                        <span
                                            class="rounded-full px-2 py-0.5 text-xs font-medium"
                                            :class="warnaStatus[t.status] ?? 'bg-gray-100 text-gray-700'"
                                        >
                                            {{ labelStatus[t.status] ?? t.status }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!(tagihanTerdekat && tagihanTerdekat.length)">
                                    <td colspan="4" class="k-td text-center text-gray-400">Belum ada riwayat tagihan.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="k-card">
                        <div class="mb-3 flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-gray-800">Status Tagihan Anda</h2>
                            <span class="text-xs text-gray-400">Personal</span>
                        </div>
                        <PieChart
                            v-if="grafikStatus?.label?.length"
                            :label="grafikStatus.label"
                            :jumlah="grafikStatus.jumlah"
                        />
                        <p v-else class="py-8 text-center text-xs text-gray-400">Belum ada data grafik.</p>
                    </div>
                </div>
            </template>
        </template>
    </KosLayout>
</template>