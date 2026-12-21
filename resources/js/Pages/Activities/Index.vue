<script setup>
import { computed, reactive, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({ logs: Object, filters: Object, jenisList: Object, tenants: Array, rooms: Array });
const isAdmin = computed(() => usePage().props.auth.user.role === 'admin');
const f = reactive({
    tenant_id: props.filters.tenant_id ? Number(props.filters.tenant_id) : '',
    room_id: props.filters.room_id ? Number(props.filters.room_id) : '',
    jenis: props.filters.jenis ?? '',
    dari: props.filters.dari ?? '',
    sampai: props.filters.sampai ?? '',
});

watch(f, () => {
    const params = Object.fromEntries(Object.entries(f).filter(([, v]) => v !== ''));
    router.get(route('activities.index'), params, { preserveState: true, replace: true });
});

const waktu = (w) => new Date(w).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <KosLayout :judul="isAdmin ? 'Riwayat Semua Penghuni' : 'Riwayat Saya'">
        <div class="mb-4 grid gap-2 md:grid-cols-5">
            <select v-if="isAdmin" v-model="f.tenant_id" class="k-input">
                <option value="">Semua penghuni</option>
                <option v-for="t in tenants" :key="t.id" :value="t.id">{{ t.nama }}</option>
            </select>
            <select v-if="isAdmin" v-model="f.room_id" class="k-input">
                <option value="">Semua kamar</option>
                <option v-for="r in rooms" :key="r.id" :value="r.id">{{ r.kode_kamar }}</option>
            </select>
            <select v-model="f.jenis" class="k-input">
                <option value="">Semua kejadian</option>
                <option v-for="(label, key) in jenisList" :key="key" :value="key">{{ label }}</option>
            </select>
            <input v-model="f.dari" type="date" class="k-input" title="Dari tanggal" />
            <input v-model="f.sampai" type="date" class="k-input" title="Sampai tanggal" />
        </div>

        <div class="k-card overflow-x-auto p-0">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="k-th">Waktu</th>
                        <th v-if="isAdmin" class="k-th">Penghuni</th>
                        <th class="k-th">Kamar</th>
                        <th class="k-th">Kejadian</th>
                        <th class="k-th">Keterangan</th>
                        <th class="k-th">Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="l in logs.data" :key="l.id">
                        <td class="k-td whitespace-nowrap">{{ waktu(l.created_at) }}</td>
                        <td v-if="isAdmin" class="k-td">{{ l.nama_penghuni ?? '-' }}</td>
                        <td class="k-td">{{ l.kode_kamar ?? '-' }}</td>
                        <td class="k-td font-medium">{{ jenisList[l.jenis] ?? l.jenis }}</td>
                        <td class="k-td">{{ l.keterangan }}</td>
                        <td class="k-td">{{ l.pelaku }}</td>
                    </tr>
                    <tr v-if="!logs.data.length">
                        <td colspan="6" class="k-td text-center text-gray-400">Belum ada riwayat.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="logs.links" />
    </KosLayout>
</template>
