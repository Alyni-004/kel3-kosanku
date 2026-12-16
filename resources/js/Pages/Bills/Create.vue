<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
 
const props = defineProps({
    bulanDefault: { type: Number, default: 1 },
    tahunDefault: { type: Number, default: 2026 },
    activeTenantsCount: { type: Number, default: 0 },
});
 
const namaBulan = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
 
const form = useForm({
    bulan: props.bulanDefault,
    tahun: props.tahunDefault,
});
 
function submit() {
    form.post(route('bills.generate'), {
        preserveScroll: true,
    });
}
</script>
 
<template>
    <KosLayout judul="Buat Tagihan Periode">
        <div class="mb-4 flex items-center justify-between">
            <Link :href="route('bills.index')" class="k-btn-light">← Kembali ke Data Tagihan</Link>
        </div>
 
        <div class="k-card max-w-xl space-y-4">
            <div>
                <h2 class="text-base font-semibold text-gray-800">Generate Tagihan Bulanan</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Tagihan akan dibuat otomatis untuk <strong>{{ activeTenantsCount }}</strong> penghuni aktif yang sudah memiliki kamar.
                    Periode yang sudah ada untuk penghuni yang sama akan dilewati.
                </p>
            </div>
 
            <form @submit.prevent="submit" class="space-y-4 border-t pt-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="k-label">Bulan</label>
                        <select v-model="form.bulan" class="k-input">
                            <option v-for="(n, i) in namaBulan" :key="i" :value="i + 1">
                                {{ String(i + 1).padStart(2, '0') }} - {{ n }}
                            </option>
                        </select>
                        <p v-if="form.errors.bulan" class="k-error mt-1">{{ form.errors.bulan }}</p>
                    </div>
 
                    <div>
                        <label class="k-label">Tahun</label>
                        <input v-model="form.tahun" type="number" min="2020" max="2100" class="k-input" />
                        <p v-if="form.errors.tahun" class="k-error mt-1">{{ form.errors.tahun }}</p>
                    </div>
                </div>
 
                <div class="rounded-lg bg-gray-50 p-3 text-xs text-gray-600">
                    Jatuh tempo otomatis diatur ke tanggal <strong>10</strong> pada bulan dan tahun yang dipilih, dengan nominal sesuai tarif kamar masing-masing penghuni.
                </div>
 
                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="k-btn" :disabled="form.processing || activeTenantsCount === 0">
                        {{ form.processing ? 'Memproses...' : 'Generate Tagihan' }}
                    </button>
                    <Link :href="route('bills.index')" class="k-btn-light">Batal</Link>
                </div>
            </form>
        </div>
    </KosLayout>
</template>
