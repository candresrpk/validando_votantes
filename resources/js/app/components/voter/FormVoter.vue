<script setup lang="ts">
import { ref, onMounted, computed, watch, onBeforeMount } from "vue"
import { useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import InputText from 'primevue/inputtext';
import FloatLabel from 'primevue/floatlabel';
import Button from 'primevue/button';
import InputNumber from 'primevue/inputnumber';
import InputGroup from 'primevue/inputgroup';
import InputGroupAddon from 'primevue/inputgroupaddon';
import DatePicker from 'primevue/datepicker';
import Select from 'primevue/select';
import IftaLabel from 'primevue/iftalabel';
import Checkbox from 'primevue/checkbox';
import Tabs from 'primevue/tabs';
import TabList from 'primevue/tablist';
import Tab from 'primevue/tab';
import TabPanels from 'primevue/tabpanels';
import TabPanel from 'primevue/tabpanel';
import FileUpload from 'primevue/fileupload';
import { type SharedData } from '@/types';
import Dialog from 'primevue/dialog';
import axios from 'axios'

const page = usePage<SharedData>();

const loadingForm = ref(false);
let date = new Date();
date.setDate(date.getDate() - 1);
const maxDate = ref(date);
const genders = ref([
    {id: 'M', text: 'Masculino'},
    {id: 'F', text: 'Femenino'},
    {id: 'O', text: 'Otro'}
]);
const profileLabel = ref(null);
const routeSubmit = ref(null);
const actionLabel = ref(null);
const fileUploadRef = ref(null)
const tabValue = ref(page.props.extra?.download_url ? '2' : '1');
const showDialog = ref(page.props.extra?.download_url);
const citiesService = ref(null);
const departments = ref(null);
const communes = ref(null);
const places = ref(null);

const props = defineProps([
    'action',
    'profile',
    'voter',
    'disallowUploadMasive',
    'guest',
    'hashedVoterId',
    'places'
]);

const form = useForm({
    document: '',
    email: '',
    email_confirmation: '',
    first_name: '',
    last_name: '',
    phone: '',
    birth_date: '',
    gender: '',
    department_id: null,
    city_id: null,
    commune: '',
    neighborhood: '',
    address: '',
    accept_terms: false,
    profile: props.profile,
    hashedVoterId: props.hashedVoterId || null,
    file: null,
    place_id: null
});

const setData = () => {
    switch(props.profile){
        case 'friend':
            profileLabel.value = 'amigo';
            routeSubmit.value = (props.action == 'create') ? 'friends.store' : 'friends.update';
            break;
        case 'leader':
            profileLabel.value = 'líder';
            routeSubmit.value = (props.action == 'create') ? 'leaders.store' : 'leaders.update';
            break;
        case 'dynamizer':
            profileLabel.value = 'dinamizador';
            routeSubmit.value = (props.action == 'create') ? 'dynamizers.store' : 'dynamizers.update';
            break;
    }
    if(props.guest){
        profileLabel.value = 'Votante';
        routeSubmit.value = (props.action == 'create') ? 'voters.storeGuest' : null;
    }
    if(props.voter){
        form.document = props.voter.document;
        form.email = props.voter.email;
        form.email_confirmation = props.voter.email;
        form.first_name = props.voter.first_name;
        form.last_name = props.voter.last_name;
        form.phone = props.voter.phone;
        form.birth_date = props.voter.birth_date ? new Date(props.voter.birth_date) : null;
        form.gender = props.voter.gender;
        form.commune = props.voter.commune;
        form.city_id = props.voter.city_id;
        form.department_id = props.voter.department_id;
        form.neighborhood = props.voter.neighborhood;
        form.address = props.voter.address;
        form.place_id = props.voter.place_id;
    }
}

const setActionLabel = () => {
    switch(props.action){
        case 'create':
            actionLabel.value = 'Crear';
            break;
        case 'update':
            actionLabel.value = 'Actualizar';
            break;
    }
}

const setPlaces = () => {
    if(props.places && props.places.length > 0){
        places.value = props.places;
    }
}

const getDepartmentsCities = () => {
    axios.get(route('get_departments_cities')).then(response => {
        departments.value = response.data.departments
        citiesService.value = response.data.cities
    }).catch(error => {
        toast({
            title: 'Ocurrió un error al obtener los departamentos y municipios.',
        })
    })
}

const getCommunesByCity = () => {
    axios.post(route('communes_by_city'),{
        department_id: form.department_id,
        city_id: form.city_id
    }).then(response => {
        communes.value = response.data.communes
    }).catch(error => {
        //
    })
}

const getPlaces = () => {
    if(!form.department_id || !form.city_id){
        return;
    }
    axios.post(route('get_places'),{
        department_id: form.department_id,
        city_id: form.city_id
    }).then(response => {
        places.value = response.data
    }).catch(error => {
        //
    })
}

onMounted(() => {
    setData()
    setActionLabel()
    setPlaces()
});

onBeforeMount(() => {
    getDepartmentsCities()
});

const cities = computed(() => {
    if(form.department_id && citiesService.value){
        const data = citiesService.value.filter(item => item.department_id == form.department_id);
        return data;
    }
    return null;
});

const handleFileUpload = (event) => {
  const file = event.files[0]
  if (file) {
    form.file = file
    submit()
  }
}

const submit = () => {
    if(props.action == 'create'){
        form.post(route(routeSubmit.value), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset(),
                fileUploadRef.value?.clear() // Limpiar el FileUpload
            },
            forceFormData: true // Importante para archivos
        });
    }else if(props.action == 'update'){
        form.put(route(routeSubmit.value, props.voter.id), {
            preserveScroll: true,
        });
    }
}

