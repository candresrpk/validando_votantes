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
import { Ellipsis, ChevronLeft, ChevronRight, ChevronsRight, ChevronsLeft } from 'lucide-vue-next'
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
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'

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

import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/components/ui/dialog'

import { ref } from 'vue'
import { useAuthorization } from '@app/composables/useAuthorization'
const { hasPermission } = useAuthorization();

const { toast } = useToast()

const breadcrumbs = [
    {
        title: 'Permisos',
        href: 'permissions'
    }
]

const props = defineProps([
    'permissions'
])

const showModal = ref(false)
const showModalEdit = ref(false)
const permissionSelectDelete = ref(null)
const permissionSelectEdit = ref(null)

const selectPermissionDelete = (permission) => {
    permissionSelectDelete.value = permission
    showModal.value = true
}

const form = useForm({
    name: ''
})

const closeModal = () => {
    showModal.value = false
    setTimeout(() => (document.body.style.pointerEvents = "",document.body.style.overflow = "auto"),200)
}

const deletePermission = (id) => {
    form.delete(route('admin.permissions.delete',id), {
        preserveScroll: true,
        onSuccess: () => {
            toast({
                title: 'Permiso eliminado.',
                description: 'El permiso ha sido eliminado con éxito!'
            });
            closeModal()
        }
    });
}

const page = usePage<SharedData>();

const selectPermissionEdit = (permission) => {
    permissionSelectEdit.value = permission
    showModalEdit.value = true
    form.name = permission.name
}

const modalEditChange = () => {
    permissionSelectEdit.value = null
    form.name = ''
}

const submit = () => {
    if(permissionSelectEdit.value){
        form.put(route('admin.permissions.update',permissionSelectEdit.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                router.reload()
                showModalEdit.value = false
                toast({
                    title: 'Permiso actualizado.',
                    description: 'El permiso ha sido actualizado con éxito!',
                });
            }
        });
    }else{
        form.post(route('admin.permissions.store'), {
            preserveScroll: true,
            onSuccess: () => {
                router.reload()
                showModalEdit.value = false
                toast({
                    title: 'Permiso creado.',
                    description: 'El permiso ha sido creado con éxito!',
                });
            }
        });
    }
}

</script>
<template>
    <Head title="Permisos" />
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
                    <Button class="order-first sm:order-last" v-if="hasPermission('permissions.create')">
                        <span @click="showModalEdit = true">
                            Crear permiso
                        </span>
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
                            <template v-if="permissions.total">
                                <TableRow
                                    v-for="permission in permissions.data"
                                    :key="permission.id"
                                >
                                    <TableCell>
                                        {{ permission.id }}
                                    </TableCell>
                                    <TableCell>
                                        {{ permission.name }}
                                    </TableCell>
                                    <TableCell>
                                        <DropdownMenu>
                                            <DropdownMenuTrigger>
                                                <Button variant="outline" size="icon">
                                                    <Ellipsis class="" />
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent>
                                            <DropdownMenuItem v-if="hasPermission('permissions.edit')" @click="selectPermissionEdit(permission)" class="cursor-pointer" >
                                                Editar
                                            </DropdownMenuItem>
                                            <DropdownMenuSeparator />
                                            <DropdownMenuItem v-if="hasPermission('permissions.delete')" class="text-red-600 cursor-pointer" @click="selectPermissionDelete(permission)">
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
                                    No hay permisos para mostrar.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
                <PaginationTable :pagination="permissions" />
            </div>
        </div>
        <AlertDialog v-model:open="showModal" v-if="hasPermission('permissions.delete')">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>¿Estás seguro de eliminar el permiso?</AlertDialogTitle>
                    <AlertDialogDescription>
                    El permiso será eliminado permanentemente.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel @click="closeModal">Cancelar</AlertDialogCancel>
                    <AlertDialogAction @click="deletePermission(permissionSelectDelete?.id)">Continuar</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
        <Dialog v-model:open="showModalEdit" v-on:update:open="modalEditChange" v-if="hasPermission('permissions.create','permissions.edit')">
            <DialogContent class="sm:max-w-[425px]">
            <DialogHeader>
                <DialogTitle><span v-if="permissionSelectEdit">Editar permiso</span><span v-else>Crear permiso</span></DialogTitle>
                <DialogDescription>
                Realizar cambios en los permisos de acceso al sistema.
                </DialogDescription>
            </DialogHeader>
            <div class="grid gap-4 py-2">
                <form @submit.prevent="submit">
                    <div>
                        <Label for="name">Nombre *</Label>
                        <Input
                            id="name"
                            type="text"
                            class="mt-1 block w-full"
                            autocomplete="name"
                            placeholder="Nombre"
                            v-model="form.name"
                            required
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <DialogFooter>
                        <div class="mt-5">
                            <Button :disabled="form.processing" type="submit">Guardar</Button>
                        </div>
                    </DialogFooter>
                </form>
            </div>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>