<script setup>
import { ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import KosLayout from '@/Layouts/KosLayout.vue';
import Pagination from '@/Components/Pagination.vue';
 
const props = defineProps({
    users: Object,
    filters: { type: Object, default: () => ({ q: '' }) },
});
 
const q = ref(props.filters?.q ?? '');
const mencari = ref(false);
let timer = null;
 
watch(q, (nilai) => {
    clearTimeout(timer);
    mencari.value = true;
    timer = setTimeout(() => {
        router.get(
            route('users.index'),
            { q: nilai.trim() || undefined },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onCancel: () => {
                    mencari.value = false;
                },
                onFinish: () => {
                    mencari.value = false;
                },
            }
        );
    }, 350);
});
 
const form = useForm({ name: '', email: '', password: '' });
 
const tambah = () => form.post(route('users.store'), { preserveScroll: true, onSuccess: () => form.reset() });
 
const nomorBaris = (idx) => (props.users?.from ?? 1) + idx;
 
function toggle(u) {
    const aksi = u.is_active ? 'Nonaktifkan' : 'Aktifkan';
    if (confirm(aksi + ' akun ' + u.name + '?')) {
        router.patch(route('users.toggle', u.id), {}, { preserveScroll: true });
    }
}
</script>
 
<template>
    <KosLayout judul="Pengguna Sistem">
        <form @submit.prevent="tambah" class="k-card mb-4 grid max-w-4xl grid-cols-1 gap-3 md:grid-cols-4 md:items-end">
            <div>
                <label class="k-label">Nama Admin</label>
                <input v-model="form.name" class="k-input" />
                <p v-if="form.errors.name" class="k-error">{{ form.errors.name }}</p>
            </div>
            <div>
                <label class="k-label">Email</label>
                <input v-model="form.email" type="email" class="k-input" />
                <p v-if="form.errors.email" class="k-error">{{ form.errors.email }}</p>
            </div>
            <div>
                <label class="k-label">Password</label>
                <input v-model="form.password" type="password" class="k-input" autocomplete="new-password" />
                <p v-if="form.errors.password" class="k-error">{{ form.errors.password }}</p>
            </div>
            <button class="k-btn justify-center" :disabled="form.processing">+ Tambah Admin</button>
        </form>
 
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <input
                v-model="q"
                type="search"
                class="k-input max-w-xs"
                placeholder="Cari nama, email, peran, atau kode..."
            />
            <span v-if="mencari" class="text-xs text-teal-700">Mencari...</span>
        </div>
 
        <div class="k-card overflow-x-auto p-0">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="k-th w-12">No</th>
                        <th class="k-th">Nama</th>
                        <th class="k-th">Email</th>
                        <th class="k-th">Peran</th>
                        <th class="k-th">Kode Penghuni</th>
                        <th class="k-th">Status</th>
                        <th class="k-th">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="(u, idx) in users.data" :key="u.id">
                        <td class="k-td">{{ nomorBaris(idx) }}</td>
                        <td class="k-td font-medium">{{ u.name }}</td>
                        <td class="k-td">{{ u.email }}</td>
                        <td class="k-td">{{ u.role }}</td>
                        <td class="k-td">{{ u.tenant?.kode_penghuni ?? '-' }}</td>
                        <td class="k-td">
                            <span
                                class="rounded-full px-2 py-0.5 text-xs"
                                :class="u.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                            >
                                {{ u.is_active ? 'aktif' : 'nonaktif' }}
                            </span>
                        </td>
                        <td class="k-td">
                            <button class="k-btn-light k-btn-sm" @click="toggle(u)">
                                {{ u.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!users.data?.length">
                        <td colspan="7" class="k-td text-center text-gray-400">
                            {{ q.trim() ? 'Pengguna tidak ditemukan.' : 'Belum ada pengguna.' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
 
        <Pagination :links="users.links" />
    </KosLayout>
</template>
