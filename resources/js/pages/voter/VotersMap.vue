<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { UserRoundPlus, Network, Phone, User, Pencil, Map } from 'lucide-vue-next';
import MapBoxMap from '@/app/components/MapBoxMap.vue';
import Select from 'primevue/select';
import IftaLabel from 'primevue/iftalabel';
import { ref, computed, onMounted } from "vue"
import Heading from '@/components/Heading.vue';
import Divider from 'primevue/divider';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import InputText from 'primevue/inputtext';
import { FilterMatchMode } from '@primevue/core/api';
import { Separator } from '@/components/ui/separator';
import Card from 'primevue/card';

const filtersTable = ref({
    global: { value: null, matchMode: FilterMatchMode.CONTAINS },
    first_name: { value: null, matchMode: FilterMatchMode.STARTS_WITH },
    last_name: { value: null, matchMode: FilterMatchMode.STARTS_WITH },
    phone: { value: null, matchMode: FilterMatchMode.STARTS_WITH },
    document: { value: null, matchMode: FilterMatchMode.STARTS_WITH },
});

const breadcrumbs = [
    {
        title: 'Inicio',
        href: '/',
    },
    {
        title: 'Mapa de votantes',
        href: '/voters/map',
    },
];

const profiles = ref([
    {id: 'friend', text: 'Amigo'},
    {id: 'leader', text: 'Líder'},
    {id: 'dynamizer', text: 'Dinamizador'},
]);

const props = defineProps([
    'places',
    'departments',
    'citiesService',
    'centerMap',
    'voters',
    'zones',
    'filters',
    'counters'
]);

const form = useForm({
    department_id: null,
    city_id: null,
    profile: null,
    zone_code: null,
});

const cities = computed(() => {
    if(form.department_id){
        const data = props.citiesService.filter(item => item.department_id == form.department_id);
        return data;
    }
    return null;
});

const submit = () => {
    form.get(route('voters.map'), {
        preserveScroll: true,
    });
}

const markersData = computed(() =>
  props.places.length ? props.places.map(item => ({
    lng: item.place_longitude,
    lat: item.place_latitude,
    text1: item.place_name,
    text2: item.count_voters,
    id: item.place_id,
    city_id: item.city_id,
    zone_code: item.zone_code
  })) : []
)

const setData = () => {
    if(props.filters){
        form.department_id = (props.filters.department_id > 0) ? props.filters.department_id : null;
        form.city_id = (props.filters.city_id > 0) ? props.filters.city_id : null;
        form.zone_code = props.filters.zone_code;
        form.profile = props.filters.profile;
    }
}

onMounted(() => {
    setData()
});

const getModuleRoute = (data) => {
    return ({
        "leader": "leaders",
        "friend": "friends",
        "dynamizer": "dynamizers"
    }[data.profile.toLowerCase()]) ?? "unknown";
}

const showVoter = (data) => {
    const moduleRoute = getModuleRoute(data); 
    router.get(route(moduleRoute+'.show', data.id), {}, {
        preserveScroll: true,
        preserveState: true,
    })
}

const editVoter = (data) => {
    const moduleRoute = getModuleRoute(data);
    router.get(route(moduleRoute+'.edit', data.id), {}, {
        preserveScroll: true,
        preserveState: true,
    })
}

