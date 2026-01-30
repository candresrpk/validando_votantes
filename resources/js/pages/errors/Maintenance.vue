<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

const breadcrumbs = [
    {
        title: 'Página en Mantenimiento',
        href: '/',
    }
];
</script>
<template>
    <Head title="Mantenimiento"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-[80vh] items-center justify-center">
            <div class="text-center">
                <h1 class="text-4xl font-bold mb-4">Sitio en Mantenimiento</h1>
                <p class="text-lg">Estamos trabajando para mejorar tu experiencia. Por favor, vuelve más tarde.</p>
            </div>
        </div>
    </AppLayout>
</template>