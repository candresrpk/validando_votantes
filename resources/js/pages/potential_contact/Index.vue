<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button'
import Heading from '@/components/Heading.vue';
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { type SharedData } from '@/types'
import InputError from '@/components/InputError.vue';
import { useToast } from '@/components/ui/toast/use-toast'
import { Ellipsis, ChevronLeft, ChevronRight, ChevronsRight, ChevronsLeft, UserRoundCheck } from 'lucide-vue-next'
import PaginationTable from '@app/components/PaginationTable.vue';
import {
  Table,
  TableHeader,
  TableRow,
  TableHead,
  TableBody,
  TableCell
} from '@/components/ui/table';
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { Badge } from '@/components/ui/badge'

import { ref, watch } from 'vue'
import { useAuthorization } from '@app/composables/useAuthorization'
const { hasPermission } = useAuthorization();

const { toast } = useToast()

const breadcrumbs = [
    {
        title: 'Contactos potenciales',
        href: 'potential_contact'
    }
]

const props = defineProps([
    'potential_contacts',
    'search',
    'checked'
])

const showModal = ref(false)
const search = ref(props.search)
const contactStatus = ref(props.checked)
const form = useForm()

const closeModal = () => {
    showModal.value = false
    setTimeout(() => (document.body.style.pointerEvents = "",document.body.style.overflow = "auto"),200)
}

const page = usePage<SharedData>();

const searchPotentialContacts = () => {
    router.get(route('potential_contact.index'),{
        search: search.value,
        checked: contactStatus.value
    });
}

const checkPotentialContact = (contact) => {
    form.put(route('potential_contact.update',contact.id), {
        preserveScroll: true,
        onSuccess: () => {
            toast({
                title: 'Contacto potencial revisado.',
                description: 'El contacto potencial ha sido revisado con éxito!'
            });
        }
    });
}

watch(contactStatus, () => {
    searchPotentialContacts();
}, { deep: true });

</script>
<template>
    <Head title="Contactos potenciales" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="px-4 py-6">
            <div class="space-y-4">
                <div class="flex sm:flex-row flex-col gap-2">
                    <div class="flex items-center space-x-2">
                        <Input
                            placeholder="Buscar..."
                            class="w-full lg:w-[350px]"
                            v-model="search"
                            @keyup.enter="searchPotentialContacts"
                        />
                    </div>
                    <div>
                        <Select v-model="contactStatus">
                            <SelectTrigger>
                                <SelectValue placeholder="Selecciona un estado" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value="1">
                                        Pendiente
                                    </SelectItem>
                                    <SelectItem value="2">
                                        Revisado
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
                <div class="rounded-md border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>
                                    ID
                                </TableHead>
                                <TableHead>
                                    Interesado
                                </TableHead>
                                <TableHead>
                                    Nombre candidato
                                </TableHead>
                                <TableHead>
                                    Fecha solicitud
                                </TableHead>
                                <TableHead>
                                    Estado
                                </TableHead>
                                <TableHead>
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <template v-if="potential_contacts.total">
                                <TableRow
                                    v-for="contact in potential_contacts.data"
                                    :key="contact.id"
                                >
                                    <TableCell>
                                        {{ contact.id }}
                                    </TableCell>
                                    <TableCell>
                                        {{ contact.user.name }}
                                    </TableCell>
                                    <TableCell>
                                        {{ contact.candidate_name }}
                                    </TableCell>
                                    <TableCell>
                                       {{ contact.created_at_formatted }}
                                       <br>
                                       <small>{{ contact.created_at }}</small>
                                    </TableCell>
                                    <TableCell>
                                        <Badge v-if="!contact.checked">Pendiente</Badge>
                                        <Badge v-if="contact.checked" variant="secondary" class="bg-green-700">Revisado</Badge>
                                    </TableCell>
                                    <TableCell>
                                        <div v-if="!contact.checked">
                                            <Button @click="checkPotentialContact(contact)" variant="secondary" size="icon" title="Marcar contacto como revisado">
                                                <UserRoundCheck class="w-4 h-4" />
                                            </Button>
                                        </div>
                                        <div v-else>
                                            <p class="flex"><UserRoundCheck class="mr-1" size="15"/> {{ contact.user_checked.name }}</p>
                                            <p>
                                                <small>{{ contact.checked_at }}</small>
                                            </p>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </template>
                            <TableRow v-else>
                                <TableCell
                                    colspan="6"
                                    class="h-24 text-center"
                                >
                                    No hay contactos potenciales para mostrar.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
                <PaginationTable :pagination="potential_contacts" />
            </div>
        </div>
    </AppLayout>
</template>