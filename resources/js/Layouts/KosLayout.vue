<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

defineProps({
    judul: { type: String, default: '' },
    collapsible: { type: Boolean, default: true },
    closable: { type: Boolean, default: true },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const flash = computed(() => page.props.flash ?? {});
const isAdmin = computed(() => user.value?.role === 'admin');

const fotoProfil = computed(() => {
    const u = user.value;
    if (!u) return '';

    const raw =
        u.role === 'penghuni'
            ? (u.tenant?.foto ?? u.foto_profil)
            : (u.foto ?? u.avatar_url ?? u.foto_profil ?? u.photo_url);

    if (!raw) return '';
    if (/^(https?:)?\/\//.test(raw) || raw.startsWith('/')) return raw;

    return `/storage/${String(raw).replace(/^(storage\/|public\/)/, '')}`;
});

const inisial = computed(() => {
    const nama = user.value?.name?.trim() || 'K';
    return nama
        .split(/\s+/)
        .slice(0, 2)
        .map((s) => s[0]?.toUpperCase() ?? '')
        .join('');
});

const dalam = (awalan) => page.url.startsWith(awalan);
const lunasAktif = computed(() => dalam('/bills/lunas'));
const tagihanAktif = computed(() => dalam('/bills') && !lunasAktif.value);

const isOpen = ref(true);
const isVisible = ref(true);
const sidebarBuka = ref(true);

watch(() => page.url, () => {
    isOpen.value = true;
    isVisible.value = true;
});

const menu = computed(() => {
    const items = [{ label: 'Dashboard', href: route('dashboard'), aktif: dalam('/dashboard') }];

    if (isAdmin.value) {
        items.push(
            { label: 'Data Kamar', href: route('rooms.index'), aktif: dalam('/rooms') },
            { label: 'Data Penghuni', href: route('tenants.index'), aktif: dalam('/tenants') }
        );
    }

    items.push({ label: 'Data Tagihan', href: route('bills.index'), aktif: tagihanAktif.value });

    if (isAdmin.value) {
        items.push(
            { label: 'Pembayaran Lunas', href: route('bills.lunas-index'), aktif: lunasAktif.value },
            { label: 'Laporan', href: route('reports.index'), aktif: dalam('/laporan') }
        );
    }

    items.push(
        { label: 'Keluhan', href: route('complaints.index'), aktif: dalam('/complaints') },
        { label: isAdmin.value ? 'Riwayat' : 'Riwayat Saya', href: route('activities.index'), aktif: dalam('/riwayat') }
    );

    if (isAdmin.value) {
        items.push({ label: 'Pengguna Sistem', href: route('users.index'), aktif: dalam('/users') });
    }

    return items;
});
</script>

<template>
    <Head :title="judul" />

    <div class="min-h-screen bg-gray-100 md:flex">
        <aside
            class="overflow-hidden bg-teal-800 text-teal-50 transition-[width,opacity] duration-300 ease-in-out md:min-h-screen md:flex-shrink-0"
            :class="sidebarBuka ? 'w-full opacity-100 md:w-60' : 'w-0 opacity-0 md:w-0'"
        >
            <div class="w-60 max-w-full">
                <div class="border-b border-teal-700/80 px-4 py-3.5">
                    <Link :href="route('dashboard')" class="block">
                        <img src="/images/KosanKu-logo-latar-gelap.png" alt="KosanKu" class="h-auto w-36" />
                    </Link>
                    <p class="mt-2 truncate text-xs text-teal-200">
                        {{ user?.name }} · {{ isAdmin ? 'Admin' : 'Penghuni' }}
                    </p>
                </div>

                <nav class="flex flex-wrap gap-1 px-2 py-3 md:flex-col">
                    <Link
                        v-for="item in menu"
                        :key="item.label"
                        :href="item.href"
                        class="whitespace-nowrap rounded px-3 py-2 text-sm"
                        :class="item.aktif ? 'bg-teal-600 font-semibold text-white' : 'hover:bg-teal-700'"
                    >
                        {{ item.label }}
                    </Link>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="whitespace-nowrap rounded px-3 py-2 text-left text-sm hover:bg-teal-700"
                    >
                        Logout
                    </Link>
                </nav>
            </div>
        </aside>

        <main class="min-w-0 flex-1 p-4 md:p-6">
            <div v-if="flash.success" class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-800">
                {{ flash.success }}
            </div>
            <div v-if="flash.error" class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-800">
                {{ flash.error }}
            </div>

            <div class="mb-4 flex items-center justify-between gap-2">
                <div class="flex min-w-0 items-center gap-2">
                    <button
                        type="button"
                        class="rounded border border-gray-300 bg-white px-2.5 py-1 text-base font-semibold text-gray-700 hover:bg-gray-50"
                        aria-label="Toggle sidebar"
                        @click="sidebarBuka = !sidebarBuka"
                    >
                        ☰
                    </button>
                    <h1 v-if="judul" class="truncate text-xl font-bold text-gray-800">{{ judul }}</h1>
                </div>

                <Link
                    :href="route('profile.edit')"
                    class="flex shrink-0 items-center gap-2 rounded-full border bg-white py-1 pl-1.5 pr-3 text-xs transition"
                    :class="dalam('/profile') ? 'border-teal-600 ring-1 ring-teal-600/30' : 'border-gray-200 hover:border-teal-600'"
                    title="Edit profil & foto"
                >
                    <img
                        v-if="fotoProfil"
                        :src="fotoProfil"
                        :alt="user?.name"
                        class="h-7 w-7 rounded-full object-cover"
                    />
                    <span
                        v-else
                        class="flex h-7 w-7 items-center justify-center rounded-full bg-teal-700 font-semibold text-white"
                    >
                        {{ inisial }}
                    </span>
                    <span class="hidden max-w-[120px] truncate font-medium text-gray-700 sm:inline">
                        {{ user?.name }}
                    </span>
                </Link>
            </div>

            <slot />
        </main>
    </div>
</template>