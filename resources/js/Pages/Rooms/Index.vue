<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import KosLayout from '@/Layouts/KosLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { rupiah } from '@/format';

const props = defineProps({ rooms: Object, filters: Object });
const lantai = ref(props.filters?.lantai ?? '');
const status = ref(props.filters?.status ?? '');

const q = ref('');
const hasil = ref(null); // null = tampilkan data paginasi
const memuat = ref(false);
let timer = null;
let controller = null;

watch([lantai, status], () => {
    q.value = '';
    router.get(
        route('rooms.index'),
        { lantai: lantai.value || undefined, status: status.value || undefined },
        { preserveState: true, replace: true }
    );
});

watch(q, (nilai) => {
    clearTimeout(timer);
    if (controller) controller.abort(); // batalkan permintaan yang masih berjalan

    if (!nilai.trim()) {
        hasil.value = null;
        memuat.value = false;
        return;
    }

    memuat.value = true;
    timer = setTimeout(async () => {
        controller = new AbortController();
        try {
            const { data } = await axios.get(route('rooms.search'), {
                params: { q: nilai, lantai: lantai.value, status: status.value },
                signal: controller.signal,
            });
            hasil.value = data;
            memuat.value = false;
        } catch (e) {
            if (!axios.isCancel(e)) memuat.value = false;
        }
    }, 400);
});

const daftar = computed(() => hasil.value ?? props.rooms.data);

function nomorBaris(idx) {
    if (hasil.value) return idx + 1;
    return (props.rooms.from ?? 1) + idx;
}

function hapus(room) {
    if (confirm('Hapus kamar ' + room.kode_kamar + '?')) {
        router.delete(route('rooms.destroy', room.id), { preserveScroll: true });
    }
}
</script>

<template>
    <KosLayout judul="Data Kamar">
        <div class="mb-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <input v-model="q" type="search" class="k-input md:max-w-xs" placeholder="Cari kode atau fasilitas..." />
            <div class="flex gap-2">
                <select v-model="lantai" class="k-input w-40">
                    <option value="">Semua lantai</option>
                    <option value="1">Bawah (A)</option>
                    <option value="2">Atas (B)</option>
                </select>
                <select v-model="status" class="k-input w-36">
                    <option value="">Semua status</option>
                    <option value="tersedia">Tersedia</option>
                    <option value="penuh">Penuh</option>
                </select>
            </div>
            <Link :href="route('rooms.create')" class="k-btn">+ Tambah Kamar</Link>
        </div>

        <p v-if="memuat" class="mb-2 text-xs text-gray-500">Mencari...</p>
        <p v-else-if="hasil" class="mb-2 text-xs text-gray-500">Hasil pencarian: {{ hasil.length }} kamar (maks. 20).</p>

        <div class="k-card overflow-x-auto p-0">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="k-th w-12">No</th>
                        <th class="k-th">Foto</th>
                        <th class="k-th">Kode</th>
                        <th class="k-th">Lantai</th>
                        <th class="k-th">Fasilitas</th>
                        <th class="k-th">Terisi</th>
                        <th class="k-th">Tarif</th>
                        <th class="k-th">Status</th>
                        <th class="k-th">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="(r, idx) in daftar" :key="r.id">
                        <td class="k-td">{{ nomorBaris(idx) }}</td>
                        <td class="k-td">
                            <img v-if="r.foto" :src="`/storage/${r.foto}`" class="h-10 w-14 rounded object-cover" alt="" />
                            <span v-else class="text-gray-400">-</span>
                        </td>
                        <td class="k-td font-semibold">{{ r.kode_kamar }}</td>
                        <td class="k-td">{{ r.label_lantai }}</td>
                        <td class="k-td">{{ r.fasilitas || '-' }}</td>
                        <td class="k-td">{{ r.jumlah_penghuni_aktif }} / {{ r.kapasitas }}</td>
                        <td class="k-td">{{ rupiah(r.tarif_bulanan) }}</td>
                        <td class="k-td">
                            <span
                                class="rounded-full px-2 py-0.5 text-xs"
                                :class="r.status === 'penuh' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'"
                            >
                                {{ r.status }}
                            </span>
                        </td>
                        <td class="k-td space-x-1 whitespace-nowrap">
                            <Link :href="route('rooms.show', r.id)" class="k-btn k-btn-sm">Detail</Link>
                            <Link :href="route('rooms.edit', r.id)" class="k-btn-light k-btn-sm">Edit</Link>
                            <button class="k-btn-danger k-btn-sm" @click="hapus(r)">Hapus</button>
                        </td>
                    </tr>
                    <tr v-if="!daftar.length">
                        <td colspan="9" class="k-td text-center text-gray-400">Tidak ada data kamar.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination v-if="!hasil" :links="rooms.links" />
    </KosLayout>
</template>
