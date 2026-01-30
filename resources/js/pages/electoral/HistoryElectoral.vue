<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Map from '@app/components/Map.vue';
import {
  ResizableHandle,
  ResizablePanel,
  ResizablePanelGroup,
} from '@/components/ui/resizable'
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import CustomPanel from '@app/components/CustomPanel.vue';
import { Input } from '@/components/ui/input'
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group'
import AutoComplete from 'primevue/autocomplete';
import Select from 'primevue/select';
import { computed, reactive, watch, watchEffect, onMounted, ref } from 'vue';
import {
  Tabs,
  TabsContent,
  TabsList,
  TabsTrigger,
} from '@/components/ui/tabs'
import CustomCard from '@app/components/CustomCard.vue';
import MapBoxMap from '@/app/components/MapBoxMap.vue';
import { Map as MapIcon, MapPinned, CheckCheck, ChartNetwork, MapPinPlusInside, Loader2, Vote } from 'lucide-vue-next';
import { Button } from '@/components/ui/button'
import { useBreakpoints } from '@vueuse/core'
import { Separator } from '@/components/ui/separator'
import axios from 'axios'
import { Card, CardContent } from "@/components/ui/card";


const breadcrumbs = [
    {
        title: 'Histórico electoral',
        href: '/history_electoral',
    }
];

const breakpoints = useBreakpoints({
  sm: 640,
  md: 768,
  lg: 1024,
  xl: 1280,
})

const isMobile = breakpoints.smaller('md')

const componentsDynamic = reactive({
    componentGroup: ResizablePanelGroup,
    componentChild: ResizablePanel,
    componentHandle: ResizableHandle
});

const keySearchPlaces = ref('')

const props = defineProps([
    'electoralCategories',
    'configHistoryElectoral',
    'departmentName',
    'cityName',
    'parameters',
    'centerMap',
    'cities',
    'places',
    'place',
    'placesGeo',
    'candidates',
    'candidatesF',
    'levelSearch',
    'departments',
    'categories',
    'politicalParties',
    'communes',
    'zones',
    'tables'
])

const selectCandidates = ref(props.candidatesF)
const candidatesRef = ref([])

const filters = reactive({
    year: props.parameters?.year,
    electoralCategorie: props.parameters?.electoralCategorie,
    department: props.parameters?.department,
    city: props.parameters?.city,
    navigation: props.parameters?.navigation,
    zone: props.parameters?.zone,
    placeCode: props.parameters?.placeCode,
    tableNumber: props.parameters?.tableNumber,
    candidates: props.parameters?.candidates ?? []
});

const tagFilters = computed(() => {
    let tagFilters = [];
    if(props.parameters.department && props.departmentName){
        tagFilters.push({name: props.departmentName, field: 'department'});
    }
    if(props.parameters.city){
        tagFilters.push({name: props.cityName, field: 'city'});
    }
    if(props.parameters.zone){
        tagFilters.push({name: nameZone, field: 'zone'})
    }
    if(props.parameters.placeCode){
        tagFilters.push({name: namePace, field: 'placeCode'})
    }
    if(props.parameters.tableNumber){
        tagFilters.push({name: 'Mesa '+props.parameters.tableNumber, field: 'tableNumber'})
    }
    return tagFilters;
})

const selectDepartmentFromMap = (region) => {
    filters.department = region.id;
}

const onSearchCandidate = (event) => {
    axios.post(route('search_candidates'),{
        years: [filters.year],
        searchCandidate: event.query,
        searchCandidateEmpty: true,
        limit: 50,
        /* not_candidate_names: filters.candidates, */
        electoralCategoriesId: (filters.electoralCategorie && filters.electoralCategorie != 0) ? [filters.electoralCategorie] : '',
        departmentsCode: filters.department ? [filters.department] : null,
        citiesCode: filters.city ? [filters.city] : null,
        zone: filters.zone
    }).then(response => {
        candidatesRef.value = response.data
    }).catch(error => {
        toast({
            title: 'Ocurrió un error al obtener los candidatos.',
            variant: 'destructive',
        })
    })
}

const applyFilters = (newFilters) => {
    if(props.parameters.department != newFilters.department){
        newFilters.city = null;
        newFilters.zone = null;
        newFilters.placeCode = null;
        newFilters.tableNumber = null;
    }
    if(props.parameters.city != newFilters.city){
        newFilters.zone = null;
        newFilters.placeCode = null;
        newFilters.tableNumber = null;
    }
    if(props.parameters.zone != newFilters.zone){
        newFilters.placeCode = null;
        newFilters.tableNumber = null;
    }
    if(props.parameters.placeCode != newFilters.placeCode){
        newFilters.tableNumber = null;
    }
    router.get(route('history_electoral',{
        configHistoryElectoral: newFilters.year,
        electoralCategorie: newFilters.electoralCategorie ?? 0,
        department: newFilters.department ?? null,
        city: newFilters.city ?? null,
        zone: newFilters.zone ?? null,
        navigation: newFilters.navigation ?? null,
        placeCode: newFilters.placeCode ?? null,
        tableNumber: newFilters.tableNumber ?? null,
        candidates: newFilters.candidates ?? null,
    }),{},{
        replace: true,
        preserveScroll: true
    })
}

