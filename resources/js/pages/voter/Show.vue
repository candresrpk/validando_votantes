<script setup>
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Card from 'primevue/card'
import Avatar from 'primevue/avatar'
import Tag from 'primevue/tag'
import Divider from 'primevue/divider'
import Panel from 'primevue/panel';
import { UserRoundPlus, Network, Phone, User, Pencil, Map, Trash } from 'lucide-vue-next';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Select from 'primevue/select';
import { Separator } from '@/components/ui/separator';
import InputText from 'primevue/inputtext';
import { FilterMatchMode } from '@primevue/core/api';
import { ref, computed } from 'vue'
import { Badge } from '@/components/ui/badge'
import clipboard from 'clipboardy';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';
import MapBoxMap from '@/app/components/MapBoxMap.vue';
import Dialog from 'primevue/dialog';

const voterDialog = ref(false);
const deleteVoterDialog = ref(false);
const voterSelected = ref({});

const toast = useToast();

const filtersTable = ref({
    global: { value: null, matchMode: FilterMatchMode.CONTAINS },
    first_name: { value: null, matchMode: FilterMatchMode.STARTS_WITH },
    last_name: { value: null, matchMode: FilterMatchMode.STARTS_WITH },
    phone: { value: null, matchMode: FilterMatchMode.STARTS_WITH },
    document: { value: null, matchMode: FilterMatchMode.STARTS_WITH },
});

const props = defineProps([
    'voter',
    'places',
]);

const getElementBreadcrumb = () => {
    if(props.voter.profile === 'leader') {
        return {
            title: 'Líderes',
            href: route('leaders.index'),
        };
    } else if(props.voter.profile === 'friend') {
        return {
            title: 'Amigos',
            href: route('friends.index'),
        };
    } else if(props.voter.profile === 'dynamizer') {
        return {
            title: 'Dinamizadores',
            href: route('dynamizers.index'),
        };
    }
}

const breadcrumbs = [
    getElementBreadcrumb(),
    {
        title: 'Detalle',
        href: 'show',
    },
];

const copyLinkRegisterUrl = (url) => {
    clipboard.write(url);
    toast.add({ severity: 'success', summary: 'Enlace copiado', life: 3000});
};

const markersData = computed(() =>
  props.places.length ? props.places.map(item => ({
    lng: item.place_longitude,
    lat: item.place_latitude,
    text1: item.place_name,
    text2: item.count,
    id: item.place_id,
    city_id: item.city_id,
    zone_code: item.zone_code
  })) : []
)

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

const confirmDeleteVoter = (voter) => {
    voterSelected.value = voter;
    deleteVoterDialog.value = true;
};

const deleteVoter = () => {
    const moduleRoute = getModuleRoute(voterSelected.value);
    router.delete(route(moduleRoute+'.delete', voterSelected.value.id), {
        preserveScroll: true,
        preserveState: true,
        onFinish: (res) => {
            deleteVoterDialog.value = false;
            voterSelected.value = {};
        }
    })
}

