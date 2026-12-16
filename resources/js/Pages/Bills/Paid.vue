<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { rupiah, tanggal } from '@/format';
 
const props = defineProps({
    bills: Object,
    filters: { type: Object, default: () => ({ q: '' }) },
});
 
const q = ref(props.filters?.q ?? '');
let timer = null;
 
watch(q, (nilai) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            route('bills.lunas-index'),
            { q: nilai.trim() || undefined },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    }, 350);
});
 
function nomorBaris(idx) {
    return (props.bills?.from ?? 1) + idx;
}
</script>
 
<template>
    <KosLayout judul="Pembayaran Lunas">
        <div class="mb-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <input
                v-model="q"
                type="search"
                class="k-input md:max-w-xs"
                placeholder="Cari kode atau nama penghuni..."
            />
            <Link :href="route('bills.index')" class="k-btn-light">← Data Tagihan</Link>
        </div>
 
        <div class="k-card overflow-x-auto p-0">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="k-th w-12">No</th>
                        <th class="k-th">Penghuni</th>
                        <th class="k-th">Kamar</th>
                        <th class="k-th">Bulan/Tahun</th>
                        <th class="k-th">Tagihan</th>
                        <th class="k-th">Status</th>
                        <th class="k-th">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="(b, idx) in bills.data" :key="b.id">
                        <td class="k-td">{{ nomorBaris(idx) }}</td>
                        <td class="k-td font-medium">
                            {{ b.tenant?.kode_penghuni ? `${b.tenant.kode_penghuni} - ` : '' }}{{ b.tenant?.nama ?? '-' }}
                        </td>
                        <td class="k-td">{{ b.room?.kode_kamar ?? '-' }}</td>
                        <td class="k-td whitespace-nowrap">
                            {{ String(b.bulan).padStart(2, '0') }} / {{ b.tahun }}
                        </td>
                        <td class="k-td whitespace-nowrap">{{ rupiah(b.nominal) }}</td>
                        <td class="k-td whitespace-nowrap">
                            <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-700">Lunas</span>
                            <span v-if="b.tanggal_bayar" class="ml-1 text-xs text-gray-500">
                                ({{ tanggal(b.tanggal_bayar) }})
                            </span>
                        </td>
                        <td class="k-td whitespace-nowrap">
                            <a
                                :href="route('bills.pdf', b.id)"
                                target="_blank"
                                rel="noopener"
                                class="k-btn k-btn-sm"
                            >
                                PDF
                            </a>
                        </td>
                    </tr>
                    <tr v-if="!bills.data?.length">
                        <td colspan="7" class="k-td text-center text-gray-400">Belum ada pembayaran lunas.</td>
                    </tr>
                </tbody>
            </table>
        </div>
 
        <Pagination :links="bills.links" />
    </KosLayout>
</template>
