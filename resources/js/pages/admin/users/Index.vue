<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuSeparator,
  DropdownMenuShortcut,
  DropdownMenuSub,
  DropdownMenuSubContent,
  DropdownMenuSubTrigger,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Ellipsis, ChevronLeft, ChevronRight, ChevronsRight, ChevronsLeft } from 'lucide-vue-next'
import { ref } from 'vue';
const breadcrumbs = [
    {
        title: 'Usuarios',
        href: 'users'
    }
]

const props = defineProps([
    'users',
    'filters'
])

const search = ref(props.filters.search || '');

const deleteUser = (user) => {
    router.delete(route('admin.users.destroy',user.id),{
        preserveScroll: true
    })
}

const filter = () => {
    router.get(route('admin.users.index'),{
        search: search.value
    });
}
</script>
<template>
    <Head title="Usuarios" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="px-4 py-6">
            <div class="space-y-4">
                <div class="flex justify-between sm:flex-row flex-col gap-2">
                    <div class="flex flex-1 items-center space-x-2">
                        <Input
                            placeholder="Buscar..."
                            class="w-full lg:w-[350px]"
                            v-model="search"
                            @keyup.enter="filter"
                        />
                    </div>
                    <Button class="order-first sm:order-last">
                        <Link :href="route('admin.users.create')">
                            Crear usuario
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
                                    Email
                                </TableHead>
                                <TableHead>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <template v-if="users.total">
                                <TableRow
                                    v-for="user in users.data"
                                    :key="user.id"
                                >
                                    <TableCell>
                                        {{ user.id }}
                                    </TableCell>
                                    <TableCell>
                                        {{ user.name }}
                                    </TableCell>
                                    <TableCell>
                                        {{ user.email }}
                                    </TableCell>
                                    <TableCell>
                                        <DropdownMenu>
                                            <DropdownMenuTrigger as-child>
                                                <Button variant="outline" size="icon">
                                                    <Ellipsis class="" />
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent align="end" class="w-[160px]">
                                                <DropdownMenuItem @click="router.visit(route('admin.users.edit',user.id))">
                                                    Editar
                                                </DropdownMenuItem>
                                                <DropdownMenuSeparator />
                                                <DropdownMenuItem @click="deleteUser(user)">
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
                                    No hay usuarios para mostrar.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
                <PaginationTable :pagination="users" />
            </div>
        </div>
    </AppLayout>
</template>