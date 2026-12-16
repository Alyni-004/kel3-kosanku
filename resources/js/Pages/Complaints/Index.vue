<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import Pagination from '@/Components/Pagination.vue';
 
const props = defineProps({ complaints: Object, punyaTenant: Boolean });
 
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
    editId.value = c.id;
    form.judul = c.judul;
    form.deskripsi = c.deskripsi;
    form.foto = null;
    preview.value = c.foto ? `/storage/${c.foto}` : null;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
 
function batal() {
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
        <form v-if="!isAdmin && punyaTenant" @submit.prevent="kirim" class="k-card mb-4 max-w-2xl space-y-3">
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
                <button v-if="editId" type="button" class="k-btn-light" @click="batal">Batal</button>
            </div>
        </form>
 
        <p v-if="!isAdmin && !punyaTenant" class="k-card mb-4 text-sm text-red-700">
            Akun Anda belum terhubung dengan data penghuni. Hubungi pemilik kos.
        </p>
 
        <!-- Daftar keluhan -->
        <div class="space-y-3">
            <div v-for="(c, idx) in complaints.data" :key="c.id" class="k-card">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-teal-50 px-2 text-xs font-semibold text-teal-800">
                            {{ nomorBaris(idx) }}
                        </span>
                        <div>
                            <p class="font-semibold">{{ c.judul }}</p>
                            <p class="text-xs text-gray-500">
                                {{ c.tenant?.nama }} - Kamar {{ c.room?.kode_kamar ?? '-' }} -
                                {{ new Date(c.created_at).toLocaleDateString('id-ID') }}
                            </p>
                        </div>
                    </div>
                    <span class="rounded-full px-2 py-0.5 text-xs" :class="warna[c.status]">{{ c.status }}</span>
                </div>
 
                <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ c.deskripsi }}</p>
 
                <a v-if="c.foto" :href="`/storage/${c.foto}`" target="_blank">
                    <img :src="`/storage/${c.foto}`" class="mt-2 h-28 rounded border object-cover" alt="Foto keluhan" />
                </a>
 
                <p v-if="c.tanggapan_admin" class="mt-2 rounded bg-teal-50 p-2 text-sm text-teal-900">
                    <b>Tanggapan admin:</b> {{ c.tanggapan_admin }}
                </p>
 
                <!-- Admin: ubah status dan tanggapan -->
                <div v-if="isAdmin && draft[c.id]" class="mt-3 flex flex-col gap-2 border-t pt-3 md:flex-row md:items-start">
                    <select v-model="draft[c.id].status" class="k-input md:w-40">
                        <option value="menunggu">Menunggu</option>
                        <option value="diproses">Diproses</option>
                        <option value="selesai">Selesai</option>
                    </select>
                    <textarea v-model="draft[c.id].tanggapan_admin" rows="2" class="k-input" placeholder="Tanggapan untuk penghuni..."></textarea>
                    <button class="k-btn" @click="simpan(c)">Simpan</button>
                </div>
 
                <!-- Penghuni: edit / hapus selama menunggu -->
                <div v-else-if="!isAdmin && c.status === 'menunggu'" class="mt-3 flex gap-2 border-t pt-3">
                    <button class="k-btn-light k-btn-sm" @click="mulaiEdit(c)">Edit</button>
                    <button class="k-btn-danger k-btn-sm" @click="hapus(c)">Hapus</button>
                </div>
            </div>
 
            <p v-if="!complaints.data.length" class="text-sm text-gray-400">Belum ada keluhan.</p>
        </div>
 
        <Pagination :links="complaints.links" />
    </KosLayout>
</template>
