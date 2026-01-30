<script setup lang="ts">
import { Head, useForm, router,usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Heading from '@/components/Heading.vue';
import { type SharedData } from '@/types';
import { Separator } from '@/components/ui/separator';
import { ref } from 'vue'
import FormVoter from '@app/components/voter/FormVoter.vue';
import { BookUser } from 'lucide-vue-next'

const page = usePage<SharedData>();
const user = page.props.auth.user as User;

const props = defineProps([
    'hashedVoterId',
]);


</script>
<template>
    <Head title="Crear votante" />
    <AppLayout>
        <div class="px-4 py-6">
            <Heading title="Crear votante" description="Completa los siguientes campos del formulario para poder crear un votante.">
                <template #iconTitle>
                    <BookUser class="me-1"/>
                </template>
            </Heading>
            <FormVoter 
                profile="friend"
                action="create"
                :guest="true"
                :disallowUploadMasive="!user"
                :hashedVoterId="hashedVoterId"
            />
        </div>
    </AppLayout>
</template>