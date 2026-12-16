<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { rupiah, tanggal } from '@/format';
 
const props = defineProps({
    bills: Object,
    filterStatus: String,
    bulanDefault: Number,
    tahunDefault: Number,
});
 
const isAdmin = computed(() => usePage().props.auth.user.role === 'admin');
 
const namaBulan = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
 
const tab = [
    { k: 'semua', l: 'Semua' },
    { k: 'belum_bayar', l: 'Belum Bayar' },
    { k: 'menunggu_verifikasi', l: 'Menunggu Verifikasi' },
    { k: 'lunas', l: 'Lunas' },
];
const hrefTab = (k) => (k === 'semua' ? route('bills.index') : route('bills.index', { status: k }));
 
const labelStatus = { belum_bayar: 'Belum bayar', menunggu_verifikasi: 'Menunggu verifikasi', lunas: 'Lunas' };
const warnaStatus = {
    belum_bayar: 'bg-red-100 text-red-700',
    menunggu_verifikasi: 'bg-yellow-100 text-yellow-800',
    lunas: 'bg-green-100 text-green-700',
};
 
const nomorBaris = (idx) => (props.bills?.from ?? 1) + idx;
 
// ---- Admin: pilih periode untuk lihat tagihan ----
const periode = ref({
    bulan: props.bulanDefault ?? new Date().getMonth() + 1,
    tahun: props.tahunDefault ?? new Date().getFullYear(),
});
 
function lihatTagihan() {
    router.get(route('bills.periode'), {
        bulan: periode.value.bulan,
        tahun: periode.value.tahun,
    });
}
 
// ---- Admin: aksi per tagihan (PATCH / DELETE) ----
function lunas(b) {
    const cara = b.bukti_bayar ? 'transfer (bukti sudah diunggah)' : 'tunai';
    const namaPenghuni = b.tenant?.nama ?? '-';
    if (confirm('Tandai tagihan ' + b.periode + ' milik ' + namaPenghuni + ' lunas via ' + cara + '?')) {
        router.patch(route('bills.lunas', b.id), {}, { preserveScroll: true });
    }
}
function tolak(b) {
    const catatan = prompt('Alasan penolakan bukti pembayaran:');
    if (catatan) {
        router.patch(route('bills.tolak', b.id), { catatan_admin: catatan }, { preserveScroll: true });
    }
}
function hapus(b) {
    const namaPenghuni = b.tenant?.nama ?? '-';
    if (confirm('Hapus tagihan ' + b.periode + ' milik ' + namaPenghuni + '?')) {
        router.delete(route('bills.destroy', b.id), { preserveScroll: true });
    }
}
 
// ---- Penghuni: unggah bukti transfer dengan pratinjau ----
const target = ref(null);
const preview = ref(null);
const unggah = useForm({ bukti_bayar: null });
 
function bukaUnggah(b) {
    target.value = b;
    preview.value = null;
    unggah.reset();
    unggah.clearErrors();
}
function pilihBukti(e) {
    const file = e.target.files[0] ?? null;
    unggah.bukti_bayar = file;
    preview.value = file ? URL.createObjectURL(file) : null;
}
function kirimBukti() {
    unggah.post(route('bills.bukti', target.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            target.value = null;
            preview.value = null;
            unggah.reset();
        },
    });
}
</script>
 
