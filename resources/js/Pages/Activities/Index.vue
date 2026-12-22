<script setup>
import { computed, reactive, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    logs: Object,
    filters: Object,
    jenisList: Object,
    kategoriList: { type: Array, default: () => ['Pembayaran', 'Keluhan', 'Penghuni'] },
    tenants: Array,
    rooms: Array,
});

const isAdmin = computed(() => usePage().props.auth?.user?.role === 'admin');

const f = reactive({
    tenant_id: props.filters?.tenant_id ? Number(props.filters.tenant_id) : '',
    room_id: props.filters?.room_id ? Number(props.filters.room_id) : '',
    jenis: props.filters?.jenis ?? '',
    kategori: props.filters?.kategori ?? '',
    dari: props.filters?.dari ?? '',
    sampai: props.filters?.sampai ?? '',
});

let syncTimer;
watch(f, () => {
    clearTimeout(syncTimer);
    syncTimer = setTimeout(() => {
        const params = Object.fromEntries(Object.entries(f).filter(([, v]) => v !== ''));
        router.get(route('activities.index'), params, { preserveState: true, replace: true });
    }, 120);
});

const pilihKategori = (kat) => {
    f.jenis = '';
    f.kategori = f.kategori === kat ? '' : kat;
};

const waktu = (w) => new Date(w).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
const jam = (w) => new Date(w).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