const searchNeighborhoodByCommune = () => {
    if(form.neighborhood){
        const items = communes.value.filter(item => item.neighborhood == form.neighborhood);
        if(items.length > 0){
            form.commune = items[0].commune_name;
        }
    }else{
        form.commune = null;
    }
}

watch(() => page.props.extra?.download_url, (value) => {
  showDialog.value = value
})

watch(() => form.neighborhood, (value) => {
    searchNeighborhoodByCommune();
});

watch(() => form.city_id, (value) => {
    getCommunesByCity();
    getPlaces();
});

</script>
<template>
    <div class="justify-center flex w-full">
        <div class="w-full lg:max-w-[95%]">
            <div v-if="form.hashedVoterId && !disallowUploadMasive">
                <div class="mb-4 p-4 text-sm text-blue-600 bg-blue-100 rounded-lg" role="alert">
                    <p>
                        <span class="font-medium"> Nota:</span> a continuación vas a crear un votante que será asociado a otro votante. Recuerda que puedes cargar un archivo con varios votantes si lo deseas en la sección <strong>"Carga multiple"</strong>.
                    </p>
                </div>
            </div>
            <Tabs scrollable v-model:value="tabValue">
                <TabList>
                    <Tab value="1">Carga individual</Tab>
                    <Tab value="2" v-if="action == 'create' && !disallowUploadMasive" >Carga multiple</Tab>
                </TabList>
                <TabPanels>
                    <TabPanel value="1">
                        <form action="#" @submit.prevent="submit">
                            <div class="grid lg:grid-cols-2 sm:grid-cols-1 gap-4">
                                <div>
                                    <FloatLabel variant="in">
                                        <InputNumber id="document" v-model="form.document" autocomplete="off" class="w-full" required="" :useGrouping="false" fluid />
                                        <label for="document">Cédula</label>
                                    </FloatLabel>
                                    <InputError :message="form.errors.document" />
                                </div>
                                <div>
                                    <InputGroup>
                                        <InputGroupAddon>
                                            <i class="pi pi-whatsapp text-green-600"></i>
                                        </InputGroupAddon>
                                        <FloatLabel variant="in">
                                            <InputNumber id="phone" v-model="form.phone" autocomplete="off" class="w-full" required="" :useGrouping="false" fluid/>
                                            <label for="phone">Celular</label>
                                        </FloatLabel>
                                    </InputGroup>
                                    <InputError :message="form.errors.phone" />
                                </div>
                                <div>
                                    <FloatLabel variant="in">
                                        <InputText type="email" inputmode="email" id="email" v-model="form.email" autocomplete="off" class="w-full" required=""/>
                                        <label for="email">Correo electrónico</label>
                                    </FloatLabel>
                                    <InputError :message="form.errors.email" />
                                </div>
                                <div>
                                    <FloatLabel variant="in">
                                        <InputText type="email" inputmode="email" id="email_confirmation" v-model="form.email_confirmation" autocomplete="off" class="w-full" required=""/>
                                        <label for="email_confirmation">Confirmar correo electrónico</label>
                                    </FloatLabel>
                                    <InputError :message="form.errors.email_confirmation" />
                                </div>
                                <div>
                                    <FloatLabel variant="in">
                                        <InputText id="first_name" v-model="form.first_name" autocomplete="off" class="w-full" required=""/>
                                        <label for="first_name">Nombres</label>
                                    </FloatLabel>
                                    <InputError :message="form.errors.first_name" />
                                </div>
                                <div>
                                    <FloatLabel variant="in">
                                        <InputText id="last_name" v-model="form.last_name" autocomplete="off" class="w-full" required=""/>
                                        <label for="last_name">Apellidos</label>
                                    </FloatLabel>
                                    <InputError :message="form.errors.last_name" />
                                </div>
                                <div>
                                    <FloatLabel variant="in">
                                        <DatePicker v-model="form.birth_date" inputId="birth_date" showIcon iconDisplay="input" variant="filled" class="w-full" required="" :maxDate="maxDate"/>
                                        <label for="birth_date">Fecha de nacimiento</label>
                                    </FloatLabel>
                                    <InputError :message="form.errors.birth_date" />
                                </div>
                                <div>
                                    <IftaLabel>
                                        <Select v-model="form.gender" inputId="gender" :options="genders" optionLabel="text" class="w-full" variant="filled" required="" placeholder="Selecciona una opción" optionValue="id"/>
                                        <label for="gender">Sexo</label>
                                    </IftaLabel>
                                    <InputError :message="form.errors.gender" />
                                </div>
                                <div>
                                    <IftaLabel>
                                        <Select v-model="form.department_id" inputId="department_id" :options="departments" optionLabel="department_name" class="w-full" variant="filled" required="" placeholder="Selecciona una opción" optionValue="department_id" emptyMessage="No hay resultados" :showClear="true" filter/>
                                        <label for="department_id">Departamento</label>
                                    </IftaLabel>
                                    <InputError :message="form.errors.department_id" />
                                </div>
                                <div>
                                    <IftaLabel>
                                        <Select v-model="form.city_id" inputId="city_id" :options="cities" optionLabel="city_name" class="w-full" variant="filled" required="" placeholder="Selecciona una opción" optionValue="city_id" emptyMessage="No hay resultados" :showClear="true" filter/>
                                        <label for="city_id">Municipio</label>
                                    </IftaLabel>
                                    <InputError :message="form.errors.city_id" />
                                </div>
                                <div>
                                    <div v-if="!communes || communes.length <= 0">
                                        <FloatLabel variant="in">
                                            <InputText id="neighborhood" v-model="form.neighborhood" autocomplete="off" class="w-full" required=""/>
                                            <label for="neighborhood">Barrio</label>
                                        </FloatLabel>
                                    </div>
                                    <div v-else>
                                        <IftaLabel>
                                            <Select v-model="form.neighborhood" inputId="neighborhood" :options="communes" optionLabel="neighborhood" class="w-full" variant="filled" required="" placeholder="Selecciona una opción" optionValue="neighborhood" emptyMessage="No hay resultados" :showClear="true" filter/>
                                            <label for="neighborhood">Barrio</label>
                                        </IftaLabel>
                                    </div>
                                    <InputError :message="form.errors.neighborhood" />
                                </div>
                                <div>
                                    <FloatLabel variant="in">
                                        <InputText id="commune" v-model="form.commune" autocomplete="off" class="w-full" :disabled="communes && communes.length > 0"/>
                                        <label for="commune">Comuna</label>
                                    </FloatLabel>
                                    <InputError :message="form.errors.commune" />
                                </div>
                                <div>
                                    <IftaLabel>
                                        <Select v-model="form.place_id" inputId="place_id" :options="places" optionLabel="place_name" class="w-full" variant="filled" required="" placeholder="Selecciona una opción" optionValue="place_id" emptyMessage="No hay resultados" :showClear="true" filter />
                                        <label for="place_id">Puesto de votación</label>
                                    </IftaLabel>
                                    <InputError :message="form.errors.place_id" />
                                </div>
                                <div>
                                    <FloatLabel variant="in">
                                        <InputText id="address" v-model="form.address" autocomplete="off" class="w-full" required=""/>
                                        <label for="address">Dirección</label>
                                    </FloatLabel>
                                    <InputError :message="form.errors.address" />
                                </div>
                            </div>
                            <div class="flex items-center justify-center gap-2 mt-5 lg:max-w-[1000px]">
                                <Checkbox v-model="form.accept_terms" inputId="accept_terms" name="form.accept_terms" binary required=""/>
                                <label for="accept_terms" class="text-[15px]">En cumplimiento de las disposiciones de la Ley 1581 de 2012 que desarrolla el derecho de habeas data, solicitamos su autorización para recopilar, almacenar, archivar, copiar, analizar, usar y consultar los datos que se señalan a continuación.</label>
                                <InputError :message="form.errors.accept_terms" />
                            </div>
                            <div class="mt-5">
                                <Button type="submit" :label="actionLabel + ' ' + profileLabel" :loading="loadingForm" />
                            </div>
                        </form>
                    </TabPanel>
                    <TabPanel value="2" v-if="action == 'create' && !disallowUploadMasive">
                        <FileUpload 
                            name="file" 
                            accept=".xlsx,.xls" 
                            :maxFileSize="1000000" 
                            mode="advanced"
                            :customUpload="true"
                            @uploader="handleFileUpload"
                            :auto="false"
                            ref="fileUploadRef"
                            previewWidth="0" 
                            uploadLabel="Subir" 
                            chooseLabel="Seleccionar archivo" 
                            cancelLabel="Cancelar"
                        >
                            <template #empty>
                                <span>Arrastra aquí el archivo.</span>
                            </template>
                        </FileUpload>
                        <InputError :message="form.errors.file" />
                        <Dialog v-model:visible="showDialog" modal header="Informe de errores de carga de votantes" :style="{ width: '25rem' }">
                            <div v-if="page.props.extra.download_url" class="mt-4">
                                <p class="mb-4">Se han encontrado errores en la carga de votantes. Puedes descargar el informe para corregirlos.</p>
                                <a :href="page.props.extra.download_url" class="text-blue-600 hover:underline"><i class="pi pi-file-excel"></i> Descargar informe</a>
                            </div>
                        </Dialog>
                    </TabPanel>
                </TabPanels>
            </Tabs>
        </div>
    </div>
</template>
<style scoped>

</style>