<template>
    <KosLayout :judul="filterStatus === 'lunas' ? 'Pembayaran Lunas' : 'Data Tagihan'">
        <!-- Admin: tombol buat tagihan terpisah + filter periode -->
        <div v-if="isAdmin" class="k-card mb-4 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <Link :href="route('bills.create')" class="k-btn">+ Buat Tagihan</Link>
            </div>
 
            <form @submit.prevent="lihatTagihan" class="grid grid-cols-1 gap-3 border-t pt-4 md:grid-cols-4 md:items-end">
                <div>
                    <label class="k-label">Bulan</label>
                    <select v-model="periode.bulan" class="k-input">
                        <option v-for="(n, i) in namaBulan" :key="i" :value="i + 1">
                            {{ String(i + 1).padStart(2, '0') }} - {{ n }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="k-label">Tahun</label>
                    <input v-model="periode.tahun" type="number" min="2020" max="2100" class="k-input" />
                </div>
                <div>
                    <button type="submit" class="k-btn w-full md:w-auto">Lihat Tagihan</button>
                </div>
            </form>
        </div>
 
        <!-- Filter status -->
        <div class="mb-3 flex flex-wrap gap-1">
            <Link
                v-for="t in tab"
                :key="t.k"
                :href="hrefTab(t.k)"
                class="rounded-full border px-3 py-1 text-xs"
                :class="filterStatus === t.k ? 'border-teal-700 bg-teal-700 text-white' : 'bg-white hover:bg-gray-50'"
            >
                {{ t.l }}
            </Link>
        </div>
 
        <!-- Panel unggah bukti (penghuni) -->
        <div v-if="target" class="k-card mb-4 max-w-xl space-y-3 border-teal-300">
            <p class="text-sm font-semibold">Unggah bukti transfer - {{ target.periode }} ({{ rupiah(target.nominal) }})</p>
            <input type="file" accept="image/png,image/jpeg" class="text-sm" @change="pilihBukti" />
            <img v-if="preview" :src="preview" class="h-40 rounded border object-contain" alt="Pratinjau bukti" />
            <p v-if="unggah.errors.bukti_bayar" class="k-error">{{ unggah.errors.bukti_bayar }}</p>
            <div class="flex gap-2">
                <button class="k-btn" :disabled="!unggah.bukti_bayar || unggah.processing" @click="kirimBukti">Kirim Bukti</button>
                <button class="k-btn-light" @click="target = null">Batal</button>
            </div>
        </div>
 
        <div class="k-card overflow-x-auto p-0">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="k-th w-12">No</th>
                        <th v-if="isAdmin" class="k-th">Penghuni</th>
                        <th class="k-th">Kamar</th>
                        <th class="k-th">Periode</th>
                        <th class="k-th">Nominal</th>
                        <th class="k-th">Jatuh Tempo</th>
                        <th class="k-th">Status</th>
                        <th class="k-th">Bukti</th>
                        <th class="k-th">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="(b, idx) in bills.data" :key="b.id">
                        <td class="k-td">{{ nomorBaris(idx) }}</td>
                        <td v-if="isAdmin" class="k-td">{{ b.tenant?.nama }}</td>
                        <td class="k-td">{{ b.room?.kode_kamar }}</td>
                        <td class="k-td">{{ b.periode }}</td>
                        <td class="k-td">{{ rupiah(b.nominal) }}</td>
                        <td class="k-td">
                            {{ tanggal(b.jatuh_tempo) }}
                            <span v-if="b.lewat_jatuh_tempo" class="block text-xs text-red-600">Lewat jatuh tempo</span>
                        </td>
                        <td class="k-td">
                            <span class="rounded-full px-2 py-0.5 text-xs" :class="warnaStatus[b.status]">{{ labelStatus[b.status] }}</span>
                            <span v-if="b.status === 'lunas'" class="block text-xs text-gray-500">
                                {{ tanggal(b.tanggal_bayar) }} ({{ b.metode_bayar }})
                            </span>
                            <span v-if="b.catatan_admin" class="block text-xs text-red-600">Ditolak: {{ b.catatan_admin }}</span>
                        </td>
                        <td class="k-td">
                            <a v-if="b.bukti_bayar" :href="`/storage/${b.bukti_bayar}`" target="_blank" class="text-teal-700 underline">Lihat</a>
                            <span v-else class="text-gray-400">-</span>
                        </td>
                        <td class="k-td">
                            <div v-if="isAdmin" class="flex flex-wrap gap-1">
                                <button v-if="b.status !== 'lunas'" class="k-btn k-btn-sm" @click="lunas(b)">
                                    {{ b.bukti_bayar ? 'Tandai Lunas' : 'Lunas Tunai' }}
                                </button>
                                <button v-if="b.status === 'menunggu_verifikasi'" class="k-btn-danger k-btn-sm" @click="tolak(b)">Tolak</button>
                                <button v-if="b.status === 'belum_bayar'" class="k-btn-light k-btn-sm" @click="hapus(b)">Hapus</button>
                                <a
                                    v-if="b.status === 'lunas'"
                                    :href="route('bills.pdf', b.id)"
                                    target="_blank"
                                    rel="noopener"
                                    class="k-btn-light k-btn-sm"
                                >
                                    PDF
                                </a>
                            </div>
                            <div v-else class="flex flex-wrap gap-1">
                                <button v-if="b.status !== 'lunas'" class="k-btn k-btn-sm" @click="bukaUnggah(b)">
                                    {{ b.status === 'menunggu_verifikasi' ? 'Ganti Bukti' : 'Unggah Bukti' }}
                                </button>
                                <a
                                    v-if="b.status === 'lunas'"
                                    :href="route('bills.pdf', b.id)"
                                    target="_blank"
                                    rel="noopener"
                                    class="k-btn-light k-btn-sm"
                                >
                                    PDF
                                </a>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!bills.data.length">
                        <td :colspan="isAdmin ? 9 : 8" class="k-td text-center text-gray-400">Tidak ada tagihan.</td>
                    </tr>
                </tbody>
            </table>
        </div>
 
        <Pagination :links="bills.links" />
    </KosLayout>
</template>
