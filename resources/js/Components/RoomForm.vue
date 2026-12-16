<script setup>
import { ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
 
const props = defineProps({ room: { type: Object, default: null } });
 
const form = useForm({
    kode_kamar: props.room?.kode_kamar ?? '',
    lantai: props.room?.lantai ?? 1,
    kapasitas: props.room?.kapasitas ?? 3,
    tarif_bulanan: props.room?.tarif_bulanan ?? '',
    fasilitas: props.room?.fasilitas ?? '',
    foto: null,
});
 
const kodeStatus = ref(''); // '' | 'ok' | 'dipakai'
let timer = null;
let controller = null;
 
watch(
    () => form.kode_kamar,
    (nilai) => {
        clearTimeout(timer);
        if (controller) controller.abort();
        kodeStatus.value = '';
        if (!nilai.trim()) return;
 
        // Lantai otomatis mengikuti awalan kode: A = 1, B = 2
        const awalan = nilai.trim().charAt(0).toUpperCase();
        if (awalan === 'A') form.lantai = 1;
        if (awalan === 'B') form.lantai = 2;
 
        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const { data } = await axios.get(route('rooms.cek-kode'), {
                    params: { kode_kamar: nilai, abaikan: props.room?.id },
                    signal: controller.signal,
                });
                kodeStatus.value = data.tersedia ? 'ok' : 'dipakai';
            } catch (e) {
                if (!axios.isCancel(e)) kodeStatus.value = '';
            }
        }, 400);
    }
);
 
const preview = ref(props.room?.foto ? `/storage/${props.room.foto}` : null);
 
function pilihFoto(e) {
    const file = e.target.files[0] ?? null;
    form.foto = file;
    if (file) preview.value = URL.createObjectURL(file);
}
 
function submit() {
    if (props.room) {
        // Form multipart tidak bisa memakai method PUT langsung: gunakan spoofing _method
        form.transform((data) => ({ ...data, _method: 'put' })).post(route('rooms.update', props.room.id), {
            forceFormData: true,
        });
    } else {
        form.post(route('rooms.store'), { forceFormData: true });
    }
}
</script>
 
<template>
    <form @submit.prevent="submit" class="k-card max-w-2xl space-y-4">
        <div>
            <label class="k-label" for="kode">Kode Kamar</label>
            <input id="kode" v-model="form.kode_kamar" maxlength="10" class="k-input uppercase" placeholder="Contoh: A1 atau B2" />
            <p v-if="kodeStatus === 'ok'" class="mt-1 text-xs text-green-600">Kode tersedia.</p>
            <p v-if="kodeStatus === 'dipakai'" class="mt-1 text-xs text-red-600">Kode sudah dipakai kamar lain.</p>
            <p v-if="form.errors.kode_kamar" class="k-error">{{ form.errors.kode_kamar }}</p>
        </div>
 
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="k-label" for="lantai">Lantai</label>
                <select id="lantai" v-model="form.lantai" class="k-input">
                    <option :value="1">Lantai 1 - Bawah (kode A)</option>
                    <option :value="2">Lantai 2 - Atas (kode B)</option>
                </select>
                <p v-if="form.errors.lantai" class="k-error">{{ form.errors.lantai }}</p>
            </div>
            <div>
                <label class="k-label" for="kapasitas">Kapasitas (maksimal 3)</label>
                <input id="kapasitas" v-model="form.kapasitas" type="number" min="1" max="3" class="k-input" />
                <p v-if="form.errors.kapasitas" class="k-error">{{ form.errors.kapasitas }}</p>
            </div>
        </div>
 
        <div>
            <label class="k-label" for="tarif">Tarif Bulanan (Rp)</label>
            <input id="tarif" v-model="form.tarif_bulanan" type="number" min="0" class="k-input" />
            <p v-if="form.errors.tarif_bulanan" class="k-error">{{ form.errors.tarif_bulanan }}</p>
        </div>
 
        <div>
            <label class="k-label" for="fasilitas">Fasilitas</label>
            <textarea id="fasilitas" v-model="form.fasilitas" rows="3" class="k-input"></textarea>
            <p v-if="form.errors.fasilitas" class="k-error">{{ form.errors.fasilitas }}</p>
        </div>
 
        <div>
            <label class="k-label" for="foto">Foto Kamar (JPG/PNG, maks. 2 MB)</label>
            <input id="foto" type="file" accept="image/png,image/jpeg" class="text-sm" @change="pilihFoto" />
            <img v-if="preview" :src="preview" class="mt-2 h-32 rounded border object-cover" alt="Pratinjau foto" />
            <p v-if="form.errors.foto" class="k-error">{{ form.errors.foto }}</p>
        </div>
 
        <div class="flex gap-2">
            <button type="submit" class="k-btn" :disabled="form.processing || kodeStatus === 'dipakai'">Simpan</button>
            <Link :href="route('rooms.index')" class="k-btn-light">Batal</Link>
        </div>
    </form>
</template>
