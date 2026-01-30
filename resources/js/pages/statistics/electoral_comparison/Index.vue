<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, Link } from '@inertiajs/vue3';
import Tabs from 'primevue/tabs';
import TabList from 'primevue/tablist';
import Tab from 'primevue/tab';
import TabPanels from 'primevue/tabpanels';
import TabPanel from 'primevue/tabpanel';
import Select from 'primevue/select';
import MultiSelect from 'primevue/multiselect';
import AutoComplete from 'primevue/autocomplete';
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from '@/components/ui/card'
import { Progress } from '@/components/ui/progress'
import { Label } from '@/components/ui/label';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import axios from 'axios'
import { useToast } from '@/components/ui/toast/use-toast'
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import MapBoxMap from '@/app/components/MapBoxMap.vue';
import { item } from '@unovis/ts/components/bullet-legend/style';
import { Button } from '@/components/ui/button'
import { Eraser } from 'lucide-vue-next';
import { Switch } from '@/components/ui/switch'

const isDarkMode = document.documentElement.classList.contains('dark');

const { toast } = useToast()

const props = defineProps([
    'years','categories','departments',
    'cities','parameters','zonesResults',
    'candidates','places',
    'placesComparisons',
    'candidatesComparisonsPlaces',
    'communes','zones','politicalParties','politicalPartiesF'
])

const filters = reactive({
    year: props.parameters.year,
    electoralCategorie: props.parameters?.electoralCategorie ?? [],
    department: props.parameters?.department,
    city: props.parameters?.city,
    candidates: props.parameters?.candidates ?? [],
    zone: props.parameters?.zone,
    option: props.parameters?.option ?? '0',
    politicalParties: props.parameters?.politicalParties ?? [],
})

const applyFilters = (newFilters) => {
    const tFilters = new Object();
    if(newFilters.year) tFilters.year = newFilters.year;
    if(newFilters.electoralCategorie && newFilters.electoralCategorie != 'all'){
        tFilters.electoralCategorie = newFilters.electoralCategorie;
    }
    if(newFilters.department) tFilters.department = newFilters.department;
    if(newFilters.city) tFilters.city = newFilters.city;
    if(newFilters.candidates) tFilters.candidates = newFilters.candidates;
    if(newFilters.zone) tFilters.zone = newFilters.zone
    if(newFilters.politicalParties) tFilters.politicalParties = newFilters.politicalParties;
    router.get(route('electoral_comparison.index',{option: newFilters.option}),tFilters,{
        replace: true,
        preserveScroll: true,
        onFinish: () => {
            searchCandidate.value = newFilters.searchCandidate
        }
    })
}

const searchCandidate = ref(props.parameters?.searchCandidate)
const candidatesRef = ref([])
const politicalPartiesRef = ref([])
const showLoaderCandidates = ref(false)
const selectCandidates = ref(props.candidates)
const selectPoliticalParties = ref(props.politicalPartiesF)

const categoriesC = computed(() => {
    return props.categories.map(item => ({
        ...item,
        id: item.id+''
    }))
})

const departmentsC = computed(() => {
    return props.departments.map(item => ({
        ...item,
        department_id: item.department_id+''
    }))
})

const communesC = computed(() => {
    return props.communes.map(item => ({
        ...item,
        commune_code_custom: 'COM'+item.commune_code
    }))
})

const citiesC = computed(() => {
    return props.cities.map(item => ({
        ...item,
        city_id: item.city_id+''
    }))
})

const zonesC = computed(() => {
    return props.zones.map(item => ({
        ...item,
        zone_code_custom: 'ZON'+item.zone_code
    }))
})

