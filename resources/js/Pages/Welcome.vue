<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: { type: Boolean, default: true },
    canRegister: { type: Boolean, default: false },
});
</script>

<template>
    <Head title="KosanKu">
        <link rel="icon" type="image/png" href="/images/KosanKu-favicon-latar-terang.png" />
    </Head>

    <div class="flex min-h-screen flex-col bg-slate-50 text-slate-800 antialiased">
        <header class="border-b border-slate-200/80 bg-white">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
                <Link :href="route('home')">
                    <img src="/images/KosanKu-logo-latar-terang.png" alt="KosanKu" class="h-8 w-auto" />
                </Link>

                <nav v-if="canLogin" class="flex items-center gap-2">
                    <Link
                        v-if="$page.props.auth?.user"
                        :href="route('dashboard')"
                        class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800"
                    >
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:border-teal-700/30 hover:text-teal-800"
                        >
                            Log in
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800"
                        >
                            Register
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <main class="mx-auto flex w-full max-w-2xl flex-1 flex-col items-center justify-center px-6 py-16 text-center">
            <img src="/images/KosanKu-logo-latar-terang.png" alt="KosanKu" class="h-12 w-auto" />

            <h1 class="mt-6 text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">
                Sistem Manajemen Rumah Kos
            </h1>

            <p class="mt-3 max-w-md text-sm leading-relaxed text-slate-500">
                Kelola kamar, penghuni, tagihan bulanan, keluhan, serta laporan PDF dan Excel dalam satu tempat.
            </p>

            <Link
                :href="$page.props.auth?.user ? route('dashboard') : route('login')"
                class="mt-7 inline-flex items-center gap-2 rounded-xl bg-teal-700 px-6 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-teal-800"
            >
                <span>{{ $page.props.auth?.user ? 'Buka Dashboard' : 'Masuk ke Sistem' }}</span>
                <span>&rarr;</span>
            </Link>
        </main>

        <footer class="border-t border-slate-200/70 bg-white py-4 text-center text-xs text-slate-400">
            KosanKu &copy; {{ new Date().getFullYear() }}
        </footer>
    </div>
</template>