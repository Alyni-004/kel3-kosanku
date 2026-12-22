<script setup>
import { computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { rupiah, tanggal } from '@/format';

const props = defineProps({ bills: Object, filters: Object, ringkasan: Object });

// Nilai di form; baru dipakai setelah tombol Tampilkan ditekan
const form = reactive({
    dari: props.filters.dari,
    sampai: props.filters.sampai,
    dasar: props.filters.dasar,
    status: props.filters.status,
    q: props.filters.q,
});

const labelStatus = {
    belum_bayar: 'Belum bayar',
    menunggu_verifikasi: 'Menunggu verifikasi',
    lunas: 'Lunas',
};
const warnaStatus = {
    belum_bayar: 'bg-red-100 text-red-700',
    menunggu_verifikasi: 'bg-yellow-100 text-yellow-800',
    lunas: 'bg-green-100 text-green-700',
};

function tampilkan() {
    router.get(route('reports.index'), { ...form, q: form.q.trim() || undefined }, { preserveState: true });
}

// Tombol unduh memakai filter yang sedang tampil (props), sehingga sama dengan pratinjau.
// Memakai tag <a>, bukan <Link>, karena ini unduhan berkas.
const paramUnduh = computed(() => ({ ...props.filters, q: props.filters.q || undefined }));
const hrefPdf = computed(() => route('reports.pdf', paramUnduh.value));
const hrefExcel = computed(() => route('reports.excel', paramUnduh.value));

const nomorBaris = (idx) => (props.bills?.from ?? 1) + idx;
</script>

<template>
    <KosLayout judul="Laporan Tagihan">
        <form class="k-card mb-4 grid gap-3 md:grid-cols-6" @submit.prevent="tampilkan">
            <label class="text-xs text-gray-600">
                Dari tanggal
                <input v-model="form.dari" type="date" class="k-input mt-1 w-full" required />
            </label>
            <label class="text-xs text-gray-600">
                Sampai tanggal
                <input v-model="form.sampai" type="date" :min="form.dari" class="k-input mt-1 w-full" required />
            </label>
            <label class="text-xs text-gray-600">
                Berdasarkan
                <select v-model="form.dasar" class="k-input mt-1 w-full">
                    <option value="jatuh_tempo">Jatuh tempo</option>
                    <option value="tanggal_bayar">Tanggal bayar</option>
                </select>
            </label>
            <label class="text-xs text-gray-600">
                Status
                <select v-model="form.status" class="k-input mt-1 w-full">
                    <option value="semua">Semua status</option>
                    <option value="belum_bayar">Belum bayar</option>
                    <option value="menunggu_verifikasi">Menunggu verifikasi</option>
                    <option value="lunas">Lunas</option>
                </select>
            </label>
            <label class="text-xs text-gray-600">
                Cari penghuni
                <input v-model="form.q" type="search" class="k-input mt-1 w-full" placeholder="Kode / nama / HP" />
            </label>
            <div class="flex items-end">
                <button type="submit" class="k-btn w-full">Tampilkan</button>
            </div>
        </form>

        <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="k-card border-l-4 border-l-blue-500">
                <p class="text-xs text-gray-500">Jumlah Tagihan</p>
                <p class="text-xl font-bold">{{ ringkasan.jumlah }}</p>
                <p class="text-xs text-gray-500">{{ rupiah(ringkasan.total_nominal) }}</p>
            </div>
            <div class="k-card border-l-4 border-l-green-500">
                <p class="text-xs text-gray-500">Lunas</p>
                <p class="text-xl font-bold">{{ rupiah(ringkasan.total_lunas) }}</p>
                <p class="text-xs text-gray-500">Tunai {{ rupiah(ringkasan.total_tunai) }} | Transfer {{ rupiah(ringkasan.total_transfer) }}</p>
            </div>
            <div class="k-card border-l-4 border-l-yellow-500">
                <p class="text-xs text-gray-500">Menunggu Verifikasi</p>
                <p class="text-xl font-bold">{{ rupiah(ringkasan.total_menunggu) }}</p>
            </div>
            <div class="k-card border-l-4 border-l-red-500">
                <p class="text-xs text-gray-500">Belum Bayar</p>
                <p class="text-xl font-bold">{{ rupiah(ringkasan.total_belum) }}</p>
            </div>
        </div>

        <div class="mb-3 flex flex-wrap items-center gap-2">
            <a :href="hrefPdf" target="_blank" rel="noopener" class="k-btn-light">Export PDF</a>
            <a :href="hrefExcel" class="k-btn-light">Export Excel</a>
            <span class="text-xs text-gray-500">
                Periode {{ tanggal(filters.dari) }} s.d. {{ tanggal(filters.sampai) }}
                ({{ filters.dasar === 'tanggal_bayar' ? 'tanggal bayar' : 'jatuh tempo' }})
            </span>
        </div>

        <div class="k-card overflow-x-auto p-0">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="k-th">No</th>
                        <th class="k-th">Penghuni</th>
                        <th class="k-th">Kamar</th>
                        <th class="k-th">Periode</th>
                        <th class="k-th">Nominal</th>
                        <th class="k-th">Jatuh Tempo</th>
                        <th class="k-th">Status</th>
                        <th class="k-th">Metode</th>
                        <th class="k-th">Tgl Bayar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="(b, idx) in bills.data" :key="b.id">
                        <td class="k-td">{{ nomorBaris(idx) }}</td>
                        <td class="k-td">{{ b.tenant?.nama ?? '-' }}</td>
                        <td class="k-td">{{ b.room?.kode_kamar ?? '-' }}</td>
                        <td class="k-td">{{ b.periode }}</td>
                        <td class="k-td">{{ rupiah(b.nominal) }}</td>
                        <td class="k-td">{{ tanggal(b.jatuh_tempo) }}</td>
                        <td class="k-td">
                            <span class="rounded-full px-2 py-0.5 text-xs" :class="warnaStatus[b.status]">{{ labelStatus[b.status] }}</span>
                        </td>
                        <td class="k-td">{{ b.metode_bayar ?? '-' }}</td>
                        <td class="k-td">{{ tanggal(b.tanggal_bayar) }}</td>
                    </tr>
                    <tr v-if="!bills.data.length">
                        <td colspan="9" class="k-td text-center text-gray-400">Tidak ada tagihan pada rentang ini.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="bills.links" />
    </KosLayout>
</template>