const getUrl = (pFilters = null) => {
    return route('history_electoral',{
        configHistoryElectoral: pFilters?.year ?? filters.year,
        electoralCategorie: pFilters?.electoralCategorie ?? filters.electoralCategorie,
        department: pFilters?.department ?? filters.department,
        city: pFilters?.city ?? filters.city,
        zone: pFilters?.zone ?? filters.zone,
        placeCode: pFilters?.placeCode ?? filters.placeCode,
        tableNumber: pFilters?.tableNumber ?? filters.tableNumber,
        navigation: pFilters?.navigation ?? filters.navigation,
        candidates: pFilters?.candidates ?? filters.candidates,
    });
}

const deleteTagFilter = (tagFilter) => {
    if(tagFilter.field == 'department'){
        filters.department = null;
    }
    if(tagFilter.field == 'city'){
        filters.city = null;
    }
    if(tagFilter.field == 'zone'){
        filters.zone = null;
    }
    if(tagFilter.field == 'placeCode'){
        filters.placeCode = null;
    }
    if(tagFilter.field == 'tableNumber'){
        filters.tableNumber = null;
    }
}

const toggleNavigation = () => {
    filters.navigation = !filters.navigation
}

const placesGeoRef = ref(props.placesGeo);
const candidatesSelected = ref([]);

const markersData = computed(() =>
  placesGeoRef.value.length ? placesGeoRef.value.map(item => ({
    lng: item.place_longitude,
    lat: item.place_latitude,
    text1: item.place_name,
    text2: item.total_votes,
    id: item.place_code_un,
    city_id: item.city_id,
    zone_code: item.zone_code
  })) : []
)

const loaderPlacesGeo = ref(false);
const filterPlacesCandidateActive = ref(false);

const onSelectedCandidate = (candidate_code) => {
    loaderPlacesGeo.value = true;
    const index = candidatesSelected.value.indexOf(candidate_code);
    if (index > -1) {
        candidatesSelected.value.splice(index, 1);
    } else {
        candidatesSelected.value = [candidate_code];
        //candidatesSelected.value.push(candidate_code);
    }
    if(candidatesSelected.value.length){
        axios.post(route('search_places_candidates'), {
            years: [filters.year],
            electoralCategoriesId: filters.electoralCategorie ? [filters.electoralCategorie] : [],
            departmentsId: filters.department ? [filters.department] : [],
            citiesId: filters.city ? [filters.city] : [],
            zone: filters.zone,
            candidates: candidatesSelected.value
        }).then(response => {
            placesGeoRef.value = response.data.places;
            filterPlacesCandidateActive.value = true;
        }).finally(() => {
            loaderPlacesGeo.value = false;
        });
    }else{
        placesGeoRef.value = props.placesGeo;
        loaderPlacesGeo.value = false;
        filterPlacesCandidateActive.value = false;
    }
}

const namePace = computed(() =>{
    let name = '';
    if(filters.placeCode){
        name = props.places.find(item => item.place_code_un == filters.placeCode).place_name
    }
    return name;
})

const nameZone = computed(() =>{
    let name = '';
    if(filters.zone){
        if(filters.zone.includes('ZON')){
            name = "ZONA "+filters.zone.replace("ZON","");
        }else if(filters.zone.includes('COM')){
            name = props.communes.find(item => item.commune_code == filters.zone.replace("COM","")).commune_name
        }
    }
    return name;
})

watch(selectCandidates, (candidatesItems) => {
    filters.candidates = candidatesItems.map((item) => item.candidate_code)
}, { deep: true });

watch(filters, (newFilters) => {
    applyFilters(newFilters);
}, { deep: true });

watchEffect(() => {
  if (isMobile.value) {
    componentsDynamic.componentGroup = 'div'
    componentsDynamic.componentChild = 'div'
    componentsDynamic.componentHandle = 'div'
  }else{
    componentsDynamic.componentGroup = ResizablePanelGroup
    componentsDynamic.componentChild = ResizablePanel
    componentsDynamic.componentHandle = ResizableHandle
  }
})
const searchValue = ref('')

