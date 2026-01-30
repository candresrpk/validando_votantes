<script setup lang="ts">
import { Head, useForm, router,usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Heading from '@/components/Heading.vue';
import { type SharedData } from '@/types';
import { Separator } from '@/components/ui/separator';
import { ref } from 'vue'
import FormVoter from '@app/components/voter/FormVoter.vue';
import { BookUser } from 'lucide-vue-next'

const props = defineProps({
    'voter': {
        type: Object,
        required: true
    }
})

const breadcrumbs = [
    {
        title: 'Amigos',
        href: '/friends'
    },
    {
        title: 'Editar',
        href: 'edit'
    }
]

</script>
<template>
    <Head title="Editar amigo" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="px-4 py-6">
            <Heading title="Editar amigo" description="Completa los siguientes campos del formulario para poder actualizar un amigo.">
                <template #iconTitle>
                    <BookUser class="me-1"/>
                </template>
            </Heading>
            <FormVoter 
                profile="friend"
                action="update"
                :voter="voter"
            />
        </div>
    </AppLayout>
</template>