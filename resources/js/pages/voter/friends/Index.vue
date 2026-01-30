<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, Link, usePage } from '@inertiajs/vue3';
import { ref, onMounted, reactive, watch, computed } from 'vue';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Select from 'primevue/select';
import ProgressSpinner from 'primevue/progressspinner';
import Toast from "primevue/toast";
import { UserRoundPlus, Trash2, ChartNetwork, MapPinned, Phone, MessageCirclePlus, MapPin, User, Pencil, Trash } from 'lucide-vue-next';
import { Separator } from '@/components/ui/separator';
import { FilterMatchMode } from '@primevue/core/api';
import InputText from 'primevue/inputtext';
import { useAuthorization } from '@app/composables/useAuthorization'
const { hasPermission } = useAuthorization();
import Dialog from 'primevue/dialog';

const page = usePage();

const queryParams = computed(() => {
  const url = new URL(page.url, window.location.origin)
  return Object.fromEntries(url.searchParams.entries())
})

const props = defineProps([
    'friends',
    'filters'
]);

const breadcrumbs = [
    {
        title: 'Amigos',
        href: '/',
    }
];

const loading = ref(false)
const inputSearch = ref(queryParams.value.inputSearch || '');
const voterDialog = ref(false);
const deleteVoterDialog = ref(false);
const voter = ref({});

const getVoters = (event) => {
  const page = event.page + 1
  const perPage = event.rows
  const sortField = event.sortField
  const sortOrder = event.sortOrder === 1 ? 'asc' : 'desc'

  loading.value = true

  router.get(route('friends.index'), {
    page,
    per_page: perPage,
    sortField,
    sortOrder,
    inputSearch: inputSearch.value,
  }, {
    preserveScroll: true,
    preserveState: true,
    replace: true,
    onFinish: () => {
      loading.value = false
    },
  })
}

const showVoter = (data) => {
    router.get(route('friends.show', data.id), {}, {
        preserveScroll: true,
        preserveState: true,
    })
}

const editVoter = (data) => {
    router.get(route('friends.edit', data.id), {}, {
        preserveScroll: true,
        preserveState: true,
    })
}

const confirmDeleteVoter = (vot) => {
    voter.value = vot;
    deleteVoterDialog.value = true;
};

const deleteVoter = () => {
    router.delete(route('friends.delete', voter.value.id), {
        preserveScroll: true,
        preserveState: true,
        onFinish: (res) => {
            deleteVoterDialog.value = false;
            voter.value = {};
        }
    })
}

</script>
<template>
    <Head title="Amigos"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Toast />
        <div class="px-4 py-6">
            <DataTable :value="friends.data" stripedRows showGridlines :lazy="true" paginator :rows="friends.per_page" :totalRecords="friends.total" :first="(friends.current_page - 1) * friends.per_page" :loading="loading" :sortField="filters.sortField" :sortOrder="filters.sortOrder === 'asc' ? 1 : filters.sortOrder === 'desc' ? -1 : 0" @page="getVoters" @sort="getVoters" :rowsPerPageOptions="[1, 5, 10, 20, 50, 100]" dataKey="id">
                <template #header>
                    <div class="flex flex-wrap items-center justify-between">
                        <span class="font-bold text-xl">Listado de amigos</span>
                        <div class="flex flex-wrap gap-2">
                            <Link :href="route('friends.create')" v-if="hasPermission('friends.create')">
                                <Button severity="contrast">
                                    Agregar amigo
                                </Button>
                            </Link>
                        </div>
                    </div>
                    <div class="flex justify-start mt-1">
                        <InputText v-model="inputSearch" @keyup.prevent.enter="getVoters" placeholder="Buscar amigos"/>
                    </div>
                </template>
                <Column header="#">
                    <template #body="slotProps">
                        {{slotProps.index+1}}
                    </template>
                </Column>
                <Column header="Nombre" field="name" :sortable="friends.data.length > 0">
                    <template #body="slotProps">
                        <div class="flex gap-1 items-center">
                            <div v-if="hasPermission('friends.show')">
                                <User class="cursor-pointer hover:opacity-70" @click="showVoter(slotProps.data)" alt="Visualizar amigo"/>
                            </div>
                            <div>
                                {{ slotProps.data.name }}
                            </div>
                            <div v-if="hasPermission('friends.edit')">
                                <Pencil size="20" class="cursor-pointer hover:opacity-70" @click="editVoter(slotProps.data)" alt="Editar amigo"/>
                            </div>
                        </div>
                    </template>
                </Column>
                <Column header="Cédula" field="document" :sortable="friends.data.length > 0"></Column>
                <Column header="Contacto" field="phone" :sortable="friends.data.length > 0">
                    <template #body="slotProps">
                        <div class="flex">
                            <div>
                                <a :href="'tel:'+slotProps.data.phone" target="_blank">
                                    <Phone />
                                </a>
                            </div>
                            <Separator orientation="vertical" class="ms-1 me-1 w-[1px] h-full h-[25px] bg-gray-300"/>
                            <div class="items-center flex">
                                <a :href="'https://api.whatsapp.com/send?phone=57'+slotProps.data.phone+'&text=Hola!'" class="" target="_blank">
                                    <i class="pi pi-whatsapp text-green-600 !text-[21px]"></i>
                                </a>
                            </div>
                            <div class="ms-1">
                                {{ slotProps.data.phone }}
                            </div>
                        </div>
                    </template>
                </Column>
                <Column header="Municipio de votación" field="place_city" :sortable="friends.data.length > 0">
                    <template #body="slotProps">
                        <div class="uppercase flex">
                            {{ slotProps.data.place_city }}
                        </div>
                    </template>
                </Column>
                <Column header="Puesto de votación" field="place_name" :sortable="friends.data.length > 0">
                    <template #body="slotProps">
                        <div class="uppercase flex">
                            {{ slotProps.data.place_name }}
                        </div>
                    </template>
                </Column>
                <Column header="Acciones">
                    <template #body="slotProps">
                        <div class="flex justify-center">
                            <Trash class="text-red-600 cursor-pointer" @click="confirmDeleteVoter(slotProps.data)" />
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <template v-if="friends.data.length">
                        Sin resultados
                    </template>
                    <template v-else="friends.data.length">
                        No se han agregado amigos
                    </template>
                </template>
            </DataTable>
            <Dialog v-model:visible="deleteVoterDialog" :style="{ width: '450px' }" header="Confirmar borrado de amigo" :modal="true">
                <div class="flex items-center gap-4">
                    <i class="pi pi-exclamation-triangle !text-3xl" />
                    <span v-if="voter"
                        >¿Está seguro de eliminar el amigo <b>{{ voter.name }}</b
                        >?</span
                    >
                </div>
                <template #footer>
                    <Button label="Cancelar" icon="pi pi-times" text @click="deleteVoterDialog = false" severity="secondary" variant="text" />
                    <Button label="Si" icon="pi pi-check" @click="deleteVoter" severity="danger" />
                </template>
            </Dialog>
        </div>
    </AppLayout>
</template>