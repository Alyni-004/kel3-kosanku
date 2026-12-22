<script setup>
import KosLayout from '@/Layouts/KosLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    tenant: Object,
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const formFoto = useForm({ foto: null });

const fotoAktif = computed(() => {
    const path = user.value?.role === 'penghuni'
        ? (user.value?.tenant?.foto ?? null)
        : (user.value?.foto ?? null);

    return path ? `/storage/${path}` : '';
});

function unggahFoto(e) {
    const berkas = e.target.files?.[0];
    if (!berkas) return;

    formFoto.foto = berkas;
    formFoto.post(route('profile.foto'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => formFoto.reset('foto'),
    });
}
</script>

<template>
    <Head title="Profil - KosanKu" />

    <KosLayout judul="Profil Akun">
        <div class="mx-auto max-w-4xl space-y-6">
            <section class="k-card p-5 sm:p-7">
                <h2 class="mb-3 text-base font-semibold text-slate-800">Foto Profil</h2>
                <div class="flex items-center gap-4">
                    <img
                        v-if="fotoAktif"
                        :src="fotoAktif"
                        class="h-20 w-20 rounded-full object-cover ring-2 ring-teal-600/20"
                        alt="Foto profil"
                    />
                    <div
                        v-else
                        class="flex h-20 w-20 items-center justify-center rounded-full bg-teal-700 text-xl font-bold text-white"
                    >
                        {{ (user?.name || 'K').slice(0, 1).toUpperCase() }}
                    </div>

                    <div>
                        <input
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            class="text-sm"
                            :disabled="formFoto.processing"
                            @change="unggahFoto"
                        />
                        <p class="mt-1 text-xs text-slate-500">JPG/PNG/WebP, maksimal 2 MB.</p>
                        <p v-if="formFoto.errors.foto" class="k-error">{{ formFoto.errors.foto }}</p>
                    </div>
                </div>
            </section>

            <section class="k-card p-5 sm:p-7">
                <div class="mb-4 border-b border-slate-100 pb-3">
                    <h2 class="text-base font-semibold text-slate-800">Informasi Profil</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Perbarui nama akun dan alamat email yang digunakan untuk masuk.
                    </p>
                </div>
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    class="max-w-xl"
                />
            </section>

            <section class="k-card p-5 sm:p-7">
                <div class="mb-4 border-b border-slate-100 pb-3">
                    <h2 class="text-base font-semibold text-slate-800">Ubah Kata Sandi</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Gunakan kata sandi yang kuat dan tidak dipakai di layanan lain.
                    </p>
                </div>
                <UpdatePasswordForm class="max-w-xl" />
            </section>

            <section class="rounded-xl border border-red-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="mb-4 border-b border-red-100 pb-3">
                    <h2 class="text-base font-semibold text-red-700">Zona Berbahaya</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Menghapus akun akan menghilangkan akses secara permanen.
                    </p>
                </div>
                <DeleteUserForm class="max-w-xl" />
            </section>
        </div>
    </KosLayout>
</template>