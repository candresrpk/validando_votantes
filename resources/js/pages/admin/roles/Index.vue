<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm,usePage, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button'
import Heading from '@/components/Heading.vue';
import { Input } from '@/components/ui/input'
import {
  Table,
  TableHeader,
  TableRow,
  TableHead,
  TableBody,
  TableCell
} from '@/components/ui/table';
import { Ellipsis } from 'lucide-vue-next';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { useToast } from '@/components/ui/toast/use-toast'
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { useAuthorization } from '@app/composables/useAuthorization'
const { hasPermission } = useAuthorization();

const { toast } = useToast()

import { ref } from 'vue'

const breadcrumbs = [
    {
        title: 'Roles',
        href: 'roles'
    }
]

const props = defineProps([
    'roles',
])

const showModal = ref(false)
const roleSelect = ref(null)

const selectRole = (role) => {
    roleSelect.value = role
    showModal.value = true
}

const closeModal = () => {
    showModal.value = false 
    setTimeout(() => (document.body.style.pointerEvents = "",document.body.style.overflow = "auto"),200)
}

const deleteRole = (id) => {
    router.delete(route('admin.roles.delete',id), {
        preserveScroll: true,
        onSuccess: () => {
            toast({
                title: 'Rol eliminado.',
                description: 'El rol ha sido eliminado con éxito!',
            });
            closeModal()
        }
    });
}
import { type SharedData } from '@/types'
const page = usePage<SharedData>();

</script>
<template>
    <Head title="Roles" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="px-4 py-6">
            <div class="space-y-4">
                <div class="flex justify-between sm:flex-row flex-col gap-2">
                    <div class="flex flex-1 items-center space-x-2">
                        <Input
                            placeholder="Buscar..."
                            class="w-full lg:w-[350px]"
                        />
                    </div>
                    <Button class="order-first sm:order-last" v-if="hasPermission('roles.create')">
                        <Link :href="route('admin.roles.create')">
                            Crear rol
                        </Link>
                    </Button>
                </div>
                <div class="rounded-md border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>
                                    ID
                                </TableHead>
                                <TableHead>
                                    Nombre
                                </TableHead>
                                <TableHead>
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <template v-if="roles.length">
                                <TableRow
                                    v-for="role in roles"
                                    :key="role.id"
                                >
                                    <TableCell>
                                        {{ role.id }}
                                    </TableCell>
                                    <TableCell>
                                        {{ role.name }}
                                    </TableCell>
                                    <TableCell>
                                        <DropdownMenu>
                                            <DropdownMenuTrigger>
                                                <Button variant="outline" size="icon">
                                                    <Ellipsis class="" />
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent>
                                            <DropdownMenuItem v-if="hasPermission('roles.edit')" @click="router.visit(route('admin.roles.edit',role.id))" class="cursor-pointer">
                                                Editar
                                            </DropdownMenuItem>
                                            <DropdownMenuSeparator />
                                            <DropdownMenuItem v-if="hasPermission('roles.delete')" class="text-red-600 cursor-pointer" @click="selectRole(role)">
                                                Eliminar
                                            </DropdownMenuItem>
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    </TableCell>
                                </TableRow>
                            </template>
                            <TableRow v-else>
                                <TableCell
                                    colspan="3"
                                    class="h-24 text-center"
                                >
                                    No hay roles para mostrar.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </div>
        </div>
        <AlertDialog v-model:open="showModal" v-if="hasPermission('roles.delete')">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>¿Estás seguro de eliminar el rol?</AlertDialogTitle>
                    <AlertDialogDescription>
                    El rol será eliminado permanentemente.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel @click="closeModal">Cancelar</AlertDialogCancel>
                    <AlertDialogAction @click="deleteRole(roleSelect?.id)">Continuar</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </AppLayout>
</template>