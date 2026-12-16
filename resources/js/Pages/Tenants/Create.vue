<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import { useCekUnik } from '@/cekUnik';
import { rupiah } from '@/format';
 
defineProps({ rooms: Array, kodeBaru: String });
 
const form = useForm({
    nik: '',
    nama: '',
    email: '',
    password: '',
    alamat: '',
    no_hp: '',
    tgl_registrasi: new Date().toLocaleDateString('en-CA'), // format YYYY-MM-DD
    room_id: '',
    foto: null,
});
 
const nikStatus = useCekUnik(() => form.nik, 'tenants.cek-nik', 'nik', { minimal: 16 });
 
const preview = ref(null);
function pilihFoto(e) {
    const file = e.target.files[0] ?? null;
    form.foto = file;
    preview.value = file ? URL.createObjectURL(file) : null;
}
 
const submit = () => form.post(route('tenants.store'), { forceFormData: true });
</script>
 
<template>
    <KosLayout judul="Tambah Penghuni">
        <form @submit.prevent="submit" class="k-card max-w-3xl space-y-4">
            <p class="text-sm text-gray-600">Kode penghuni dibuat otomatis: <b>{{ kodeBaru }}</b>. Akun login penghuni dibuat bersamaan dengan data ini.</p>
 
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="k-label">NIK (16 digit)</label>
                    <input v-model="form.nik" maxlength="16" inputmode="numeric" class="k-input" />
                    <p v-if="nikStatus === 'ok'" class="mt-1 text-xs text-green-600">NIK tersedia.</p>
                    <p v-if="nikStatus === 'dipakai'" class="mt-1 text-xs text-red-600">NIK sudah terdaftar.</p>
                    <p v-if="form.errors.nik" class="k-error">{{ form.errors.nik }}</p>
                </div>
                <div>
                    <label class="k-label">Nama Lengkap</label>
                    <input v-model="form.nama" class="k-input" />
                    <p v-if="form.errors.nama" class="k-error">{{ form.errors.nama }}</p>
                </div>
                <div>
                    <label class="k-label">Email (untuk login)</label>
                    <input v-model="form.email" type="email" class="k-input" />
                    <p v-if="form.errors.email" class="k-error">{{ form.errors.email }}</p>
                </div>
                <div>
                    <label class="k-label">Password Awal (min. 6 karakter)</label>
                    <input v-model="form.password" type="password" class="k-input" autocomplete="new-password" />
                    <p v-if="form.errors.password" class="k-error">{{ form.errors.password }}</p>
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
                <label class="k-label">Kamar (hanya yang masih memiliki slot)</label>
                <select v-model="form.room_id" class="k-input">
                    <option value="" disabled>Pilih kamar...</option>
                    <option v-for="r in rooms" :key="r.id" :value="r.id">
                        {{ r.kode_kamar }} - {{ r.label_lantai }} - sisa {{ r.sisa_slot }} slot - {{ rupiah(r.tarif_bulanan) }}
                    </option>
                </select>
                <p v-if="!rooms.length" class="mt-1 text-xs text-red-600">Semua kamar penuh. Tambah kamar terlebih dahulu.</p>
                <p v-if="form.errors.room_id" class="k-error">{{ form.errors.room_id }}</p>
            </div>
 
            <div>
                <label class="k-label">Alamat Asal</label>
                <textarea v-model="form.alamat" rows="2" class="k-input"></textarea>
            </div>
 
            <div>
                <label class="k-label">Foto Profil (JPG/PNG, maks. 2 MB)</label>
                <input type="file" accept="image/png,image/jpeg" class="text-sm" @change="pilihFoto" />
                <img v-if="preview" :src="preview" class="mt-2 h-24 w-24 rounded-full border object-cover" alt="Pratinjau" />
                <p v-if="form.errors.foto" class="k-error">{{ form.errors.foto }}</p>
            </div>
 
            <div class="flex gap-2">
                <button type="submit" class="k-btn" :disabled="form.processing || nikStatus === 'dipakai'">Simpan</button>
                <Link :href="route('tenants.index')" class="k-btn-light">Batal</Link>
            </div>
        </form>
    </KosLayout>
</template>
