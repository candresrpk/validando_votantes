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
import { UserRoundPlus, Trash2, ChartNetwork, MapPinned, Phone, MessageCirclePlus, MapPin, Users, Pencil, Network, Star, Trash } from 'lucide-vue-next';
import { Separator } from '@/components/ui/separator';
import { FilterMatchMode } from '@primevue/core/api';
import InputText from 'primevue/inputtext';
import { useAuthorization } from '@app/composables/useAuthorization'
const { hasPermission } = useAuthorization();
import Dialog from 'primevue/dialog';
import Card from 'primevue/card';

const page = usePage();

const queryParams = computed(() => {
  const url = new URL(page.url, window.location.origin)
  return Object.fromEntries(url.searchParams.entries())
})

const props = defineProps([
    'leaders',
    'filters',
    'ranking',
    'totalLeaders',
    'totalFriends'
]);

const breadcrumbs = [
    {
        title: 'Líderes',
        href: '/',
    }
];

const loading = ref(false)
const inputSearch = ref(queryParams.value.inputSearch || '');
const visible = ref()
const voterDialog = ref(false);
const deleteVoterDialog = ref(false);
const voter = ref({});

const getVoters = (event) => {
  const page = event.page + 1
  const perPage = event.rows
  const sortField = event.sortField
  const sortOrder = event.sortOrder === 1 ? 'asc' : 'desc'

  loading.value = true

  router.get(route('leaders.index'), {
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
    router.get(route('leaders.show', data.id), {}, {
        preserveScroll: true,
        preserveState: true,
    })
}

const editVoter = (data) => {
    router.get(route('leaders.edit', data.id), {}, {
        preserveScroll: true,
        preserveState: true,
    })
}

const confirmDeleteVoter = (vot) => {
    voter.value = vot;
    deleteVoterDialog.value = true;
};

const deleteVoter = () => {
    router.delete(route('leaders.delete', voter.value.id), {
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
    <Head title="Líderes"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Toast />
        <div class="px-4 py-6">
            <div class="grid grid-cols-2 gap-4 mb-3">
                <Card>
                    <template #title>Total líderes</template>
                    <template #content>
                        <p class="m-0 text-[21px]">
                            {{ totalLeaders }}
                        </p>
                    </template>
                </Card>
                <Card>
                    <template #title>Total amigos</template>
                    <template #content>
                        <p class="m-0 text-[21px]">
                            {{ totalFriends }}
                        </p>
                    </template>
                </Card>
            </div>
            <DataTable :value="leaders.data" stripedRows showGridlines :lazy="true" paginator :rows="leaders.per_page" :totalRecords="leaders.total" :first="(leaders.current_page - 1) * leaders.per_page" :loading="loading" :sortField="filters.sortField" :sortOrder="filters.sortOrder === 'asc' ? 1 : filters.sortOrder === 'desc' ? -1 : 0" @page="getVoters" @sort="getVoters" :rowsPerPageOptions="[1, 5, 10, 20, 50, 100]">
                <template #header>
                    <div class="flex flex-wrap items-center justify-between">
                        <span class="font-bold text-xl">Listado de líderes</span>
                        <div class="flex flex-wrap gap-2">
                            <Button severity="secondary" @click="visible = true">
                                <Star class="text-yellow-600"/> Ranking de líderes
                            </Button>
                            <Link :href="route('leaders.create')" v-if="hasPermission('leaders.create')">
                                <Button severity="contrast">
                                    Agregar líder
                                </Button>
                            </Link>
                        </div>
                    </div>
                    <div class="flex justify-start mt-1">
                        <InputText v-model="inputSearch" @keyup.prevent.enter="getVoters" placeholder="Buscar líderes" />
                    </div>
                </template>
                <Column header="#">
                    <template #body="slotProps">
                        {{slotProps.index+1}}
                    </template>
                </Column>
                <Column header="Nombre" field="name" :sortable="leaders.data.length > 0">
                    <template #body="slotProps">
                        <div class="flex gap-1 items-center">
                            <div v-if="hasPermission('leaders.show')">
                                <Users class="cursor-pointer hover:opacity-70" @click="showVoter(slotProps.data)" alt="Visualizar líder"/>
                            </div>
                            <div>
                                {{ slotProps.data.name }}
                            </div>
                            <div v-if="hasPermission('leaders.edit')">
                                <Pencil size="20" class="cursor-pointer hover:opacity-70" @click="editVoter(slotProps.data)" alt="Editar líder"/>
                            </div>
                        </div>
                    </template>
                </Column>
                <Column header="Cédula" field="document" :sortable="leaders.data.length > 0"></Column>
                <Column header="Contacto" field="phone" :sortable="leaders.data.length > 0">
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
                <Column header="Amigos" field="friends_count" :sortable="leaders.data.length > 0"></Column>
                <Column header="Municipio de votación" field="place_city" :sortable="leaders.data.length > 0">
                    <template #body="slotProps">
                        <div class="uppercase flex">
                            {{ slotProps.data.place_city }}
                        </div>
                    </template>
                </Column>
                <Column header="Puesto de votación" field="place_name" :sortable="leaders.data.length > 0">
                    <template #body="slotProps">
                        <div class="uppercase flex">
                            {{ slotProps.data.place_name }}
                        </div>
                    </template>
                </Column>
                <Column header="Estructura">
                    <template #body="slotProps">
                        <div class="flex justify-center" v-if="hasPermission('leaders.show')">
                            <Network @click="showVoter(slotProps.data)" class="cursor-pointer"/>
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
                    <template v-if="leaders.data.length">
                        Sin resultados
                    </template>
                    <template v-else="leaders.data.length">
                        No se han encontrado líderes
                    </template>
                </template>
            </DataTable>

            <Dialog header="Ranking de líderes" position="top" v-model:visible="visible" :style="{ width: '50rem' }" pt:mask:class="backdrop-blur-sm">
                <template #header>
                    <div class="block">
                        <div class="flex mb-1">
                            <Star class="text-yellow-600 mr-2 size-8"/> <strong class="text-2xl"> Ranking de líderes </strong>
                        </div>
                        <p>Top 10 líderes con mas amigos.</p>
                    </div>
                </template>
                <DataTable :value="ranking">
                    <Column header="Nombre" field="name">
                        <template #body="slotProps">
                            <div class="flex gap-1 items-center">
                                <div v-if="hasPermission('leaders.show')">
                                    <Users class="cursor-pointer hover:opacity-70" @click="showVoter(slotProps.data)" alt="Visualizar líder"/>
                                </div>
                                <div>
                                    {{ slotProps.data.name }}
                                </div>
                                <div v-if="hasPermission('leaders.edit')">
                                    <Pencil size="20" class="cursor-pointer hover:opacity-70" @click="editVoter(slotProps.data)" alt="Editar líder"/>
                                </div>
                            </div>
                        </template>
                    </Column>
                    <Column header="Cédula" field="document"></Column>
                    <Column header="Contacto" field="phone">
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
                    <Column header="Amigos" field="friends_count"></Column>
                    <Column header="Estructura">
                        <template #body="slotProps">
                            <div class="" v-if="hasPermission('leaders.show')">
                                <Network @click="showVoter(slotProps.data)" class="cursor-pointer"/>
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </Dialog>
            <Dialog v-model:visible="deleteVoterDialog" :style="{ width: '450px' }" header="Confirmar borrado de líder" :modal="true">
                <div class="flex items-center gap-4">
                    <i class="pi pi-exclamation-triangle !text-3xl" />
                    <span v-if="voter"
                        >¿Está seguro de eliminar el líder <b>{{ voter.name }}</b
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