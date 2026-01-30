<script setup>
import MapBoxMap from '@/app/components/MapBoxMap.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps([
    'center'
])

</script>
<template>
    <AppLayout>
        <Link href="/geomap/2019/68">
            Hola mundo
        </Link>
        <MapBoxMap :center="center"/>
    </AppLayout>
</template>