const candidatesFilter = computed(() => {
    var candidatesOrder = props.candidates;
    const moveToLast = ['VOTOS EN BLANCO', 'VOTOS NO MARCADOS', 'VOTOS NULOS'];
    candidatesOrder.sort((a, b) => {
        const aLastCandidates = moveToLast.includes(a.candidate_name);
        const bLastCandidates = moveToLast.includes(b.candidate_name);
        return aLastCandidates - bLastCandidates;
    });
    var validateShowSeparator = false;
    for(var i = 0;i < candidatesOrder.length;i++){
        candidatesOrder[i].showSeparator = false;
        if(!validateShowSeparator){
            if(candidatesOrder[i].candidate_name == 'VOTOS EN BLANCO' ||
            candidatesOrder[i].candidate_name == 'VOTOS NULOS' ||
            candidatesOrder[i].candidate_name == 'VOTOS NO MARCADOS'
            ){
                candidatesOrder[i].showSeparator = true;
                validateShowSeparator = true;
            }
        }
    }
    return candidatesOrder.filter((item) => {
        return (item.candidate_name.toLowerCase().indexOf(searchValue.value.toLowerCase()) != -1);
    });
})

const citiesFilter = computed(() => {
    return props.cities.filter((item) => {
        return (item.city_name.toLowerCase().indexOf(searchValue.value.toLowerCase()) != -1);
    });
})

const filterData = (pSearchValue) => {
    searchValue.value = pSearchValue
}

const viewPlaceDetail = (mapMarker) => {
    const cityCode = props.cities.filter(item => item.city_id == mapMarker.city_id)[0].city_code;
    const url = getUrl({city: cityCode,zone: 'ZON'+mapMarker.zone_code,placeCode: mapMarker.id});
    router.visit(url);
}

const communesC = computed(() => {
    return props.communes.map(item => ({
        ...item,
        commune_code_custom: 'COM'+item.commune_code
    }))
})

const zonesC = computed(() => {
    return props.zones.map(item => ({
        ...item,
        zone_code_custom: 'ZON'+item.zone_code,
        zone_name_custom: 'ZONA '+item.zone_code,
    }))
})

const tablesC = computed(() => {
    return props.tables.map(item => ({
        ...item,
        voting_table_name_custom: 'Mesa '+item.voting_table_number,
        voting_table_number_custom: ''+item.voting_table_number,
    }))
})

const iconMap = {
  Vote
};

const toggleCategory = (electoralCategorie) => {
    filters.electoralCategorie = electoralCategorie.id;
}

</script>