</script>
<template>
    <Head title="Detalle de votante" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <Toast />
        <div class="px-4 py-6">
            <Panel toggleable class="border shadow-md dark:bg-gray-800 pt-4 pb-4">
                <template #header>
                    <div class="flex items-center gap-4">
                        <div>
                            <Avatar
                                :label="`${voter.first_name.charAt(0)}${voter.last_name.charAt(0)}`"
                                class="bg-primary cursor-pointer text-white"
                                size="large"
                                shape="circle"
                            />
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-800 dark:text-gray-100 flex items-start">{{ voter.first_name }} {{ voter.last_name }} <a title="Link para agregar amigo" :href="voter.register_url" target="_blank"> <UserRoundPlus class="ms-4 font-bold hover:opacity-75" size="30"/></a><a :href="'https://api.whatsapp.com/send?phone=57'+voter.phone+'&text=Hola!'" class="ms-3" target="_blank"><i class="pi pi-whatsapp text-green-600 !text-[27px]"></i></a></h2>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Cédula: {{ voter.document }}</p>
                            <p title="Copiar link para agregar amigo" @click="copyLinkRegisterUrl(voter.register_url)"><Badge class="text-[11px] cursor-pointer">Copiar link</Badge></p>
                        </div>
                    </div>
                </template>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-2">Información personal</h3>
                        <ul class="text-sm text-gray-800 dark:text-gray-100 space-y-2">
                            <li>
                                <strong>Cédula:</strong> {{ voter.document }}
                            </li>
                            <li>
                                <strong>Email:</strong> {{ voter.email }}
                            </li>
                            <li>
                                <strong>Teléfono:</strong> {{ voter.phone }}
                            </li>
                            <li>
                                <strong>Fecha de nacimiento:</strong> {{ voter.birth_date }}
                            </li>
                            <li>
                                <strong>Género:</strong> <Tag :value="voter.gender_name" severity="info" />
                            </li>
                            <li>
                                <strong>Perfil:</strong> <Tag :value="voter.profile_name" severity="success" />
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-2">Ubicación</h3>
                        <ul class="text-sm text-gray-800 dark:text-gray-100 space-y-2">
                            <li><strong>Ciudad:</strong> {{ voter.city }}</li>
                            <li><strong>Comuna:</strong> {{ voter.commune }}</li>
                            <li><strong>Barrio:</strong> {{ voter.neighborhood }}</li>
                            <li><strong>Dirección:</strong> {{ voter.address }}</li>
                        </ul>
                    </div>
                    </div>
                    <Divider class="my-6 dark:border-gray-600" />
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-2">Información electoral</h3>
                        <ul class="text-sm text-gray-800 dark:text-gray-100 space-y-2">
                            <li>
                                <strong>Puesto de votación:</strong> {{ voter.place?.place_name }}
                            </li>
                            <li>
                                <strong>Mesa:</strong> {{ voter.voting_table_number }}
                            </li>
                            <li>
                                <strong>Departamento:</strong> {{ voter.place?.department?.name }}
                            </li>
                            <li>
                                <strong>Muncipio:</strong> {{ voter.place?.city?.name }}
                            </li>
                            <li>
                                <strong>Dirección:</strong> {{ voter.place?.place_address }}
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-2">Registro</h3>
                        <ul class="text-sm text-gray-800 dark:text-gray-100 space-y-2">
                            <li>
                                <strong>Fecha de creación:</strong> {{ voter.created_at_formatted }} <sup class="opacity-85">{{ voter.created_at }}</sup>
                            </li>
                            <li>
                                <strong>Última actualización: </strong>{{ voter.updated_at_formatted }} <sup class="opacity-85">{{ voter.created_at }}</sup>
                            </li>
                        </ul>
                    </div>
                </div>
            </Panel>
            <Panel toggleable class="border shadow-md dark:bg-gray-800 pt-4 pb-4 mt-4">
                <template #header>
                    <div class="flex items-center gap-4">
                        <div>
                            <h2 class="text-xl font-bold text-gray-800 dark:text-gray-100 flex items-start"><Map class="mr-2"/> Mapa de puestos</h2>
                        </div>
                    </div>
                </template>
                <MapBoxMap
                    v-if="true"
                    :center="centerMap"
                    :markersData="markersData"
                    class="min-h-[60vh]"
                />
            </Panel>
            <Panel toggleable class="border shadow-md dark:bg-gray-800 pt-4 pb-4 mt-4">
                <template #header>
                    <div class="flex items-center gap-4">
                        <div>
                            <h2 class="text-xl font-bold text-gray-800 dark:text-gray-100 flex items-start"><Network class="mr-2"/> Estructura de amigos</h2>
                        </div>
                    </div>
                </template>
                <DataTable v-model:filters="filtersTable" :value="voter.friends" stripedRows showGridlines :globalFilterFields="['first_name', 'last_name', 'phone', 'document']">
                    <template #header>
                        <div class="flex justify-start mt-1">
                            <InputText v-model="filtersTable['global'].value" placeholder="Buscar amigos"/>
                        </div>
                    </template>
                    <Column header="#">
                        <template #body="slotProps">
                            {{slotProps.index+1}}
                        </template>
                    </Column>
                    <Column header="Nombre" field="first_name" sortable>
                        <template #body="slotProps">
                            <div class="flex gap-1 items-center">
                                <div>
                                    <User class="cursor-pointer hover:opacity-70" @click="showVoter(slotProps.data)" alt="Visualizar amigo"/>
                                </div>
                                <div>
                                    {{ slotProps.data.first_name }} {{ slotProps.data.last_name }}
                                </div>
                                <div>
                                    <Pencil size="20" class="cursor-pointer hover:opacity-70" @click="editVoter(slotProps.data)" alt="Editar amigo"/>
                                </div>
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
                    <Column header="Acciones">
                        <template #body="slotProps">
                            <div class="flex justify-center">
                                <Trash class="text-red-600 cursor-pointer" @click="confirmDeleteVoter(slotProps.data)" />
                            </div>
                        </template>
                    </Column>
                    <template #empty>
                        <template v-if="voter.friends.length">
                            Sin resultados
                        </template>
                        <template v-else="voter.friends.length">
                            No se han agregado amigos
                        </template>
                    </template>
                </DataTable>
                <Dialog v-model:visible="deleteVoterDialog" :style="{ width: '450px' }" header="Confirmar borrado de amigo" :modal="true">
                    <div class="flex items-center gap-4">
                        <i class="pi pi-exclamation-triangle !text-3xl" />
                        <span v-if="voter"
                            >¿Está seguro de eliminar el votante <b>{{ voter.name }}</b
                            >?</span
                        >
                    </div>
                    <template #footer>
                        <Button label="Cancelar" icon="pi pi-times" text @click="deleteVoterDialog = false" severity="secondary" variant="text" />
                        <Button label="Si" icon="pi pi-check" @click="deleteVoter" severity="danger" />
                    </template>
                </Dialog>
            </Panel>
        </div>
    </AppLayout>
</template>