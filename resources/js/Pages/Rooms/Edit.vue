<script setup>
import KosLayout from '@/Layouts/KosLayout.vue';
import RoomForm from '@/Components/RoomForm.vue';
 
defineProps({ room: Object });
</script>
 
<template>
    <KosLayout judul="Edit Kamar">
        <RoomForm :room="room" />
    </KosLayout>
</template>