</script>
<template>
    <Head title="Mapa de votantes" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="px-4 py-6">
            <Heading title="Mapa de votantes" description="Visualizar el mapa de votantes registrados en la plataforma." />
            <form @submit.prevent="submit">
                <div class="grid lg:grid-cols-4 xl:grid-cols-4 sm:grid-cols-2 gap-4">
                    <div>
                        <IftaLabel>
                            <Select v-model="form.department_id" inputId="department_id" :options="departments" optionLabel="department_name" class="w-full" variant="filled" required="" placeholder="Selecciona una opción" optionValue="department_id" emptyMessage="No hay resultados" :showClear="true" filter/>
                            <label for="department_id">Departamento</label>
                        </IftaLabel>
                    </div>
                    <div>
                        <IftaLabel>
                            <Select v-model="form.city_id" inputId="city_id" :options="cities" optionLabel="city_name" class="w-full" variant="filled" required="" placeholder="Selecciona una opción" optionValue="city_id" emptyMessage="No hay resultados" :showClear="true" filter/>
                            <label for="city_id">Municipio</label>
                        </IftaLabel>
                    </div>
                    <div>
                        <IftaLabel>
                            <Select v-model="form.zone_code" inputId="zone_code" :options="zones" optionLabel="zone_code" class="w-full" variant="filled" required="" placeholder="Selecciona una opción" optionValue="zone_code" emptyMessage="No hay resultados" :showClear="true" filter/>
                            <label for="zone_code">Zona</label>
                        </IftaLabel>
                    </div>
                    <div>
                        <IftaLabel>
                            <Select v-model="form.profile" inputId="profile" :options="profiles" optionLabel="text" class="w-full" variant="filled" required="" placeholder="Selecciona una opción" optionValue="id" emptyMessage="No hay resultados" :showClear="true" filter/>
                            <label for="profile">Perfil</label>
                        </IftaLabel>
                    </div>
                    <div class="col-span-full flex justify-end">
                        <Button type="submit" label="Buscar puestos" icon="pi pi-search"/>
                    </div>
                </div>
            </form>
            <Divider class="my-6 dark:border-gray-600" />
            <div>
                <MapBoxMap
                    v-if="true"
                    :center="centerMap"
                    :markersData="markersData"
                    class="min-h-[60vh]"
                />
            </div>
            <Divider class="my-6 dark:border-gray-600" />
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-3">
                <Card>
                    <template #title>Total Votantes</template>
                    <template #content>
                        <p class="m-0 text-[21px]">
                            {{ counters.voters }}
                        </p>
                    </template>
                </Card>
                <Card>
                    <template #title>Total Amigos</template>
                    <template #content>
                        <p class="m-0 text-[21px]">
                            {{ counters.friends }}
                        </p>
                    </template>
                </Card>
                <Card>
                    <template #title>Total Líderes</template>
                    <template #content>
                        <p class="m-0 text-[21px]">
                            {{ counters.leaders }}
                        </p>
                    </template>
                </Card>
                <Card>
                    <template #title>Total Dinamizadores</template>
                    <template #content>
                        <p class="m-0 text-[21px]">
                            {{ counters.dynamizers }}
                        </p>
                    </template>
                </Card>
            </div>
            <DataTable v-model:filters="filtersTable" :value="voters" stripedRows showGridlines :globalFilterFields="['first_name', 'last_name', 'phone', 'document']">
                <template #header>
                    <div class="flex justify-start mt-1">
                        <InputText v-model="filtersTable['global'].value" placeholder="Buscar votantes"/>
                    </div>
                </template>
                <Column header="#">
                    <template #body="slotProps">
                        {{slotProps.index+1}}
                    </template>
                </Column>
                <Column header="Nombre" field="name" sortable>
                    <template #body="slotProps">
                        <div class="flex gap-1 items-center">
                            <div>
                                <User class="cursor-pointer hover:opacity-70" @click="showVoter(slotProps.data)" alt="Visualizar votante"/>
                            </div>
                            <div>
                                {{ slotProps.data.name }}
                            </div>
                            <div>
                                <Pencil size="20" class="cursor-pointer hover:opacity-70" @click="editVoter(slotProps.data)" alt="Editar votante"/>
                            </div>
                        </div>
                    </template>
                </Column>
                <Column header="Perfil" field="profile" sortable>
                    <template #body="slotProps">
                        <div v-if="slotProps.data.profile == 'leader'">
                            Líder
                        </div>
                        <div v-if="slotProps.data.profile == 'friend'">
                            Amigo
                        </div>
                        <div v-if="slotProps.data.profile == 'dynamizer'">
                            Dinamizador
                        </div>
                    </template>
                </Column>
                <Column header="Cédula" field="document" sortable></Column>
                <Column header="Contacto" field="phone" sortable>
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
                <Column header="Municipio de votación" field="place_city" sortable>
                    <template #body="slotProps">
                        <div class="uppercase flex">
                            {{ slotProps.data.place_city }}
                        </div>
                    </template>
                </Column>
                <Column header="Puesto de votación" field="place_name" sortable>
                    <template #body="slotProps">
                        <div class="uppercase flex">
                            {{ slotProps.data.place_name }}
                        </div>
                    </template>
                </Column>
                <template #empty>
                    <template v-if="voters.length">
                        Sin resultados
                    </template>
                    <template v-else="voters.length">
                        No se han agregado amigos
                    </template>
                </template>
            </DataTable>
            <Divider class="my-6 dark:border-gray-600" />
        </div>
    </AppLayout>
</template>