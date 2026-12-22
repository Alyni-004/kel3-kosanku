<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({ complaints: Object, punyaTenant: Boolean, filterStatus: String });
const tampilForm = ref(false);
const label = { menunggu: 'Belum ditanggapi', diproses: 'Disetujui / diproses', selesai: 'Selesai' };
const saring = (status) => router.get(route('complaints.index'), status ? { status } : {}, { preserveState: true });

const isAdmin = computed(() => usePage().props.auth.user.role === 'admin');
const nomorBaris = (idx) => (props.complaints?.from ?? 1) + idx;

const warna = {
    menunggu: 'bg-gray-200 text-gray-700',
    diproses: 'bg-yellow-100 text-yellow-800',
    selesai: 'bg-green-100 text-green-700',
};

// ---- Penghuni: form tambah / edit ----
const form = useForm({ judul: '', deskripsi: '', foto: null });
const editId = ref(null);
const preview = ref(null);
const berkas = ref(null);

function pilihFoto(e) {
    const file = e.target.files[0] ?? null;
    form.foto = file;
    if (file) preview.value = URL.createObjectURL(file);
}

function mulaiEdit(c) {
    tampilForm.value = true;
    editId.value = c.id;
    form.judul = c.judul;
    form.deskripsi = c.deskripsi;
    form.foto = null;
    preview.value = c.foto ? `/storage/${c.foto}` : null;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function batal() {
    tampilForm.value = false;
    editId.value = null;
    preview.value = null;
    if (berkas.value) berkas.value.value = '';
    form.reset();
    form.clearErrors();
}

function kirim() {
    const opsi = { forceFormData: true, preserveScroll: true, onSuccess: batal };

    if (editId.value) {
        // multipart + PUT: gunakan method spoofing
        form.transform((d) => ({ ...d, _method: 'put' })).post(route('complaints.update', editId.value), opsi);
    } else {
        form.transform((d) => d).post(route('complaints.store'), opsi);
    }
}

function hapus(c) {
    if (confirm('Hapus keluhan "' + c.judul + '"?')) {
        router.delete(route('complaints.destroy', c.id), { preserveScroll: true });
    }
}

// ---- Admin: draft status dan tanggapan per keluhan ----
const draft = reactive({});
watch(
    () => props.complaints.data,
    (rows) => {
        rows.forEach((c) => {
            draft[c.id] = { status: c.status, tanggapan_admin: c.tanggapan_admin ?? '' };
        });
    },
    { immediate: true }
);

function simpan(c) {
    router.patch(route('complaints.status', c.id), draft[c.id], { preserveScroll: true });
}
</script>

<template>
    <KosLayout judul="Keluhan Fasilitas">
        <!-- Form penghuni -->
        <form v-if="!isAdmin && punyaTenant && tampilForm" @submit.prevent="kirim" class="k-card mb-4 max-w-2xl space-y-3">
            <h2 class="font-semibold">{{ editId ? 'Edit Keluhan' : 'Buat Keluhan Baru' }}</h2>

            <div>
                <label class="k-label">Judul</label>
                <input v-model="form.judul" class="k-input" />
                <p v-if="form.errors.judul" class="k-error">{{ form.errors.judul }}</p>
            </div>
            <div>
                <label class="k-label">Deskripsi</label>
                <textarea v-model="form.deskripsi" rows="3" class="k-input"></textarea>
                <p v-if="form.errors.deskripsi" class="k-error">{{ form.errors.deskripsi }}</p>
            </div>
            <div>
                <label class="k-label">Foto Kerusakan (opsional, JPG/PNG maks. 2 MB)</label>
                <input ref="berkas" type="file" accept="image/png,image/jpeg" class="text-sm" @change="pilihFoto" />
                <img v-if="preview" :src="preview" class="mt-2 h-28 rounded border object-cover" alt="Pratinjau" />
                <p v-if="form.errors.foto" class="k-error">{{ form.errors.foto }}</p>
            </div>
            <div class="flex gap-2">
                <button class="k-btn" :disabled="form.processing">{{ editId ? 'Perbarui' : 'Kirim Keluhan' }}</button>
                <button type="button" class="k-btn-light" @click="batal">Batal</button>
            </div>
        </form>

        <p v-if="!isAdmin && !punyaTenant" class="k-card mb-4 text-sm text-red-700">
            Akun Anda belum terhubung dengan data penghuni. Hubungi pemilik kos.
        </p>

        <!-- Daftar keluhan (tabel) -->
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <select :value="filterStatus" class="k-input w-52" @change="saring($event.target.value)">
                <option value="">Semua status</option>
                <option value="menunggu">Belum ditanggapi</option>
                <option value="diproses">Disetujui / diproses</option>
                <option value="selesai">Selesai</option>
            </select>
            <button v-if="!isAdmin && punyaTenant && !tampilForm" class="k-btn" @click="tampilForm = true">+ Tambah Keluhan</button>
        </div>

        <div class="k-card overflow-x-auto p-0">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="k-th">No</th>
                        <th v-if="isAdmin" class="k-th">Penghuni / Kamar</th>
                        <th class="k-th">Keluhan</th>
                        <th class="k-th">Foto</th>
                        <th class="k-th">Tanggal</th>
                        <th class="k-th">Status</th>
                        <th class="k-th">Tanggapan</th>
                        <th class="k-th">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="(c, idx) in complaints.data" :key="c.id" class="align-top">
                        <td class="k-td">{{ nomorBaris(idx) }}</td>
                        <td v-if="isAdmin" class="k-td">{{ c.tenant?.nama }} / {{ c.room?.kode_kamar ?? '-' }}</td>
                        <td class="k-td">
                            <p class="font-semibold">{{ c.judul }}</p>
                            <p class="max-w-xs whitespace-pre-line text-gray-600">{{ c.deskripsi }}</p>
                        </td>
                        <td class="k-td">
                            <a v-if="c.foto" :href="`/storage/${c.foto}`" target="_blank">
                                <img :src="`/storage/${c.foto}`" class="h-12 w-16 rounded object-cover" alt="Foto keluhan" />
                            </a>
                            <span v-else>-</span>
                        </td>
                        <td class="k-td whitespace-nowrap">{{ new Date(c.created_at).toLocaleDateString('id-ID') }}</td>
                        <td class="k-td">
                            <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs" :class="warna[c.status]">{{ label[c.status] }}</span>
                        </td>
                        <td class="k-td">
                            <textarea v-if="isAdmin && draft[c.id]" v-model="draft[c.id].tanggapan_admin" rows="2" class="k-input w-48"></textarea>
                            <span v-else>{{ c.tanggapan_admin || '-' }}</span>
                        </td>
                        <td class="k-td">
                            <div v-if="isAdmin && draft[c.id]" class="flex gap-1">
                                <select v-model="draft[c.id].status" class="rounded border-gray-300 py-1 text-xs">
                                    <option value="menunggu">Menunggu</option>
                                    <option value="diproses">Setujui / proses</option>
                                    <option value="selesai">Selesai</option>
                                </select>
                                <button class="k-btn k-btn-sm" @click="simpan(c)">Simpan</button>
                            </div>
                            <div v-else-if="c.status === 'menunggu'" class="flex gap-1">
                                <button class="k-btn-light k-btn-sm" @click="mulaiEdit(c)">Edit</button>
                                <button class="k-btn-danger k-btn-sm" @click="hapus(c)">Hapus</button>
                            </div>
                            <span v-else>-</span>
                        </td>
                    </tr>
                    <tr v-if="!complaints.data.length">
                        <td :colspan="isAdmin ? 8 : 7" class="k-td text-center text-gray-400">Belum ada keluhan.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="complaints.links" />
    </KosLayout>
</template>
