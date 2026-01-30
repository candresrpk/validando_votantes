<script setup lang="ts">
import { Head, useForm, router,usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Heading from '@/components/Heading.vue';
import { type SharedData } from '@/types';
import { Separator } from '@/components/ui/separator';
import { ref } from 'vue'
import FormVoter from '@app/components/voter/FormVoter.vue';
import { Zap } from 'lucide-vue-next'

const breadcrumbs = [
    {
        title: 'Dinamizadores',
        href: '/dynamizers'
    },
    {
        title: 'Crear',
        href: 'create'
    }
]

</script>
<template>
    <Head title="Crear dinamizador" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="px-4 py-6">
            <Heading title="Crear dinamizador" description="Completa los siguientes campos del formulario para poder crear un dinamizador.">
                <template #iconTitle>
                    <Zap class="me-1"/>
                </template>
            </Heading>
            <FormVoter 
                profile="dynamizer"
                action="create"
            />
        </div>
    </AppLayout>
</template>