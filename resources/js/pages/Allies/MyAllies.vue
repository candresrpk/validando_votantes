<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, Link } from '@inertiajs/vue3';
import { ref, onMounted, reactive, watch, computed } from 'vue';
import { Button } from '@/components/ui/button';
import Dialog from 'primevue/dialog';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import InputText from 'primevue/inputtext';
import axios, { all } from 'axios'
import Select from 'primevue/select';
import ProgressSpinner from 'primevue/progressspinner';
import { useToast } from "primevue/usetoast";
import Toast from "primevue/toast";
import { UserRoundPlus, Trash2, ChartNetwork, MapPinned } from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge'
import ConfirmDialog from 'primevue/confirmdialog';
import { useConfirm } from "primevue/useconfirm";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card'
import { FilterMatchMode } from '@primevue/core/api';
const toast = useToast();
const confirm = useConfirm();

const props = defineProps([
    'configHistoryElectoral','departments',
    'years','categories','allies','totalVotesAllies'
])

const breadcrumbs = [
    {
        title: 'Mis aliados',
        href: '/',
    }
];

const cities = ref([])
const addAllyDialog = ref(false)
const candidates = ref(null)
const loadingCandidates = ref(false)
const loadingCities = ref(false)
const loadingAddCandidates = ref(false)
const countAddAllies = ref(0)
const formCandidates = reactive({
    year: props.years.length > 0 ? props.years[0] : null,
    categorie: null,
    department: null,
    city: null,
    search: null
})
const filters = ref({
    global: { value: null, matchMode: FilterMatchMode.CONTAINS }
});

const candidatesCodes = computed(() => {
    if(props.allies.length < 1) return null;
    return props.allies.map(item => item.candidate_code)
})

const mostRecentYear = computed(() => {
  if (!props.allies.length) return null
  return Math.max(...props.allies.map(item => item.year))
})

const loadCandidates = () => {
    loadingCandidates.value = true
    axios.get(route('allies.filterCandidates',formCandidates))
    .then(response => {
        candidates.value = response.data
    })
    .finally(response => {
        loadingCandidates.value = false
    })
}

const loadCities = () => {
    loadingCities.value = true
    axios.get(route('allies.filterCities',{department: formCandidates.department}))
    .then(response => {
        cities.value = response.data
    })
    .finally(response => {
        loadingCities.value = false
    })
}

const addAlly = (data) => {
    loadingAddCandidates.value = true
    axios.post(route('allies.add'),{
        candidate_code: data.candidate_code,
        year: data.year
    })
    .then(response => {
        data.ally_id = response.data.ally_id;
        countAddAllies.value ++;
        toast.add({ severity: 'success', summary: 'Agregado', life: 1500 });
    })
    .finally(() => loadingAddCandidates.value = false)
}

const deleteAlly = (ally_id) => {
    confirm.require({
        message: '¿Seguro que deseas quitar este aliado de la lista?',
        header: 'Eliminar candidato',
        icon: 'pi pi-info-circle',
        rejectLabel: 'Cancel',
        rejectProps: {
            label: 'Cancelar',
            severity: 'secondary',
            outlined: true
        },
        acceptProps: {
            label: 'Quitar',
            severity: 'danger'
        },
        accept: () => {
            router.delete(route('allies.destroy',{ally: ally_id}));
            toast.add({ severity: 'info', summary: 'Eliminado', life: 1500 });
        },
    });
}

watch(addAllyDialog,() => {
    if(!addAllyDialog.value && countAddAllies.value > 0){
        countAddAllies.value = 0;
        router.reload();
    }
})

