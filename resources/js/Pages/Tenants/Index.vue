<script setup>
import { reactive, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { tanggal } from '@/format';

const props = defineProps({
    tenants: Object,
    rooms: Array,
    filters: { type: Object, default: () => ({ q: '' }) },
});

const q = ref(props.filters?.q ?? '');
const kamar = ref(props.filters?.room_id ? Number(props.filters.room_id) : '');
const status = ref(props.filters?.status ?? '');
const mencari = ref(false);
let timer = null;

watch([q, kamar, status], () => {
    clearTimeout(timer);
    mencari.value = true;
    timer = setTimeout(() => {
        router.get(
            route('tenants.index'),
            { q: q.value.trim() || undefined, room_id: kamar.value || undefined, status: status.value || undefined },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => {
                    mencari.value = false;
                },
            }
        );
    }, 350);
});

const tujuan = reactive({}); // id penghuni => id kamar tujuan

const kamarTersedia = (t) => props.rooms.filter((r) => r.sisa_slot > 0 && r.id !== t.room_id);

function nomorBaris(idx) {
    return (props.tenants.from ?? 1) + idx;
}

function pindah(t) {
    if (!tujuan[t.id]) return;
    router.patch(
        route('tenants.pindah', t.id),
        { room_id: tujuan[t.id] },
        { preserveScroll: true, onSuccess: () => delete tujuan[t.id] }
    );
}

function checkout(t) {
    if (confirm('Check-out ' + t.nama + '? Slot kamar akan dikosongkan.')) {
        router.patch(route('tenants.checkout', t.id), {}, { preserveScroll: true });
    }
}

function checkin(t) {
    if (!tujuan[t.id]) return;
    router.patch(
        route('tenants.checkin', t.id),
        { room_id: tujuan[t.id] },
        { preserveScroll: true, onSuccess: () => delete tujuan[t.id] }
    );
}

function hapus(t) {
    if (confirm('Hapus permanen data ' + t.nama + ' beserta akun login dan tagihannya? Log riwayat tetap tersimpan.')) {
        router.delete(route('tenants.destroy', t.id), { preserveScroll: true });
    }
}
</script>

<template>
    <KosLayout judul="Data Penghuni">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <input
                    v-model="q"
                    type="search"
                    class="k-input max-w-xs"
                    placeholder="Cari kode, nama, NIK, HP, atau kamar..."
                />
                <select v-model="kamar" class="k-input w-40">
                    <option value="">Semua kamar</option>
                    <option v-for="r in rooms" :key="r.id" :value="r.id">{{ r.kode_kamar }}</option>
                </select>
                <select v-model="status" class="k-input w-36">
                    <option value="">Semua status</option>
                    <option value="aktif">Aktif</option>
                    <option value="keluar">Keluar</option>
                </select>
                <span v-if="mencari" class="text-xs text-teal-700">Mencari...</span>
            </div>
            <Link :href="route('tenants.create')" class="k-btn">+ Tambah Penghuni</Link>
        </div>

        <div class="k-card overflow-x-auto p-0">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="k-th w-12">No</th>
                        <th class="k-th">Kode</th>
                        <th class="k-th">Nama</th>
                        <th class="k-th">NIK</th>
                        <th class="k-th">Alamat</th>
                        <th class="k-th">No HP</th>
                        <th class="k-th">Kamar</th>
                        <th class="k-th">Registrasi</th>
                        <th class="k-th">Status</th>
                        <th class="k-th">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="(t, idx) in tenants.data" :key="t.id">
                        <td class="k-td">{{ nomorBaris(idx) }}</td>
                        <td class="k-td">{{ t.kode_penghuni }}</td>
                        <td class="k-td">
                            <div class="flex items-center gap-2">
                                <img v-if="t.foto" :src="`/storage/${t.foto}`" class="h-8 w-8 rounded-full object-cover" alt="" />
                                <span class="font-medium">{{ t.nama }}</span>
                            </div>
                        </td>
                        <td class="k-td">{{ t.nik }}</td>
                        <td class="k-td">{{ t.alamat ?? t.alamat_asal ?? '-' }}</td>
                        <td class="k-td whitespace-nowrap">{{ t.no_hp ?? t.telepon ?? '-' }}</td>
                        <td class="k-td">{{ t.room?.kode_kamar ?? '-' }}</td>
                        <td class="k-td whitespace-nowrap">{{ tanggal(t.tgl_registrasi) }}</td>
                        <td class="k-td">
                            <span
                                class="rounded-full px-2 py-0.5 text-xs"
                                :class="t.status_aktif === 'aktif' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'"
                            >
                                {{ t.status_aktif }}
                            </span>
                        </td>
                        <td class="k-td">
                            <div class="flex flex-wrap items-center gap-1">
                                <Link :href="route('tenants.edit', t.id)" class="k-btn-light k-btn-sm">Edit</Link>

                                <template v-if="t.status_aktif === 'aktif'">
                                    <select v-model="tujuan[t.id]" class="rounded border-gray-300 py-1 text-xs">
                                        <option :value="undefined">Pindah ke...</option>
                                        <option v-for="r in kamarTersedia(t)" :key="r.id" :value="r.id">
                                            {{ r.kode_kamar }} (sisa {{ r.sisa_slot }})
                                        </option>
                                    </select>
                                    <button class="k-btn k-btn-sm" :disabled="!tujuan[t.id]" @click="pindah(t)">Pindah</button>
                                    <button class="k-btn-danger k-btn-sm" @click="checkout(t)">Check-out</button>
                                </template>
                                <template v-else>
                                    <select v-model="tujuan[t.id]" class="rounded border-gray-300 py-1 text-xs">
                                        <option :value="undefined">Pilih kamar...</option>
                                        <option v-for="r in rooms.filter((r) => r.sisa_slot > 0)" :key="r.id" :value="r.id">
                                            {{ r.kode_kamar }} (sisa {{ r.sisa_slot }})
                                        </option>
                                    </select>
                                    <button class="k-btn k-btn-sm" :disabled="!tujuan[t.id]" @click="checkin(t)">Check-in</button>
                                    <button class="k-btn-danger k-btn-sm" @click="hapus(t)">Hapus</button>
                                </template>
                                <Link :href="route('activities.index', { tenant_id: t.id })" class="k-btn-light k-btn-sm">Riwayat</Link>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!tenants.data.length">
                        <td colspan="10" class="k-td text-center text-gray-400">
                            {{ q.trim() ? 'Data penghuni tidak ditemukan.' : 'Belum ada data penghuni.' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="tenants.links" />
    </KosLayout>
</template>
