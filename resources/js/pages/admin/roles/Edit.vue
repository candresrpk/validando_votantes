<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

const props = defineProps([
    'permissions',
    'role'
])

const breadcrumbs = [
    {
        title: 'Roles',
        href: '/admin/roles'
    },
    {
        title: 'Editar',
        href: 'edit'
    }
]

const form = useForm({
    name: props.role.name,
    permissions: props.role.permissions.map(item => item.id)
})

const submit = () => {
    form.put(route('admin.roles.update',props.role.id), {
        preserveScroll: true,
    });
}
</script>
<template>
    <Head title="Crear rol" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="px-4 py-6">
            <Heading title="Crear rol" />
            <form @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-1 gap-4">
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
                    <div>
                        <Label for="permissions">Permisos *</Label>
                        <Select v-model="form.permissions" multiple  name="permissions[]">
                            <SelectTrigger>
                                <SelectValue placeholder="Seleccionar permisos" disabled/>
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem v-for="permission in permissions" :key="permission.id" :value="permission.id">
                                        {{ permission.name }}
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
                <div class="mt-4">
                    <Button :disabled="form.processing" type="submit">Actualizar rol</Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>