watch(() => formCandidates.department,() => {
    if(formCandidates.department){
        loadCities();
    } else {
        cities.value = [];
    }
})
</script>
<template>
    <Head title="Mis aliados"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Toast />
        <ConfirmDialog></ConfirmDialog>
        <div class="px-4 py-6">
            <div class="grid md:grid-cols-2 gap-2 mb-2">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm text-1xl">
                            Total aliados
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {{new Intl.NumberFormat('es-CO').format(allies.length)}}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm text-1xl">
                            Total votos
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {{new Intl.NumberFormat('es-CO').format(totalVotesAllies)}}
                    </CardContent>
                </Card>
            </div>
            <DataTable :value="allies" v-model:filters="filters" :globalFilterFields="['candidate_name']" stripedRows showGridlines>
                <template #header>
                    <div class="flex flex-wrap items-center justify-between">
                        <span class="font-bold text-xl">Listado de candidatos aliados</span>
                        <div class="flex flex-wrap gap-2">
                            <Button variant="secondary" as-child>
                                <a target="_blank" :href="route('history_electoral',{
                                    configHistoryElectoral: mostRecentYear,
                                    electoralCategorie: 0,
                                    candidates: candidatesCodes,
                                    navigation: 1
                                })">
                                    <MapPinned/> Ver en mapa
                                </a>
                            </Button>
                            <Button variant="secondary" as-child>
                                <a target="_blank" :href="route('electoral_comparison.index',{
                                    candidates: candidatesCodes,
                                    year: mostRecentYear
                                })">
                                    <ChartNetwork/> Comparar aliados
                                </a>
                            </Button>
                            <Button @click="addAllyDialog = true">
                                <UserRoundPlus/> Agregar aliado
                            </Button>
                        </div>
                    </div>
                    <div v-if="allies.length" class="flex justify-start mt-1">
                        <InputText v-model="filters['global'].value" placeholder="Buscar aliado" />
                    </div>
                </template>
                <Column header="Año" field="year" sortable ></Column>
                <Column header="Candidato" field="candidate_name" sortable></Column>
                <Column field="total_votes" header="Votos" sortable>
                    <template #body="slotProps">
                        {{ new Intl.NumberFormat('es-CO').format(slotProps.data.total_votes) }}
                    </template>
                </Column>
                <Column class="w-24 !text-end">
                    <template #body="slotProps">
                        <Button title="Borrar aliado" @click="deleteAlly(slotProps.data.id)" variant="destructive" size="icon">
                            <Trash2/>
                        </Button>
                    </template>
                </Column>
                <template #empty>
                    <template v-if="allies.length">
                        Sin resultados
                    </template>
                    <template v-else="allies.length">
                        No se han agregado aliados
                    </template>
                </template>
            </DataTable>
            <Dialog v-model:visible="addAllyDialog" header="Agregar aliados" :style="{ width: '80vw' }" maximizable modal :contentStyle="{ height: '70vh' }">
                <div class="flex flex-col h-full">
                    <form v-if="true" @submit.prevent="loadCandidates" class="grid md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2 mb-2">
                        <Select v-model="formCandidates.year" :options="years" placeholder="Seleccionar año"/>
                        <Select showClear v-model="formCandidates.categorie" :options="categories" optionLabel="name" optionValue="id" placeholder="Seleccionar categoría"/>
                        <Select showClear filter v-model="formCandidates.department" :options="departments" optionLabel="name" optionValue="id" placeholder="Seleccionar departamento"/>
                        <Select :disabled="loadingCities" v-if="cities.length" showClear filter v-model="formCandidates.city" :options="cities" optionLabel="name" optionValue="id" placeholder="Seleccionar ciudad"/>
                        <InputText v-model="formCandidates.search" placeholder="Nombre"/>
                        <Button @click="addAllyDialog = true" :disabled="loadingCandidates">
                            Buscar
                        </Button>
                    </form>
                    <DataTable
                        v-if="candidates !== null"
                        :value="candidates"
                        :virtualScrollerOptions="{ itemSize: 44 }"
                        :loading="loadingCandidates"
                        stripedRows
                    >
                        <Column field="candidate_name" header="Candidato" />
                        <Column>
                            <template #body="slotProps">
                                <Badge v-if="slotProps.data.ally_id" variant="secondary">Agregado</Badge>
                                <Button v-else @click="addAlly(slotProps.data)" :disabled="loadingAddCandidates">Agregar</Button>
                            </template>
                        </Column>
                        <template #empty>
                            Sin resultados.
                        </template>
                    </DataTable>
                    <template v-else-if="loadingCandidates">
                        <div class="text-center mt-3">
                            <ProgressSpinner style="width: 50px; height: 50px;" strokeWidth="8" animationDuration=".4s"/>
                        </div>
                    </template>
                </div>
            </Dialog>
        </div>
    </AppLayout>
</template>