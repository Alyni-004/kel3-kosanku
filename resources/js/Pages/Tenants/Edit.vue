<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import { useCekUnik } from '@/cekUnik';
 
const props = defineProps({ tenant: Object });
 
const form = useForm({
    nik: props.tenant.nik,
    nama: props.tenant.nama,
    no_hp: props.tenant.no_hp,
    alamat: props.tenant.alamat ?? '',
    tgl_registrasi: props.tenant.tgl_registrasi,
    foto: null,
});
 
const nikStatus = useCekUnik(() => form.nik, 'tenants.cek-nik', 'nik', {
    minimal: 16,
    abaikan: props.tenant.id,
});
 
const preview = ref(props.tenant.foto ? `/storage/${props.tenant.foto}` : null);
function pilihFoto(e) {
    const file = e.target.files[0] ?? null;
    form.foto = file;
    if (file) preview.value = URL.createObjectURL(file);
}
 
function submit() {
    form.transform((d) => ({ ...d, _method: 'put' })).post(route('tenants.update', props.tenant.id), {
        forceFormData: true,
    });
}
</script>
 
<template>
    <KosLayout judul="Edit Penghuni">
        <form @submit.prevent="submit" class="k-card max-w-3xl space-y-4">
            <p class="text-sm text-gray-600">
                Kode: <b>{{ tenant.kode_penghuni }}</b> | Kamar: <b>{{ tenant.room?.kode_kamar ?? '-' }}</b>
            </p>
 
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="k-label">NIK (16 digit)</label>
                    <input v-model="form.nik" maxlength="16" inputmode="numeric" class="k-input" />
                    <p v-if="nikStatus === 'dipakai'" class="mt-1 text-xs text-red-600">NIK sudah dipakai penghuni lain.</p>
                    <p v-if="form.errors.nik" class="k-error">{{ form.errors.nik }}</p>
                </div>
                <div>
                    <label class="k-label">Nama Lengkap</label>
                    <input v-model="form.nama" class="k-input" />
                    <p v-if="form.errors.nama" class="k-error">{{ form.errors.nama }}</p>
                </div>
                <div>
                    <label class="k-label">No. HP</label>
                    <input v-model="form.no_hp" class="k-input" />
                    <p v-if="form.errors.no_hp" class="k-error">{{ form.errors.no_hp }}</p>
                </div>
                <div>
                    <label class="k-label">Tanggal Registrasi</label>
                    <input v-model="form.tgl_registrasi" type="date" class="k-input" />
                    <p v-if="form.errors.tgl_registrasi" class="k-error">{{ form.errors.tgl_registrasi }}</p>
                </div>
            </div>
 
            <div>
                <label class="k-label">Alamat Asal</label>
                <textarea v-model="form.alamat" rows="2" class="k-input"></textarea>
            </div>
 
            <div>
                <label class="k-label">Ganti Foto Profil (opsional)</label>
                <input type="file" accept="image/png,image/jpeg" class="text-sm" @change="pilihFoto" />
                <img v-if="preview" :src="preview" class="mt-2 h-24 w-24 rounded-full border object-cover" alt="Pratinjau" />
                <p v-if="form.errors.foto" class="k-error">{{ form.errors.foto }}</p>
            </div>
 
            <div class="flex gap-2">
                <button type="submit" class="k-btn" :disabled="form.processing || nikStatus === 'dipakai'">Perbarui</button>
                <Link :href="route('tenants.index')" class="k-btn-light">Batal</Link>
            </div>
        </form>
    </KosLayout>
</template>