const onSearchCandidate = (event) => {
    showLoaderCandidates.value = true
    axios.post(route('search_candidates'),{
        years: [filters.year],
        searchCandidate: event.query,
        searchCandidateEmpty: true,
        limit: 50,
        not_candidate_names: filters.candidates,
        electoralCategoriesId: filters.electoralCategorie ? filters.electoralCategorie : '',
        departmentsId: filters.department ? [filters.department] : null,
        citiesId: filters.city ? [filters.city] : null,
        zone: filters.zone
    }).then(response => {
        candidatesRef.value = response.data
    }).catch(error => {
        toast({
            title: 'Ocurrió un error al obtener los candidatos.',
            variant: 'destructive',
        })
    }).finally(response => {
        showLoaderCandidates.value = false
    })
}

const onSearchPliticalParty = (event) => {
    axios.post(route('search_electoral_parties'),{
        years: [filters.year],
        searchPoliticalParty: event.query,
        limit: 50,
        electoralCategoriesId: filters.electoralCategorie ? filters.electoralCategorie : '',
        departmentsId: filters.department ? [filters.department] : null,
        citiesId: filters.city ? [filters.city] : null,
        zone: filters.zone
    }).then(response => {
        politicalPartiesRef.value = response.data
    }).catch(error => {
        toast({
            title: 'Ocurrió un error al obtener los partidos.',
            variant: 'destructive',
        })
    })
}
const expandedRows = ref({})
const expandedRows2 = ref({})
const expandedRows3 = ref({})
const sortChartPlacesValue = ref(false);

const sortChartPlaces = () => {
    sortChartPlacesValue.value = !sortChartPlacesValue.value;
}

const chartPlaces = computed(() => {
    if(!props.candidatesComparisonsPlaces) return null;
    let heightChart = 0;
    let lengthCategories = props.candidatesComparisonsPlaces.places.length;
    if(lengthCategories > 30){
        heightChart = lengthCategories * 30
    }else if(lengthCategories > 6){
        heightChart = lengthCategories * 35
    }else if(lengthCategories > 3){
        heightChart = lengthCategories * 50
    }else{
        heightChart = lengthCategories * 120
    }
    let sortedCategories = props.candidatesComparisonsPlaces.places.map(item => item.place_name);
    let sortedSeries = props.candidatesComparisonsPlaces.candidates.map(item => ({name: item.name,data: item.votes}));
    if(sortChartPlacesValue.value){
        const totals = sortedCategories.map((cat, index) => ({
            category: cat,
            index: index,
            total: sortedSeries.reduce((sum, s) => sum + s.data[index], 0),
        }));
        totals.sort((a, b) => b.total - a.total);
        sortedCategories = totals.map(t => t.category);
        sortedSeries = sortedSeries.map(s => ({
            ...s,
            data: totals.map(t => s.data[t.index]),
        }));
    }
    return {
        config : {
            theme: {
                mode: isDarkMode ? 'dark' : 'light',
            },
            chart: {
                background: 'transparent',
                type: 'bar',
                stacked: true,
                stackType: '100%',
                height: heightChart,
            },
            plotOptions: {
                bar: {
                    horizontal: true,
                    barHeight: '80%',
                },
            },
            stroke: {
                width: 1,
                colors: ['#fff']
            },
            title: {
                text: 'COMPARACIÓN ENTRE PUESTOS',
            },
            xaxis: {
                categories: sortedCategories,
                labels: {
                    style: {
                        fontWeight: 600,
                    },
                }
            },
            yaxis: {
                labels: {
                    style: {
                        fontWeight: 600,
                        textAlign: 'left',
                    },
                    maxWidth: 600
                }
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return new Intl.NumberFormat('es-CO').format(val) + ' votos';
                    }
                }
            },
            fill: {
                opacity: 1
            },
            legend: {
                position: 'top',
                horizontalAlign: 'center',
            }
        },
        series : sortedSeries
    }
})