const labelTanggal = (w) => {
    const d = new Date(w);
    const now = new Date();
    const key = (dt) => `${dt.getFullYear()}-${dt.getMonth()}-${dt.getDate()}`;
    if (key(d) === key(now)) return 'Hari ini';

    const kemarin = new Date(now);
    kemarin.setDate(now.getDate() - 1);
    if (key(d) === key(kemarin)) return 'Kemarin';

    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

const pecahKeterangan = (ket = '') => {
    const match = ket.match(/^(.*?)(?:\s*[—–-]\s*|\.\s*)?(Alasan|Tanggapan)\s*:\s*(.+)$/i);
    if (!match) return { utama: ket, labelCatatan: '', catatan: '' };
    return { utama: (match[1] || '').trim(), labelCatatan: match[2], catatan: match[3].trim() };
};

const TONE = {
    success: {
        badge: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        dot: 'bg-emerald-600',
        box: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    },
    danger: {
        badge: 'bg-rose-50 text-rose-700 border-rose-200',
        dot: 'bg-rose-600',
        box: 'bg-rose-50 text-rose-800 border-rose-200',
    },
    warning: {
        badge: 'bg-amber-50 text-amber-700 border-amber-200',
        dot: 'bg-amber-500',
        box: 'bg-amber-50 text-amber-800 border-amber-200',
    },
    info: {
        badge: 'bg-sky-50 text-sky-700 border-sky-200',
        dot: 'bg-sky-600',
        box: 'bg-sky-50 text-sky-800 border-sky-200',
    },
};

const tone = (t) => TONE[t] ?? TONE.info;

const grupTimeline = computed(() => {
    const map = new Map();
    for (const item of props.logs?.data ?? []) {
        const key = labelTanggal(item.created_at);
        if (!map.has(key)) map.set(key, []);
        map.get(key).push(item);
    }
    return Array.from(map.entries()).map(([tanggal, items]) => ({ tanggal, items }));
});
</script>

<template>
    <KosLayout :judul="isAdmin ? 'Riwayat Semua Penghuni' : 'Riwayat Saya'">
        <div v-if="isAdmin" class="mb-4 grid gap-2 md:grid-cols-5">
            <select v-model="f.tenant_id" class="k-input">
                <option value="">Semua penghuni</option>
                <option v-for="t in tenants" :key="t.id" :value="t.id">{{ t.nama }}</option>
            </select>
            <select v-model="f.room_id" class="k-input">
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

        <div v-else class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap gap-1.5">
                <button
                    type="button"
                    class="rounded-full border px-3 py-1 text-xs font-medium transition"
                    :class="f.kategori === '' ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-teal-600'"
                    @click="f.kategori = ''; f.jenis = ''"
                >
                    Semua
                </button>
                <button
                    v-for="kat in kategoriList"
                    :key="kat"
                    type="button"
                    class="rounded-full border px-3 py-1 text-xs font-medium transition"
                    :class="f.kategori === kat ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-teal-600'"
                    @click="pilihKategori(kat)"
                >
                    {{ kat }}
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input v-model="f.dari" type="date" class="k-input py-1.5 text-xs" title="Dari tanggal" />
                <input v-model="f.sampai" type="date" class="k-input py-1.5 text-xs" title="Sampai tanggal" />
            </div>
        </div>

        <div v-if="isAdmin" class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="k-th border-r border-slate-200/70">Waktu</th>
                        <th class="k-th border-r border-slate-200/70">Penghuni</th>
                        <th class="k-th border-r border-slate-200/70">Kamar</th>
                        <th class="k-th border-r border-slate-200/70">Kejadian</th>
                        <th class="k-th border-r border-slate-200/70">Keterangan</th>
                        <th class="k-th">Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="l in logs.data" :key="l.id" class="hover:bg-slate-50/70">
                        <td class="k-td whitespace-nowrap border-r border-slate-100">{{ waktu(l.created_at) }}</td>
                        <td class="k-td border-r border-slate-100">{{ l.nama_penghuni ?? '-' }}</td>
                        <td class="k-td whitespace-nowrap border-r border-slate-100">{{ l.kode_kamar ?? '-' }}</td>
                        <td class="k-td whitespace-nowrap border-r border-slate-100">
                            <span class="inline-block rounded-full border px-2.5 py-0.5 text-xs font-medium" :class="tone(l.tone).badge">
                                {{ jenisList[l.jenis] ?? l.jenis }}
                            </span>
                        </td>
                        <td class="k-td border-r border-slate-100">{{ l.keterangan }}</td>
                        <td class="k-td whitespace-nowrap">{{ l.pelaku }}</td>
                    </tr>
                    <tr v-if="!logs.data.length">
                        <td colspan="6" class="k-td py-8 text-center text-slate-400">
                            Belum ada riwayat. Aktivitas Anda akan muncul di sini.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else class="space-y-5">
            <div v-if="!grupTimeline.length" class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada riwayat. Aktivitas Anda akan muncul di sini.
            </div>

            <section v-for="grup in grupTimeline" :key="grup.tanggal" class="space-y-2">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ grup.tanggal }}</h2>

                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <ol class="relative ml-2 space-y-4 border-l border-slate-200 pl-5">
                        <li v-for="l in grup.items" :key="l.id" class="relative">
                            <span
                                class="absolute -left-[25px] top-1.5 h-2.5 w-2.5 rounded-full ring-4 ring-white"
                                :class="tone(l.tone).dot"
                            />

                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-slate-800">{{ jenisList[l.jenis] ?? l.jenis }}</p>
                                <span class="rounded-full border px-2 py-0.5 text-[11px] font-medium" :class="tone(l.tone).badge">
                                    {{ l.kategori || 'Penghuni' }}
                                </span>
                            </div>

                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ jam(l.created_at) }} · oleh {{ l.pelaku }}
                                <span v-if="l.kode_kamar"> · Kamar {{ l.kode_kamar }}</span>
                            </p>

                            <p class="mt-1 text-sm text-slate-700">{{ pecahKeterangan(l.keterangan).utama || l.keterangan }}</p>

                            <div
                                v-if="pecahKeterangan(l.keterangan).catatan"
                                class="mt-2 rounded-lg border px-3 py-2 text-xs"
                                :class="tone(l.tone).box"
                            >
                                <span class="font-semibold">{{ pecahKeterangan(l.keterangan).labelCatatan }}:</span>
                                {{ pecahKeterangan(l.keterangan).catatan }}
                            </div>
                        </li>
                    </ol>
                </div>
            </section>
        </div>

        <Pagination :links="logs.links" />
    </KosLayout>
</template>