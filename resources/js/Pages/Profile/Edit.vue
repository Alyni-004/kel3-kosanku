<script setup>
import KosLayout from '@/Layouts/KosLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <Head title="Profil - KosanKu" />

    <KosLayout judul="Profil Akun">
        <div class="mx-auto max-w-4xl space-y-6">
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