const chartPieGenCand = computed(() => {
    if(!props.candidates.length) return null;
    return {
        config : {
            theme: {
                mode: isDarkMode ? 'dark' : 'light',
            },
            chart: {
                background: 'transparent',
                width: 380,
                type: 'pie',
            },
            legend : {
                position: 'top'
            },
            labels: props.candidates.map(item => item.candidate_name),
            /* responsive: [{
                breakpoint: 480,
                options: {
                    chart: {
                        width: 200
                    },
                    legend: {
                        position: 'bottom'
                    }
                }
            }] */
        },
        series : props.candidates.map(item => parseInt(item.total_votes))
    }
})

const heatmap = {
  type: 'FeatureCollection',
  features: props.places.map(p => ({
    type: 'Feature',
    geometry: {
      type: 'Point',
      coordinates: [p.place_longitude, p.place_latitude],
    },
    properties: {
      votos: p.total_votes,
      nombre: p.place_name,
    }
  }))
}

const placesGeoRef = ref(props.places);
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

watch(filters, (newFilters) => {
    applyFilters(newFilters);
}, { deep: true });

watch(selectCandidates, (candidatesItems) => {
    filters.candidates = candidatesItems.map((item) => item.candidate_code)
}, { deep: true });

watch(selectPoliticalParties, (politicalPartiesItems) => {
    filters.politicalParties = politicalPartiesItems.map((item) => item.electoral_party_code)
}, { deep: true });
</script>
<template>
    <Head title="Comparativa" />
    <AppLayout>
        <div class="px-4 py-6">
            <form>
                <div class="flex flex-wrap -mx-2">
                    <div class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                        <Label for="f_year">Año</Label>
                        <Select
                            class="w-full"
                            inputId="f_year"
                            v-model="filters.year"
                            :options="years"
                            placeholder="Seleccionar año"
                        />
                    </div>
                    <div class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                        <Label for="f_category">Categoría</Label>
                        <MultiSelect
                            display="chip"
                            class="w-full"
                            :options="categoriesC"
                            optionLabel="name"
                            optionValue="id"
                            v-model="filters.electoralCategorie"
                            placeholder="Seleccionar categoría"
                        />
                    </div>
                    <div class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                        <Label>Departamento</Label>
                        <Select
                            filter
                            class="w-full" showClear
                            :options="departmentsC"
                            v-model="filters.department"
                            optionLabel="department_name"
                            optionValue="department_id"
                            placeholder="Seleccionar departamento"
                        />
                    </div>
                    <div v-if="citiesC.length" class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                        <Label>Municipio</Label>
                        <Select
                            filter
                            class="w-full" showClear
                            :options="citiesC"
                            v-model="filters.city"
                            optionLabel="city_name"
                            optionValue="city_id"
                            placeholder="Seleccionar ciudad"
                        />
                    </div>
                    <div v-if="communesC.length" class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                        <Label>Comuna</Label>
                        <Select
                            class="w-full" showClear
                            :options="communesC"
                            v-model="filters.zone"
                            optionLabel="commune_name"
                            optionValue="commune_code_custom"
                            placeholder="Seleccionar una comuna"
                        />
                    </div>
                    <div v-if="zonesC.length" class="w-full lg:w-1/4 sm:w-1/2 px-2 mb-3">
                        <Label>Zona</Label>
                        <Select
                            class="w-full" showClear
                            :options="zonesC"
                            v-model="filters.zone"
                            optionLabel="zone_code"
                            optionValue="zone_code_custom"
                            placeholder="Seleccionar una zona"
                        />
                    </div>
                    
                    <div class="w-full lg:w-1/2 px-2 mb-3">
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
                    <div class="w-full lg:w-1/2 px-2 mb-3">
                        <Label>Partidos</Label>
                        <AutoComplete
                            v-model="selectPoliticalParties"
                            :suggestions="politicalPartiesRef"
                            multiple fluid forceSelection
                            optionLabel="electoral_party_name" optionValue="electoral_party_code"
                            @complete="onSearchPliticalParty"
                            dropdown
                        />
                    </div>
                    <div class="w-full px-2 flex justify-end">
                        <Link :href="route('electoral_comparison.index')" as-child>
                            <Button class="mb-3 border-red-400" variant="outline">
                                <Eraser class="text-red-500"/>
                                Limpiar filtros
                            </Button>
                        </Link>
                    </div>
                </div>
            </form>
            <Tabs scrollable v-model:value="filters.option">
                <TabList>
                    <Tab value="0">Resumen General</Tab>
                    <Tab value="1">Puestos</Tab>
                    <Tab value="2">Mapa</Tab>
                    <Tab value="3">Zonas</Tab>
                    <Tab value="4">Partidos</Tab>
                </TabList>
                <TabPanels>
                    <TabPanel value="0">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <Card v-if="chartPieGenCand">
                                <apexchart type="pie" :options="chartPieGenCand.config" :series="chartPieGenCand.series"></apexchart>
                            </Card>
                            <Card v-if="candidates.length">
                                <CardContent class="p-0">
                                    <DataTable 
                                        v-model:expandedRows="expandedRows" size="small"
                                        :value="candidates" dataKey="candidate_code"
                                    >
                                        <Column expander style="width: 5rem" />
                                        <Column header="#">
                                            <template #body="slotProps">
                                                {{slotProps.index+1}}
                                            </template>
                                        </Column>
                                        <Column field="candidate_name" header="Candidato" sortable></Column>
                                        <Column field="total_votes" header="Votos" sortable>
                                            <template #body="slotProps">
                                                {{ new Intl.NumberFormat('es-CO').format(slotProps.data.total_votes)}}
                                            </template>
                                        </Column>
                                        <Column field="percentage" header="Porcentaje" sortable>
                                            <template #body="slotProps">
                                                {{ slotProps.data.percentage }}% <Progress v-model="slotProps.data.percentage" />
                                            </template>
                                        </Column>
                                        <template #expansion="slotProps">
                                            <div class="p-4">
                                                <DataTable :value="slotProps.data.placesStatistics" size="small" paginator :rows="100" removableSort :rowsPerPageOptions="[5, 10, 20, 50, 100]">
                                                    <Column field="place_name" header="Puesto" sortable></Column>
                                                    <Column field="total_votes" header="Votos" sortable>
                                                        <template #body="slotProps3">
                                                            {{ new Intl.NumberFormat('es-CO').format(slotProps3.data.total_votes)}}
                                                        </template>
                                                    </Column>
                                                    <Column field="percentage" header="Porcentaje" sortable>
                                                        <template #body="slotProps2">
                                                            <div>{{slotProps2.data.percentage}}%</div>
                                                            <Progress v-model="slotProps2.data.percentage" class="w-3/5" />
                                                        </template>
                                                    </Column>
                                                </DataTable>
                                            </div>
                                        </template>
                                    </DataTable>
                                </CardContent>
                            </Card>
                        </div>
                    </TabPanel>
                    <TabPanel value="1">
                        <Card v-if="placesComparisons.length" class="mb-4">
                            <CardHeader>
                                <div class="flex items-center justify-center">
                                    <CardTitle>COMPARACIÓN DE PUESTOS</CardTitle>
                                </div>
                            </CardHeader>
                            <CardContent class="p-0">
                                <DataTable v-model:expandedRows="expandedRows2" :value="placesComparisons" dataKey="id" paginator :rows="20" :rowsPerPageOptions="[5, 10, 20, 50, 100]">
                                    <Column expander style="width: 5rem" />
                                    <Column header="#">
                                        <template #body="slotProps">
                                            {{slotProps.index+1}}
                                        </template>
                                    </Column>
                                    <Column field="place_name" header="Puesto" sortable></Column>
                                    <Column field="total_votes" header="Votos" sortable>
                                        <template #body="slotProps">
                                            {{ new Intl.NumberFormat('es-CO').format(slotProps.data.total_votes)}}
                                        </template>
                                    </Column>
                                    <Column field="percentage" header="Porcentaje" sortable>
                                        <template #body="slotProps">
                                            {{ slotProps.data.percentage }}% <Progress v-model="slotProps.data.percentage" />
                                        </template>
                                    </Column>
                                    <template #expansion="slotProps">
                                        <div class="p-4">
                                            <DataTable :value="slotProps.data.candidates" size="small">
                                                <Column field="candidate_name" header="Candidato" sortable></Column>
                                                <Column field="total_votes" header="Votos" sortable>
                                                    <template #body="slotProps3">
                                                        {{ new Intl.NumberFormat('es-CO').format(slotProps3.data.total_votes)}}
                                                    </template>
                                                </Column>
                                                <Column field="percentage" header="Porcentaje" sortable>
                                                    <template #body="slotProps2">
                                                        <div>{{slotProps2.data.percentage}}%</div>
                                                        <Progress v-model="slotProps2.data.percentage" class="w-3/5" />
                                                    </template>
                                                </Column>
                                            </DataTable>
                                        </div>
                                    </template>
                                </DataTable>
                            </CardContent>
                        </Card>
                        <div v-if="chartPlaces">
                            <div class="flex items-center mb-4 justify-end">
                                <Switch id="airplane-mode" :model-value="sortChartPlacesValue"/>
                                <Label for="airplane-mode" @click="sortChartPlaces()" class="ps-2">¿Ordenar gráfica por cantidad de votos?</Label>
                            </div>
                            <apexchart type="bar" :height="chartPlaces.config.chart.height" :options="chartPlaces.config" :series="chartPlaces.series"></apexchart>
                        </div>
                    </TabPanel>
                    <TabPanel value="2">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                            <MapBoxMap
                                v-if="places.length"
                                class="min-h-[70vh]"
                                :markersData="markersData"
                                :filterPlacesCandidateActive="true"
                            />
                            <MapBoxMap
                                v-if="places.length"
                                class="min-h-[70vh]"
                                :heatmap="heatmap"
                            />
                        </div>
                    </TabPanel>
                    <TabPanel value="3">
                        <DataTable v-model:expandedRows="expandedRows3" :value="zonesResults" dataKey="zone_code">
                            <Column expander style="width: 5rem" />
                            <Column field="zone_code" header="Zona" sortable>
                                <template #body="slotProps">
                                    Zona {{ slotProps.data.zone_code }}
                                </template>
                            </Column>
                            <Column field="total_votes" header="Votos" sortable>
                                <template #body="slotProps">
                                    {{ new Intl.NumberFormat('es-CO').format(slotProps.data.total_votes) }}
                                </template>
                            </Column>
                            <template #expansion="slotProps">
                                 <div class="p-4">
                                    <DataTable :value="slotProps.data.places" size="small" removableSort>
                                        <Column field="place_name" header="Puesto" sortable></Column>
                                        <Column field="total_votes" header="Votos" sortable>
                                            <template #body="slotProps3">
                                                {{ new Intl.NumberFormat('es-CO').format(slotProps3.data.total_votes)}}
                                            </template>
                                        </Column>
                                        <Column field="percentage" header="Porcentaje" sortable>
                                            <template #body="slotProps2">
                                                <div>{{slotProps2.data.percentage}}%</div>
                                                <Progress v-model="slotProps2.data.percentage" class="w-3/5" />
                                            </template>
                                        </Column>
                                    </DataTable>
                                </div>
                            </template>
                        </DataTable>
                    </TabPanel>
                    <TabPanel value="4">
                        <DataTable 
                            :value="politicalParties"
                        >
                            <Column field="electoral_party_name" header="Partido" sortable></Column>
                            <Column field="total_votes" header="Votos" sortable>
                                <template #body="slotProps">
                                    {{ new Intl.NumberFormat('es-CO').format(slotProps.data.total_votes) }}
                                </template>
                            </Column>
                        </DataTable>
                    </TabPanel>
                </TabPanels>
            </Tabs>
        </div>
    </AppLayout>
</template>