<template>
    <Head title="Histórico electoral" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="px-4 py-6">

            <div class="flex justify-between md:flex-row flex-col gap-2 mb-3">

                <ToggleGroup
                    class="justify-start flex-wrap"
                    type="single"
                    variant="outline"
                    size="sm"
                    v-model="filters.electoralCategorie"
                >
                    <ToggleGroupItem
                        value="0"
                        aria-label="Toggle bold"
                    >
                        Todas las categorias
                    </ToggleGroupItem>
                </ToggleGroup>
                <div>
                    <Select
                        inputId="f_year"
                        v-model="filters.year"
                        :options="configHistoryElectoral"
                        optionLabel="year"
                        optionValue="year"
                        placeholder="Seleccionar año"
                    />
                </div>
            </div>

            <div class="flex flex-wrap gap-4 mb-4 justify-center">
                <Card
                    :class="[
                        'min-w-[200px] cursor-pointer transition-colors duration-200 border rounded-xl',
                        filters.electoralCategorie == electoralCategorie.id
                        ? 'border-blue-500 bg-blue-100 dark:bg-blue-900 dark:border-blue-400'
                        : 'bg-white dark:bg-zinc-900 border-zinc-200 dark:border-zinc-700 hover:border-blue-400 hover:bg-zinc-50 dark:hover:bg-zinc-800'
                    ]"
                    v-for="(electoralCategorie,index) in electoralCategories"
                    @click="toggleCategory(electoralCategorie)"
                >
                    <CardContent class="p-3">
                        <div class="flex items-center gap-1">
                            <component :is="iconMap[electoralCategorie.icon]" size="50"></component>
                            <b>{{ electoralCategorie.name }}</b>
                        </div>
                    </CardContent>
                </Card>
            </div>
            
            <div v-if="departments.length && false" class="mb-3">
                <Select v-model="filters.department">
                    <SelectTrigger>
                        <SelectValue placeholder="Seleccionar un departamento" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectGroup>
                            <SelectItem :value="departmentItem.department_code" v-for="departmentItem in departments">
                                {{ departmentItem.department_name }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
            </div>
            <div class="flex flex-wrap -mx-2">
                <div v-if="departments.length" class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                    <Select
                        class="w-full"
                        filter
                        showClear
                        inputId="f_department"
                        v-model="filters.department"
                        :options="departments"
                        optionLabel="department_name"
                        optionValue="department_code"
                        placeholder="Seleccionar una departamento"
                    />
                </div>
                <div v-if="cities.length" class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                    <Select
                        class="w-full"
                        filter
                        showClear
                        inputId="f_city"
                        v-model="filters.city"
                        :options="cities"
                        optionLabel="city_name"
                        optionValue="city_code"
                        placeholder="Seleccionar una ciudad"
                    />
                </div>
                <div v-if="communesC.length" class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                    <Select
                        class="w-full"
                        filter
                        showClear
                        inputId="f_commune"
                        v-model="filters.zone"
                        :options="communesC"
                        optionLabel="commune_name"
                        optionValue="commune_code_custom"
                        placeholder="Seleccionar una comuna"
                    />
                </div>
                <div v-if="zonesC.length" class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                    <Select
                        class="w-full"
                        filter
                        showClear
                        inputId="f_zone"
                        v-model="filters.zone"
                        :options="zonesC"
                        optionLabel="zone_name_custom"
                        optionValue="zone_code_custom"
                        placeholder="Seleccionar una zona"
                    />
                </div>
                <div v-if="places.length" class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                    <Select
                        class="w-full"
                        filter
                        showClear
                        inputId="f_place"
                        v-model="filters.placeCode"
                        :options="places"
                        optionLabel="place_name"
                        optionValue="place_code_un"
                        placeholder="Seleccionar un puesto"
                    />
                </div>
                <div v-if="tablesC.length" class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                    <Select
                        class="w-full"
                        filter
                        showClear
                        inputId="f_table"
                        v-model="filters.tableNumber"
                        :options="tablesC"
                        optionLabel="voting_table_name_custom"
                        optionValue="voting_table_number_custom"
                        placeholder="Seleccionar una mesa"
                    />
                </div>
                <div class="w-full px-2 mb-3">
                    <Label>Candidatos</Label>
                    <AutoComplete
                        v-model="selectCandidates"
                        :suggestions="candidatesRef"
                        multiple fluid forceSelection
                        optionLabel="candidate_name" optionValue="candidate_code"
                        @complete="onSearchCandidate"
                        dropdown
                    />
                </div>
            </div>
            <div :class="{'h-[95vh]': !isMobile}">
                <component
                    id="handle-historyelectoral-group-1"
                    direction="horizontal"
                    class="h-full rounded-lg border"
                    :is="componentsDynamic.componentGroup"
                >
                    <component :is="componentsDynamic.componentChild" class="sm:min-w-[250px] relative" id="handle-historyelectoral-panel-1">
                        <div class="absolute z-50 right-2 top-2">
                            <Button v-if="(filters.department && filters.electoralCategorie != 0) || filters.candidates.length" @click="toggleNavigation">
                                <template v-if="filters.navigation">
                                    <MapIcon/> Ver mapa
                                </template>
                                <template v-if="!filters.navigation">
                                    <MapPinned/> Ver puestos de votación
                                </template>
                            </Button>
                        </div>
                        <div v-if="!filters.navigation" style="align-content: center;" class="h-full overflow-x-hidden p-6 mx-6 align-content-center">
                            <Map @select-department="selectDepartmentFromMap" :department="filters.department"></Map>
                        </div>
                        <MapBoxMap
                            v-if="filters.navigation"
                            :center="centerMap"
                            :markersData="markersData"
                            class="min-h-[60vh]"
                            @view-place-detail="viewPlaceDetail"
                            :filterPlacesCandidateActive="filterPlacesCandidateActive"
                        />
                    </component>
                    <component :is="componentsDynamic.componentHandle" id="handle-historyelectoral-handle-1" with-handle />
                    <component :is="componentsDynamic.componentChild"  class="sm:min-w-[340px]" id="handle-historyelectoral-panel-2">
                        <CustomPanel
                            :tagFilters="tagFilters"
                            @onClickTagFilter="deleteTagFilter"
                            @onSearch="filterData"
                        >
                            <template
                                #tabsList
                                v-if="levelSearch"
                            >
                                <TabsTrigger
                                    value="tab_1"
                                    v-if="levelSearch == 'categories'"
                                >
                                    Categorias
                                </TabsTrigger>
                                <TabsTrigger
                                    value="tab_1"
                                    v-if="levelSearch == 'departments'"
                                >
                                    Departamentos
                                </TabsTrigger>
                                <template
                                    v-if="levelSearch.includes('cities')"
                                >
                                    <template
                                        v-if="levelSearch == 'cities-primary'"

                                    >
                                        <TabsTrigger
                                            value="tab_1"
                                        >
                                            Municipios
                                        </TabsTrigger>
                                    </template>
                                    <template
                                        v-if="levelSearch == 'cities-secondary'"

                                    >
                                        <TabsTrigger
                                            value="tab_1"
                                        >
                                            Candidatos
                                        </TabsTrigger>
                                        <TabsTrigger
                                            value="tab_2"
                                        >
                                            Municipios
                                        </TabsTrigger>
                                    </template>
                                    <template
                                        v-if="levelSearch == 'cities-tertiary'"

                                    >
                                        <TabsTrigger
                                            value="tab_1"
                                        >
                                            Partidos
                                        </TabsTrigger>
                                        <TabsTrigger
                                            value="tab_2"
                                        >
                                            Municipios
                                        </TabsTrigger>
                                    </template>
                                </template>
                                <TabsTrigger
                                    v-if="levelSearch == 'places-primary'"
                                    value="tab_1"
                                >
                                    Candidatos
                                </TabsTrigger>
                                <TabsTrigger
                                    v-if="levelSearch == 'places-secondary'"
                                    value="tab_1"
                                >
                                    Partidos
                                </TabsTrigger>
                                <TabsTrigger
                                    v-if="levelSearch == 'places-tertiary'"
                                    value="tab_1"
                                >
                                    Comunas
                                </TabsTrigger>
                                <TabsTrigger
                                    v-if="levelSearch == 'zones-parties'"
                                    value="tab_1"
                                >
                                    Partidos
                                </TabsTrigger>
                                <TabsTrigger
                                    v-if="place"
                                    value="tab_place"
                                >
                                    {{place.place_name}}
                                </TabsTrigger>
                            </template>
                            <template
                                #tabsContent
                                v-if="levelSearch"
                            >
                                <TabsContent
                                    v-if="levelSearch == 'categories'"
                                    value="tab_1"
                                >
                                    <div class="grid gap-4">
                                        <CustomCard
                                            v-for="categorie in categories" :key="categorie.id"
                                            :title="categorie.description"
                                            :url="getUrl({electoralCategorie: categorie.id})"
                                        >
                                            <div class="flex gap-4 mt-1 flex-wrap">
                                                <div>
                                                    <p class="text-sm text-gray-500">Votos</p>
                                                    <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(categorie.total_votes)}}</p>
                                                </div>
                                                <div>
                                                    <p class="text-sm text-gray-500">Mesas</p>
                                                    <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(categorie.count_tables)}}</p>
                                                </div>
                                            </div>
                                        </CustomCard>
                                    </div>
                                </TabsContent>
                                <TabsContent
                                    v-if="levelSearch == 'departments'"
                                    value="tab_1"
                                >
                                    <div class="grid gap-4">
                                        <CustomCard
                                            v-for="department in departments" :key="department.department_code"
                                            :title="department.department_name"
                                            :url="getUrl({department: department.department_code})"
                                        >
                                            <div>
                                                {{ department.politicalParty.electoral_party_name }}
                                            </div>
                                            <div class="flex gap-4 mt-1 flex-wrap">
                                                <div>
                                                    <p class="text-sm text-gray-500">Votos</p>
                                                    <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(department.politicalParty.total_votes)}}</p>
                                                </div>
                                                <div>
                                                    <p class="text-sm text-gray-500">Mesas</p>
                                                    <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(department.count_tables)}}</p>
                                                </div>
                                            </div>
                                        </CustomCard>
                                    </div>
                                </TabsContent>
                                <template
                                    v-if="levelSearch.includes('cities')"
                                >
                                    <template
                                        v-if="levelSearch == 'cities-primary'"
                                    >
                                        <TabsContent value="tab_1">
                                            <div class="grid gap-4">
                                                <CustomCard
                                                    v-for="city in citiesFilter" :key="city.city_code"
                                                    :title="city.city_name"
                                                    :url="getUrl({city: city.city_code})"
                                                >
                                                    <div>
                                                        {{ city.politicalParty.electoral_party_name }}
                                                    </div>
                                                    <div class="flex gap-4 mt-1 flex-wrap">
                                                        <div>
                                                            <p class="text-sm text-gray-500">Votos</p>
                                                            <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(city.politicalParty.total_votes)}}</p>
                                                        </div>
                                                        <div>
                                                            <p class="text-sm text-gray-500">Mesas</p>
                                                            <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(city.count_tables)}}</p>
                                                        </div>
                                                    </div>
                                                </CustomCard>
                                            </div>
                                        </TabsContent>
                                    </template>
                                    <template
                                        v-if="levelSearch == 'cities-secondary'"
                                    >
                                        <TabsContent value="tab_1">
                                            <div class="grid gap-4">
                                                <div v-for="(candidate,indexCandidate) in candidatesFilter" :key="candidate.candidate_code">
                                                    <Separator class="mt-4 mb-4" v-if="candidate.showSeparator" label="Otros"/>
                                                    <CustomCard
                                                        :title="candidate.candidate_name"
                                                        :class="[indexCandidate == 0 ? 'border-2 border-green-600' : '']"
                                                        :iconTitle="indexCandidate == 0"
                                                        :candidatesCodes="[candidate.candidate_code]"
                                                        @ativeGeo="onSelectedCandidate(candidate.candidate_code)"
                                                        :isActiveGeo="candidatesSelected.indexOf(candidate.candidate_code) != -1"
                                                        :isLoadingGeo="loaderPlacesGeo"
                                                    >
                                                        <div class="flex gap-4 mt-1 flex-wrap">
                                                            <div>
                                                                <p class="text-sm text-gray-500">Votos</p>
                                                                <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(candidate.total_votes)}}</p>
                                                            </div>
                                                            <div>
                                                                <p v-if="candidate.diffPlus" class="text-sm font-medium text-green-500">+{{ new Intl.NumberFormat('es-CO').format(candidate.diffPlus) }}</p>
                                                                <p v-if="candidate.diffMin" class="text-sm font-medium text-red-500">-{{ new Intl.NumberFormat('es-CO').format(candidate.diffMin) }}</p>
                                                            </div>
                                                        </div>
                                                    </CustomCard>
                                                </div>
                                            </div>
                                        </TabsContent>
                                        <TabsContent value="tab_2">
                                            <div class="grid gap-4">
                                                <CustomCard
                                                    v-for="city in citiesFilter" :key="city.city_code"
                                                    :title="city.city_name"
                                                    :url="getUrl({city: city.city_code})"
                                                >
                                                    <div>
                                                        {{ city.politicalParty.electoral_party_name }}
                                                    </div>
                                                    <div class="flex gap-4 mt-1 flex-wrap">
                                                        <div>
                                                            <p class="text-sm text-gray-500">Votos</p>
                                                            <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(city.politicalParty.total_votes)}}</p>
                                                        </div>
                                                        <div>
                                                            <p class="text-sm text-gray-500">Mesas</p>
                                                            <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(city.count_tables)}}</p>
                                                        </div>
                                                    </div>
                                                </CustomCard>
                                            </div>
                                        </TabsContent>
                                    </template>
                                    <template
                                        v-if="levelSearch == 'cities-tertiary'"
                                    >
                                        <TabsContent value="tab_1">
                                            <div class="grid gap-4">
                                                
                                                <CustomCard
                                                    v-for="polipa in politicalParties" :key="polipa.electoral_party_code"
                                                    :title="polipa.electoral_party_name"
                                                >
                                                    <div class="flex gap-4 mt-1 flex-wrap">
                                                        <div>
                                                            <p class="text-sm text-gray-500">Votos</p>
                                                            <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(polipa.total_votes)}}</p>
                                                        </div>
                                                    </div>
                                                    <template #cardCollapseContent>
                                                        <DataTable :value="polipa.candidates" size="small" paginator :rows="5" :rowsPerPageOptions="[5, 10, 20, 50, 100]">
                                                            <Column field="candidate_name"></Column>
                                                            <Column field="total_votes">
                                                                <template #body="slotProps">
                                                                    {{ new Intl.NumberFormat('es-CO').format(slotProps.data.total_votes) }}
                                                                </template>
                                                            </Column>
                                                            <Column field="options">
                                                                <template #body="slotProps">
                                                                    <div class="flex gap-2 items-center">
                                                                        <a target="_blank" :href="route('electoral_comparison.index',{
                                                                            candidates: [slotProps.data.candidate_code]
                                                                        })">
                                                                            <ChartNetwork/>
                                                                        </a>
                                                                        <Button size="icon"
                                                                            :variant="(candidatesSelected.indexOf(slotProps.data.candidate_code) != -1) ? 'default' :'outline'"
                                                                            @click="onSelectedCandidate(slotProps.data.candidate_code)"
                                                                            :disabled="loaderPlacesGeo"
                                                                        >
                                                                            <MapPinPlusInside
                                                                                class="hover:cursor-pointer"
                                                                                v-if="!loaderPlacesGeo"
                                                                            />
                                                                            <Loader2 v-else class="animate-spin"/>
                                                                        </Button>
                                                                    </div>
                                                                </template>
                                                            </Column>
                                                        </DataTable>
                                                    </template>
                                                </CustomCard>
                                            </div>
                                        </TabsContent>
                                        <TabsContent value="tab_2">
                                            <div class="grid gap-4">
                                                <CustomCard
                                                    v-for="city in citiesFilter" :key="city.city_code"
                                                    :title="city.city_name"
                                                    :url="getUrl({city: city.city_code})"
                                                >
                                                    <div>
                                                        {{ city.politicalParty.electoral_party_name }}
                                                    </div>
                                                    <div class="flex gap-4 mt-1 flex-wrap">
                                                        <div>
                                                            <p class="text-sm text-gray-500">Votos</p>
                                                            <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(city.politicalParty.total_votes)}}</p>
                                                        </div>
                                                        <div>
                                                            <p class="text-sm text-gray-500">Mesas</p>
                                                            <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(city.count_tables)}}</p>
                                                        </div>
                                                    </div>
                                                </CustomCard>
                                            </div>
                                        </TabsContent>
                                    </template>
                                </template>
                                <TabsContent
                                    v-if="levelSearch == 'places-primary'"
                                    value="tab_1"
                                >
                                    <div class="grid gap-4">
                                        <div v-for="(candidate,indexCandidate) in candidatesFilter" :key="candidate.candidate_code">
                                            <Separator class="mt-4 mb-4" v-if="candidate.showSeparator" label="Otros"/>
                                            <CustomCard
                                                :title="candidate.candidate_name"
                                                :class="[indexCandidate == 0 ? 'border-2 border-green-600' : '']"
                                                :iconTitle="indexCandidate == 0"
                                                :candidatesCodes="[candidate.candidate_code]"
                                                @ativeGeo="onSelectedCandidate(candidate.candidate_code)"
                                                :isActiveGeo="candidatesSelected.indexOf(candidate.candidate_code) != -1"
                                                :isLoadingGeo="loaderPlacesGeo"
                                            >
                                                <div class="flex gap-4 mt-1 flex-wrap">
                                                    <div>
                                                        <p class="text-sm text-gray-500">Votos</p>
                                                        <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(candidate.total_votes)}}</p>
                                                    </div>
                                                    <div>
                                                        <p v-if="candidate.diffPlus" class="text-sm font-medium text-green-500">+{{ new Intl.NumberFormat('es-CO').format(candidate.diffPlus) }}</p>
                                                        <p v-if="candidate.diffMin" class="text-sm font-medium text-red-500">-{{ new Intl.NumberFormat('es-CO').format(candidate.diffMin) }}</p>
                                                    </div>
                                                </div>
                                            </CustomCard>
                                        </div>
                                    </div>
                                </TabsContent>
                                <TabsContent
                                    v-if="levelSearch == 'places-secondary'"
                                    value="tab_1"
                                >
                                    <div class="grid gap-4">
                                        
                                        <CustomCard
                                            v-for="polipa in politicalParties" :key="polipa.electoral_party_code"
                                            :title="polipa.electoral_party_name"
                                        >
                                            <div class="flex gap-4 mt-1 flex-wrap">
                                                <div>
                                                    <p class="text-sm text-gray-500">Votos</p>
                                                    <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(polipa.total_votes)}}</p>
                                                </div>
                                            </div>
                                            <template #cardCollapseContent>
                                                <DataTable :value="polipa.candidates" size="small" paginator :rows="5" :rowsPerPageOptions="[5, 10, 20, 50, 100]">
                                                    <Column field="candidate_name"></Column>
                                                    <Column field="total_votes">
                                                        <template #body="slotProps">
                                                            {{ new Intl.NumberFormat('es-CO').format(slotProps.data.total_votes) }}
                                                        </template>
                                                    </Column>
                                                    <Column field="options">
                                                        <template #body="slotProps">
                                                            <div class="flex gap-2 items-center">
                                                                <a target="_blank" :href="route('electoral_comparison.index',{
                                                                    candidates: [slotProps.data.candidate_code]
                                                                })">
                                                                    <ChartNetwork/>
                                                                </a>
                                                                <Button size="icon"
                                                                    :variant="(candidatesSelected.indexOf(slotProps.data.candidate_code) != -1) ? 'default' :'outline'"
                                                                    @click="onSelectedCandidate(slotProps.data.candidate_code)"
                                                                    :disabled="loaderPlacesGeo"
                                                                >
                                                                    <MapPinPlusInside
                                                                        class="hover:cursor-pointer"
                                                                        v-if="!loaderPlacesGeo"
                                                                    />
                                                                    <Loader2 v-else class="animate-spin"/>
                                                                </Button>
                                                            </div>
                                                        </template>
                                                    </Column>
                                                </DataTable>
                                            </template>
                                        </CustomCard>
                                    </div>
                                </TabsContent>
                                <TabsContent
                                    value="tab_1"
                                    v-if="levelSearch == 'places-tertiary'"
                                >
                                    <div class="grid gap-4">
                                        <CustomCard
                                            v-for="commune in communes" :key="commune.commune_code"
                                            :title="commune.commune_name"
                                            :url="getUrl({zone: 'COM'+commune.commune_code})"
                                        >
                                            <div>
                                                {{ commune.politicalParty.electoral_party_name }}
                                            </div>
                                            <div class="flex gap-4 mt-1 flex-wrap">
                                                <div>
                                                    <p class="text-sm text-gray-500">Votos</p>
                                                    <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(commune.politicalParty.total_votes)}}</p>
                                                </div>
                                                <div>
                                                    <p class="text-sm text-gray-500">Mesas</p>
                                                    <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(commune.count_tables)}}</p>
                                                </div>
                                            </div>
                                        </CustomCard>
                                    </div>
                                </TabsContent>
                                <TabsContent
                                    v-if="levelSearch == 'zones-parties'"
                                    value="tab_1"
                                >
                                    <div class="grid gap-4">
                                        
                                        <CustomCard
                                            v-for="polipa in politicalParties" :key="polipa.electoral_party_code"
                                            :title="polipa.electoral_party_name"
                                        >
                                            <div class="flex gap-4 mt-1 flex-wrap">
                                                <div>
                                                    <p class="text-sm text-gray-500">Votos</p>
                                                    <p class="text-base font-bold">{{new Intl.NumberFormat('es-CO').format(polipa.total_votes)}}</p>
                                                </div>
                                            </div>
                                            <template #cardCollapseContent>
                                                <DataTable :value="polipa.candidates" size="small" paginator :rows="5" :rowsPerPageOptions="[5, 10, 20, 50, 100]">
                                                    <Column field="candidate_name"></Column>
                                                    <Column field="total_votes">
                                                        <template #body="slotProps">
                                                            {{ new Intl.NumberFormat('es-CO').format(slotProps.data.total_votes) }}
                                                        </template>
                                                    </Column>
                                                    <Column field="options">
                                                        <template #body="slotProps">
                                                            <div class="flex gap-2 items-center">
                                                                <a target="_blank" :href="route('electoral_comparison.index',{
                                                                    candidates: [slotProps.data.candidate_code]
                                                                })">
                                                                    <ChartNetwork/>
                                                                </a>
                                                                <Button size="icon"
                                                                    :variant="(candidatesSelected.indexOf(slotProps.data.candidate_code) != -1) ? 'default' :'outline'"
                                                                    @click="onSelectedCandidate(slotProps.data.candidate_code)"
                                                                    :disabled="loaderPlacesGeo"
                                                                >
                                                                    <MapPinPlusInside
                                                                        class="hover:cursor-pointer"
                                                                        v-if="!loaderPlacesGeo"
                                                                    />
                                                                    <Loader2 v-else class="animate-spin"/>
                                                                </Button>
                                                            </div>
                                                        </template>
                                                    </Column>
                                                </DataTable>
                                            </template>
                                        </CustomCard>
                                    </div>
                                </TabsContent>
                                <TabsContent v-if="place" value="tab_place">
                                    <div class="bg-white shadow-md rounded-2xl ps-1 pt-0 w-full">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-700 mb-2">
                                            <div>
                                                <p class="font-semibold">Nombre del Puesto:</p>
                                                <p>{{ place.place_name }}</p>
                                            </div>
                                            <div>
                                                <p class="font-semibold">Total votos:</p>
                                                <p>{{ new Intl.NumberFormat('es-CO').format(place.total_votes) }}</p>
                                            </div>
                                            <div>
                                                <p class="font-semibold">Dirección:</p>
                                                <p>{{ place.place_address }}</p>
                                            </div>
                                            <div>
                                                <p class="font-semibold">Código:</p>
                                                <p>{{ place.place_code }}</p>
                                            </div>
                                            <div>
                                                <p class="font-semibold">Zona:</p>
                                                <p>{{ place.zone_code }}</p>
                                            </div>
                                            <div>
                                                <p class="font-semibold">Ciudad:</p>
                                                <p>{{ place.city_name }}</p>
                                            </div>
                                            <div>
                                                <p class="font-semibold">Departamento:</p>
                                                <p>{{ place.department_name }}</p>
                                            </div>
                                            <div>
                                                <p class="font-semibold">Coordenadas:</p>
                                                <p>Lat: {{ place.place_latitude }}, Lng: {{ place.place_longitude }}</p>
                                            </div>
                                            <div>
                                                <p class="font-semibold">Mesas</p>
                                                <p>{{ tables.length }}</p>
                                            </div>
                                        </div>
                                        <DataTable :value="tables" size="small" paginator :rows="5" :rowsPerPageOptions="[5, 10, 20, 50, 100]">
                                            <Column field="voting_table_number" header="Mesa">
                                                <template #body="slotProps">
                                                    Mesa {{ slotProps.data.voting_table_number }}
                                                </template>
                                            </Column>
                                            <Column field="total_votes" header="Votos">
                                                <template #body="slotProps">
                                                    {{ new Intl.NumberFormat('es-CO').format(slotProps.data.total_votes) }}
                                                </template>
                                            </Column>
                                        </DataTable>
                                    </div>
                                </TabsContent>
                            </template>
                        </CustomPanel>
                    </component>
                </component>
            </div>
        </div>
    </AppLayout>
</template>
