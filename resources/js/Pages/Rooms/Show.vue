<script setup>
import { Link } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import { tanggal } from '@/format';

defineProps({ room: Object, penghuni: Array, riwayat: Array, log: Array });
</script>

<template>
    <KosLayout :judul="`Detail Kamar ${room.kode_kamar}`">
        <Link :href="route('rooms.index')" class="k-btn-light k-btn-sm">Kembali</Link>
        <p class="mt-3 text-sm text-gray-600">
            {{ room.label_lantai }} | Terisi {{ room.jumlah_penghuni_aktif }} / {{ room.kapasitas }} | {{ room.fasilitas || '-' }}
        </p>

        <h2 class="mb-2 mt-5 font-semibold">Penghuni Sekarang</h2>
        <div class="grid gap-3 sm:grid-cols-3">
            <div v-for="p in penghuni" :key="p.id" class="k-card text-center">
                <img v-if="p.foto" :src="`/storage/${p.foto}`" class="mx-auto h-24 w-24 rounded-full object-cover" :alt="p.nama" />
                <div v-else class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-teal-100 text-2xl font-bold text-teal-800">
                    {{ p.nama.charAt(0) }}
                </div>
                <p class="mt-2 font-medium">{{ p.nama }}</p>
                <p class="text-xs text-gray-500">{{ p.kode_penghuni }} | {{ p.no_hp }}</p>
            </div>
            <p v-if="!penghuni.length" class="text-sm text-gray-400">Kamar kosong.</p>
        </div>

        <h2 class="mb-2 mt-6 font-semibold">Riwayat Penghuni Kamar</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr><th class="k-th">Nama</th><th class="k-th">Masuk</th><th class="k-th">Keluar</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="h in riwayat" :key="h.id">
                        <td class="k-td">{{ h.nama_penghuni }}</td>
                        <td class="k-td">{{ tanggal(h.tanggal_masuk) }}</td>
                        <td class="k-td">{{ h.tanggal_keluar ? tanggal(h.tanggal_keluar) : 'Masih tinggal' }}</td>
                    </tr>
                    <tr v-if="!riwayat.length"><td colspan="3" class="k-td text-center text-gray-400">Belum ada riwayat.</td></tr>
                </tbody>
            </table>
        </div>

        <h2 class="mb-2 mt-6 font-semibold">Log Kamar (15 terbaru)</h2>
        <ul class="space-y-1 text-sm">
            <li v-for="l in log" :key="l.id">
                <span class="text-gray-500">{{ new Date(l.created_at).toLocaleDateString('id-ID') }}</span>
                - {{ l.nama_penghuni ? l.nama_penghuni + ': ' : '' }}{{ l.keterangan }}
            </li>
        </ul>
        <Link :href="route('activities.index', { room_id: room.id })" class="mt-3 inline-block text-sm text-teal-700 underline">
            Lihat seluruh log kamar ini
        </Link>
    </KosLayout>
</template>
