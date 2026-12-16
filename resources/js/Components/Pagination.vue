<script setup>
import { Link } from '@inertiajs/vue3';
 
defineProps({ links: { type: Array, default: () => [] } });
</script>
 
<template>
    <nav v-if="links.length > 3" class="mt-4 flex flex-wrap gap-1">
        <template v-for="(l, i) in links" :key="i">
            <span v-if="!l.url" class="px-3 py-1 text-sm text-gray-400" v-html="l.label" />
            <Link
                v-else
                :href="l.url"
                preserve-scroll
                class="rounded border px-3 py-1 text-sm"
                :class="l.active ? 'border-teal-700 bg-teal-700 text-white' : 'bg-white hover:bg-gray-50'"
                v-html="l.label"
            />
        </template>
    </nav>
</template>
