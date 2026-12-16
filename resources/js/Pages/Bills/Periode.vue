<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { rupiah, tanggal } from '@/format';
 
const props = defineProps({
    bills: Object,
    filters: Object,
});
 
const namaBulan = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
 
const statusFilter = ref(props.filters?.status ?? 'semua');
const q = ref(props.filters?.q ?? '');
const sedangMencari = ref(false);
 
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
 
const rekapParams = computed(() => ({
    bulan: props.filters?.bulan,
    tahun: props.filters?.tahun,
    status: statusFilter.value,
    q: q.value.trim() || undefined,
}));
 
const hrefRekapPdf = computed(() => route('bills.periode.pdf', rekapParams.value));
const hrefRekapDownload = computed(() =>
    route('bills.periode.pdf', { ...rekapParams.value, download: 1 })
);
 
let searchTimer = null;
let isFirstRun = true;
 
function terapkanFilter() {
    sedangMencari.value = true;
    router.get(
        route('bills.periode'),
        {
            bulan: props.filters?.bulan,
            tahun: props.filters?.tahun,
            status: statusFilter.value,
            q: q.value.trim() || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => {
                sedangMencari.value = false;
            },
        }
    );
}
 
watch(q, () => {
    if (isFirstRun) {
        isFirstRun = false;
        return;
    }
    clearTimeout(searchTimer);
    sedangMencari.value = true;
    searchTimer = setTimeout(() => {
        terapkanFilter();
    }, 350);
});
 
watch(statusFilter, () => {
    clearTimeout(searchTimer);
    terapkanFilter();
});
 
onBeforeUnmount(() => {
    clearTimeout(searchTimer);
});
 
function normalisasiWa(noHp) {
    if (!noHp) return null;
    let digits = String(noHp).replace(/\D/g, '');
    if (digits.startsWith('0')) {
        digits = '62' + digits.slice(1);
    } else if (digits.startsWith('8')) {
        digits = '62' + digits;
    }
    return digits.length >= 10 && digits.length <= 15 ? digits : null;
}
 
function linkWaTagihan(b) {
    if (b.status === 'lunas') return null;
 
    const nomor = normalisasiWa(b.tenant?.no_hp);
    if (!nomor) return null;
 
    const nama = b.tenant?.nama ?? 'Penghuni';
    const kamar = b.room?.kode_kamar ?? '-';
    const periode = `${String(b.bulan).padStart(2, '0')}/${b.tahun}`;
    const nominal = rupiah(b.nominal);
    const tempo = tanggal(b.jatuh_tempo);
 
    const kalimatStatus =
        b.status === 'menunggu_verifikasi'
            ? 'Bukti pembayaran Anda sedang kami verifikasi.'
            : `Mohon pembayarannya sebelum jatuh tempo (*${tempo}*).`;
 
    const pesan =
        `Halo ${nama}, pengingat tagihan kos *KosanKu* kamar *${kamar}* ` +
        `periode *${periode}* sebesar *${nominal}*. ${kalimatStatus} Terima kasih.`;
 
    return `https://wa.me/${nomor}?text=${encodeURIComponent(pesan)}`;
}
 
function lunas(b) {
    const cara = b.bukti_bayar ? 'transfer (bukti sudah diunggah)' : 'tunai';
    const namaPenghuni = b.tenant?.nama ?? '-';
    if (confirm(`Tandai tagihan ${namaPenghuni} lunas via ${cara}?`)) {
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
    if (confirm(`Hapus tagihan ${namaPenghuni}?`)) {
        router.delete(route('bills.destroy', b.id), { preserveScroll: true });
    }
}
 
function nomorBaris(idx) {
    return (props.bills?.from ?? 1) + idx;
}
</script>
 
<template>
    <KosLayout :judul="`Tagihan Periode ${namaBulan[(filters?.bulan ?? 1) - 1]} ${filters?.tahun ?? ''}`">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <select v-model="statusFilter" class="k-input">
                    <option value="semua">Semua Status</option>
                    <option value="belum_bayar">Belum Bayar</option>
                    <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                    <option value="lunas">Lunas</option>
                </select>
                <input
                    v-model="q"
                    type="search"
                    class="k-input"
                    placeholder="Cari kode / nama / HP..."
                />
                <span v-if="sedangMencari" class="text-xs text-teal-700">Mencari...</span>
            </div>
 
            <div class="flex flex-wrap gap-2">
                <a :href="hrefRekapPdf" target="_blank" rel="noopener" class="k-btn-light">
                    Export PDF
                </a>
                <a :href="hrefRekapDownload" class="k-btn-light">
                    Unduh Rekap
                </a>
                <Link :href="route('bills.index')" class="k-btn-light">← Kembali</Link>
            </div>
        </div>
 
        <div class="k-card overflow-x-auto p-0">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="k-th w-12">No</th>
                        <th class="k-th">Penghuni</th>
                        <th class="k-th">Kamar</th>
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
                        <td class="k-td">
                            {{ b.tenant?.kode_penghuni ? `${b.tenant.kode_penghuni} - ` : '' }}{{ b.tenant?.nama ?? '-' }}
                        </td>
                        <td class="k-td">{{ b.room?.kode_kamar ?? '-' }}</td>
                        <td class="k-td whitespace-nowrap">{{ rupiah(b.nominal) }}</td>
                        <td class="k-td whitespace-nowrap">{{ tanggal(b.jatuh_tempo) }}</td>
                        <td class="k-td whitespace-nowrap">
                            <span class="rounded-full px-2 py-0.5 text-xs" :class="warnaStatus[b.status]">
                                {{ labelStatus[b.status] }}
                            </span>
                            <span v-if="b.status === 'lunas' && b.tanggal_bayar" class="ml-1 text-xs text-gray-500">
                                ({{ tanggal(b.tanggal_bayar) }})
                            </span>
                        </td>
                        <td class="k-td">
                            <a
                                v-if="b.bukti_bayar"
                                :href="`/storage/${b.bukti_bayar}`"
                                target="_blank"
                                class="text-teal-700 underline"
                            >
                                Lihat
                            </a>
                            <span v-else class="text-gray-400">-</span>
                        </td>
                        <td class="k-td whitespace-nowrap">
                            <div class="flex flex-wrap items-center gap-1">
                                <template v-if="b.status !== 'lunas'">
                                    <a
                                        v-if="linkWaTagihan(b)"
                                        :href="linkWaTagihan(b)"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="k-btn-light k-btn-sm"
                                        title="Kirim pengingat tagihan via WhatsApp"
                                    >
                                        WA
                                    </a>
                                    <span
                                        v-else
                                        class="px-1.5 text-xs text-gray-400"
                                        title="No. HP penghuni kosong atau tidak valid"
                                    >
                                        -
                                    </span>
                                </template>
                                <button v-if="b.status !== 'lunas'" class="k-btn k-btn-sm" @click="lunas(b)">
                                    {{ b.bukti_bayar ? 'Tandai Lunas' : 'Lunas Tunai' }}
                                </button>
                                <button v-if="b.status === 'menunggu_verifikasi'" class="k-btn-danger k-btn-sm" @click="tolak(b)">
                                    Tolak
                                </button>
                                <button v-if="b.status === 'belum_bayar'" class="k-btn-light k-btn-sm" @click="hapus(b)">
                                    Hapus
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
                    <tr v-if="!bills.data?.length">
                        <td colspan="8" class="k-td text-center text-gray-400">
                            {{ sedangMencari ? 'Mencari data tagihan...' : 'Tidak ada tagihan pada periode ini.' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
 
        <Pagination :links="bills.links" />
    </KosLayout>
</template>
