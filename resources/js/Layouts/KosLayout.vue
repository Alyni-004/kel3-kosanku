<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    judul: { type: String, default: '' },
    collapsible: { type: Boolean, default: true },
    closable: { type: Boolean, default: true },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash ?? {});
const isAdmin = computed(() => user.value.role === 'admin');

const url = computed(() => page.url);
const dalam = (awalan) => url.value.startsWith(awalan);

const lunasAktif = computed(() => dalam('/bills/lunas'));
const tagihanAktif = computed(() => dalam('/bills') && !lunasAktif.value);

const isOpen = ref(true);
const isVisible = ref(true);
const sidebarBuka = ref(true);

watch(
    () => page.url,
    () => {
        isOpen.value = true;
        isVisible.value = true;
    }
);

function bukaPanel() {
    isVisible.value = true;
    isOpen.value = true;
}

const menu = computed(() => {
    const m = [{ label: 'Dashboard', href: route('dashboard'), aktif: dalam('/dashboard') }];

    if (isAdmin.value) {
        m.push({ label: 'Data Kamar', href: route('rooms.index'), aktif: dalam('/rooms') });
        m.push({ label: 'Data Penghuni', href: route('tenants.index'), aktif: dalam('/tenants') });
    }

    m.push({ label: 'Data Tagihan', href: route('bills.index'), aktif: tagihanAktif.value });

    if (isAdmin.value) {
        m.push({
            label: 'Pembayaran Lunas',
            href: route('bills.lunas-index'),
            aktif: lunasAktif.value,
        });
    }

    m.push({ label: 'Keluhan', href: route('complaints.index'), aktif: dalam('/complaints') });

    m.push({ label: isAdmin.value ? 'Riwayat' : 'Riwayat Saya', href: route('activities.index'), aktif: dalam('/riwayat') });
    if (isAdmin.value) {
        m.push({ label: 'Pengguna Sistem', href: route('users.index'), aktif: dalam('/users') });
    }

    m.push({ label: 'Profil', href: route('profile.edit'), aktif: dalam('/profile') });
    m.push({ label: 'Tentang', href: route('about'), aktif: dalam('/tentang') });

    return m;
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
                <div class="px-4 pt-4">
                    <img src="/images/KosanKu-logo-latar-gelap.png" alt="KosanKu" class="h-auto w-40" />
                </div>
                <div class="px-4 pb-3 text-xs text-teal-200">
                    {{ user.name }} ({{ isAdmin ? 'Admin' : 'Penghuni' }})
                </div>

                <nav class="flex flex-wrap gap-1 px-2 pb-3 md:flex-col">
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
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="rounded border border-gray-300 bg-white px-2.5 py-1 text-base font-semibold text-gray-700 hover:bg-gray-50"
                        aria-label="Toggle sidebar"
                        @click="sidebarBuka = !sidebarBuka"
                    >
                        ☰
                    </button>
                    <h1 v-if="judul" class="text-xl font-bold text-gray-800">{{ judul }}</h1>
                </div>
                <button
                    v-if="!isVisible"
                    type="button"
                    class="k-btn"
                    @click="bukaPanel"
                >
                    + Tampilkan Panel
                </button>
            </div>

            <div
                v-if="isVisible"
                class="rounded border border-gray-200 border-t-[3px] border-t-sky-600 bg-white shadow-sm"
            >
                <div class="flex items-center justify-between border-b border-gray-100 px-4 py-2.5">
                    <span class="text-sm font-medium text-gray-600">{{ judul || 'Panel' }}</span>

                    <div class="flex items-center gap-1 text-gray-500">
                        <button
                            v-if="collapsible"
                            type="button"
                            class="rounded px-2 py-0.5 text-sm font-semibold hover:bg-gray-100 hover:text-gray-800"
                            title="Minimize / buka"
                            @click="isOpen = !isOpen"
                        >
                            {{ isOpen ? '−' : '+' }}
                        </button>
                        <button
                            v-if="closable"
                            type="button"
                            class="rounded px-2 py-0.5 text-sm font-semibold hover:bg-red-50 hover:text-red-600"
                            title="Close"
                            @click="isVisible = false"
                        >
                            ×
                        </button>
                    </div>
                </div>

                <div v-show="isOpen" class="p-4">
                    <slot />
                </div>
            </div>
        </main>
    </div>
</template>
