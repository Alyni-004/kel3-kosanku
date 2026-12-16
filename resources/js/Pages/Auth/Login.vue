<script setup>
import { ref } from 'vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Masuk - KosanKu" />

    <div class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-10">
        <div class="grid w-full max-w-4xl overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-slate-200/80 md:grid-cols-5">
            <!-- Panel Kiri: Branding KosanKu -->
            <div class="flex flex-col justify-between bg-teal-800 p-8 text-white md:col-span-2">
                <div>
                    <div class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 text-lg font-bold tracking-wide">
                        KK
                    </div>
                    <h1 class="mt-6 text-2xl font-bold tracking-tight">KosanKu</h1>
                    <p class="mt-2 text-sm leading-relaxed text-teal-100">
                        Sistem informasi manajemen kamar, penghuni, tagihan bulanan, dan verifikasi pembayaran kos.
                    </p>
                </div>

                <div class="mt-8 border-t border-teal-700/80 pt-4 text-xs text-teal-200">
                    Masuk sebagai <strong>Admin</strong> atau <strong>Penghuni</strong> menggunakan akun terdaftar.
                </div>
            </div>

            <!-- Panel Kanan: Form Login -->
            <div class="p-8 sm:p-10 md:col-span-3">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-slate-800">Selamat Datang Kembali</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Silakan masuk untuk melanjutkan ke dashboard KosanKu.
                    </p>
                </div>

                <div
                    v-if="status"
                    class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm font-medium text-emerald-700"
                >
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">
                            Email
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="nama@email.com"
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                        />
                        <InputError class="mt-1.5" :message="form.errors.email" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-sm font-medium text-slate-700">
                                Kata Sandi
                            </label>
                            <Link
                                v-if="canResetPassword"
                                :href="route('password.request')"
                                class="text-xs font-medium text-teal-700 hover:text-teal-800 hover:underline"
                            >
                                Lupa kata sandi?
                            </Link>
                        </div>

                        <div class="relative mt-1.5">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 pr-16 text-sm text-slate-800 shadow-sm transition focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 px-3 text-xs font-medium text-slate-500 hover:text-teal-700"
                            >
                                {{ showPassword ? 'Sembunyi' : 'Lihat' }}
                            </button>
                        </div>
                        <InputError class="mt-1.5" :message="form.errors.password" />
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex cursor-pointer items-center">
                            <Checkbox
                                name="remember"
                                v-model:checked="form.remember"
                                class="text-teal-700 focus:ring-teal-600"
                            />
                            <span class="ms-2 text-sm text-slate-600">Ingat saya</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        :class="{ 'cursor-not-allowed opacity-60': form.processing }"
                        class="mt-2 w-full rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-600 focus:ring-offset-2"
                    >
                        {{ form.processing ? 'Memproses...' : 'Masuk' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>