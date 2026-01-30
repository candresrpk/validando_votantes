<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Map from '@app/components/Map.vue';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group'
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { computed, reactive, watch, onMounted, ref } from 'vue';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator'
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card'
import Chart from 'primevue/chart'
import { Badge } from '@/components/ui/badge'
import { CircleX, TextSearch, CheckCheck, ChevronDown, ChevronUp, Users } from 'lucide-vue-next';
import {
  Tabs,
  TabsContent,
  TabsList,
  TabsTrigger,
} from '@/components/ui/tabs'

const breadcrumbs = [
    {
        title: 'Estadísticas electorales',
        href: '/stadistics_electoral',
    }
];

const props = defineProps([
    'electoralCategories',
    'configHistoryElectoral',
    'parameters',
    'filtersComponents',
    'report'
])

const filters = reactive({
    year: props.parameters?.year,
    yearComparative: props.parameters?.yearComparative,
    electoralCategorie: props.parameters?.electoralCategorie,
    department: props.parameters?.department,
    city: props.parameters?.city,
    zone_code: props.parameters?.zone_code,
    commune_code: props.parameters?.commune_code,
    place_code: props.parameters?.place_code
});

const filterDepartments = computed(() => {
    return props.filtersComponents?.filter(item => item.id == 'departments')[0].data;
})

const filterCities = computed(() => {
    return props.filtersComponents?.filter(item => item.id == 'cities')[0].data;
})

const filterZones = computed(() => {
    return props.filtersComponents?.filter(item => item.id == 'zones')[0].data;
})

const filterCommunes = computed(() => {
    return props.filtersComponents?.filter(item => item.id == 'communes')[0].data;
})

const filterPlaces = computed(() => {
    return props.filtersComponents?.filter(item => item.id == 'places')[0].data;
})

const selectDepartmentFromMap = (region) => {
    filters.department = region.id;
}

const applyFilters = (newFilters) => {
    if(props.parameters.department != newFilters.department){
        newFilters.city = null;
    }
    router.get(route('stadistics_electoral',{
        year: newFilters.year,
        yearComparative: newFilters.yearComparative,
        electoralCategorie: newFilters.electoralCategorie ?? null,
        department: newFilters.department ?? null,
        city: newFilters.city ?? null,
        zone_code: newFilters.zone_code,
        commune_code: newFilters.commune_code,
        place_code: newFilters.place_code,
    }),{},{
        replace: true,
        preserveScroll: true
    })
}

watch(filters, (newFilters) => {
    applyFilters(newFilters);
}, { deep: true });

const resetFilter = (filterId) => {
    switch(filterId){
        case 'electoral_category':
            filters.electoralCategorie = null;
            filters.department = null
            filters.city = null
            filters.zone_code = null
            filters.commune_code = null
            filters.place_code = null
        break;
        case 'departments':
            filters.department = null
            filters.city = null
            filters.zone_code = null
            filters.commune_code = null
            filters.place_code = null
        break;
        case 'cities':
            filters.city = null
            filters.zone_code = null
            filters.commune_code = null
            filters.place_code = null
        break;
        case 'zones':
            filters.zone_code = null
            filters.place_code = null
        break;
        case 'communes':
            filters.commune_code = null
            filters.place_code = null
        break;
        case 'places':
            filters.place_code = null
        break;
    }
}

watch(
  () => filters.year,
  (year) => {
    filters.department = null
    filters.city = null
    filters.zone_code = null
    filters.commune_code = null
    filters.place_code = null
  }
)

watch(
  () => filters.yearComparative,
  (yearComparative) => {
    filters.department = null
    filters.city = null
    filters.zone_code = null
    filters.commune_code = null
    filters.place_code = null
  }
)

watch(
  () => filters.electoralCategorie,
  (yearComparative) => {
    filters.department = null
    filters.city = null
    filters.zone_code = null
    filters.commune_code = null
    filters.place_code = null
  }
)

watch(
  () => filters.department,
  (department) => {
    filters.city = null
    filters.zone_code = null
    filters.commune_code = null
    filters.place_code = null
  }
)

watch(
  () => filters.city,
  (city) => {
    filters.zone_code = null
    filters.commune_code = null
    filters.place_code = null
  }
)

watch(
  () => filters.zone_code,
  (zone_code) => {
    filters.place_code = null
  }
)

watch(
  () => filters.commune_code,
  (commune_code) => {
    filters.place_code = null
  }
)

onMounted(() => {
    chartDataLocationsYearOrigin.value = setChartLocationsDataYearOrigin();
    chartOptions.value = setChartOptions();
    chartDataLocationsYearComparative.value = setChartDataLocationsYearComparative();
    chartDataPieYearOrigin.value = setChartDataPieYearOrigin();
    chartDataPieYearComparative.value = setChartDataPieYearComparative();
    chartOptionsPie.value = setChartOptionsPie();
});

const chartDataLocationsYearOrigin = ref();
const chartDataLocationsYearComparative = ref();
const chartOptions = ref();

const setChartLocationsDataYearOrigin = () => {
    return {
        labels: props.report.participation_by_locations.origin.map(el => el.name),
        datasets: [
            {
                label: 'Participación '+filters.year,
                data: props.report.participation_by_locations.origin.map(el => el.total),
                borderWidth: 1
            }
        ]
    };
};
const setChartDataLocationsYearComparative = () => {
    return {
        labels: props.report.participation_by_locations.comparative.map(el => el.name),
        datasets: [
            {
                label: 'Participación '+filters.yearComparative,
                data: props.report.participation_by_locations.comparative.map(el => el.total),
                borderWidth: 1
            }
        ]
    };
};
const setChartOptions = () => {
    const documentStyle = getComputedStyle(document.documentElement);
    const textColor = documentStyle.getPropertyValue('--p-text-color');
    const textColorSecondary = documentStyle.getPropertyValue('--p-text-muted-color');
    const surfaceBorder = documentStyle.getPropertyValue('--p-content-border-color');
    return {
        plugins: {
            legend: {
                labels: {
                    color: textColor
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const label = context.dataset.label || '';
                        const value = context.raw;
                        return `${label}: ${value}%`;
                    }
                }
            },
        },
        scales: {
            x: {
                ticks: {
                    color: textColorSecondary,
                    autoSkip: false,
                    maxRotation: 70,
                    minRotation: 70,
                    callback: function(value, index, ticks) {
                        const label = this.getLabelForValue(value);
                        return label.length > 10 ? label.substring(0, 10) : label;
                    }
                },
                grid: {
                    color: surfaceBorder
                }
            },
            y: {
                beginAtZero: true,
                ticks: {
                    color: textColorSecondary,
                    callback: function(value, index, ticks) {
                        const label = this.getLabelForValue(value);
                        return label +'%';
                    },
                },
                grid: {
                    color: surfaceBorder
                }
            }
        },
    };
}

const chartDataPieYearOrigin = ref();
const chartDataPieYearComparative = ref();
const chartOptionsPie = ref();

const setChartDataPieYearOrigin = () => {
    const documentStyle = getComputedStyle(document.body);
    return {
        labels: props.report.percentage_votes.origin.map(el => el.name),
        datasets: [
            {
                data: props.report.percentage_votes.origin.map(el => el.total),
                backgroundColor: [documentStyle.getPropertyValue('--p-cyan-500'), documentStyle.getPropertyValue('--p-orange-500'), documentStyle.getPropertyValue('--p-gray-500'),documentStyle.getPropertyValue('--p-sky-700')],
                hoverBackgroundColor: [documentStyle.getPropertyValue('--p-cyan-400'), documentStyle.getPropertyValue('--p-orange-400'), documentStyle.getPropertyValue('--p-gray-400'), documentStyle.getPropertyValue('--p-sky-400')]
            }
        ]
    };
};
const setChartDataPieYearComparative = () => {
    const documentStyle = getComputedStyle(document.body);
    return {
        labels: props.report.percentage_votes.origin.map(el => el.name),
        datasets: [
            {
                data: props.report.percentage_votes.origin.map(el => el.total),
                backgroundColor: [documentStyle.getPropertyValue('--p-cyan-500'), documentStyle.getPropertyValue('--p-orange-500'), documentStyle.getPropertyValue('--p-gray-500'),documentStyle.getPropertyValue('--p-sky-700')],
                hoverBackgroundColor: [documentStyle.getPropertyValue('--p-cyan-400'), documentStyle.getPropertyValue('--p-orange-400'), documentStyle.getPropertyValue('--p-gray-400'), documentStyle.getPropertyValue('--p-sky-400')]
            }
        ]
    };
};
const setChartOptionsPie = () => {
    const documentStyle = getComputedStyle(document.documentElement);
    const textColor = documentStyle.getPropertyValue('--p-text-color');
    return {
        plugins: {
            legend: {
                labels: {
                    usePointStyle: true,
                    color: textColor
                }
            }
        }
    };
};

</script>
<template>
    <Head title="Estadísticas electorales" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="px-4 py-6">
           <div class="grid auto-rows-min gap-3 md:grid-cols-3 lg:grid-cols-3 xl:grid-cols-4">
                <div class="lg:col-span-2">
                    <Label class="" >Categoría electoral 
                        <Badge v-if="filters.electoralCategorie" title="Borrar filtro de categoría electoral" @click="resetFilter('electoral_category')" class="cursor-pointer text-[10px] py-[2px] px-[5px] ml-1 mb-1" variant="destructive">
                            Limpiar
                            <CircleX size="11" class="ml-1" />
                        </Badge>
                    </Label>
                    <ToggleGroup
                        class="justify-start flex-wrap"
                        type="single"
                        variant="outline"
                        size="sm"
                        v-model="filters.electoralCategorie"
                    >
                        <ToggleGroupItem
                            :value="electoralCategorie.id"
                            aria-label="Toggle bold"
                            v-for="(electoralCategorie,index) in electoralCategories"
                            :class='[electoralCategorie.id == filters.electoralCategorie ? "font-bold border-[1px] border-black" : ""]'
                        >
                            {{ electoralCategorie.name }}
                        <template v-if="electoralCategorie.id == filters.electoralCategorie">
                            <CheckCheck class="font-bold"/>
                        </template>
                        </ToggleGroupItem>
                    </ToggleGroup>
                </div>
                <div>
                    <Label class="" for="year">Año de elección</Label>
                    <Select v-model="filters.year">
                        <SelectTrigger>
                            <SelectValue placeholder="Selecciona un año" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem :value="config.year" v-for="(config,index) in configHistoryElectoral">
                                    {{ config.year }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>
                <div>
                    <Label class="" for="yearComparative">Año comparación</Label>
                    <Select v-model="filters.yearComparative" id="yearComparative">
                        <SelectTrigger>
                            <SelectValue placeholder="Selecciona un año" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem :value="config.year" v-show="config.year != filters.year" v-for="(config,index) in configHistoryElectoral">
                                    {{ config.year }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>
            </div>
            <div class="grid auto-rows-min gap-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 mt-2">
                <div>
                    <Label class="" for="department">Departamento 
                        <Badge v-if="filters.department" title="Borrar filtro de departamento" @click="resetFilter('departments')" class="cursor-pointer text-[10px] py-[2px] px-[5px] ml-1 mb-1" variant="destructive">
                            Limpiar
                            <CircleX size="11" class="ml-1" />
                        </Badge>
                    </Label>
                    <Select v-model="filters.department">
                        <SelectTrigger>
                            <SelectValue placeholder="Selecciona un departamento" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem :value="department.department_code" v-for="(department,index) in filterDepartments">
                                    {{ department.department_name }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>
                <div>
                    <Label class="" for="city">Ciudad
                        <Badge v-if="filters.city" title="Borrar filtro de ciudad" @click="resetFilter('cities')" class="cursor-pointer text-[10px] py-[2px] px-[5px] ml-1 mb-1" variant="destructive">
                            Limpiar
                            <CircleX size="11" class="ml-1" />
                        </Badge>
                    </Label>
                    <Select v-model="filters.city">
                        <SelectTrigger>
                            <SelectValue placeholder="Selecciona una ciudad" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem :value="city.city_code" v-for="(city,index) in filterCities">
                                    {{ city.city_name }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>
                <div>
                    <Label class="" for="zone">Zona
                        <Badge v-if="filters.zone_code" title="Borrar filtro de zona" @click="resetFilter('zones')" class="cursor-pointer text-[10px] py-[2px] px-[5px] ml-1 mb-1" variant="destructive">
                            Limpiar
                            <CircleX size="11" class="ml-1" />
                        </Badge>
                    </Label>
                    <Select v-model="filters.zone_code">
                        <SelectTrigger>
                            <SelectValue placeholder="Selecciona una zona" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem :value="zone.zone_code" v-for="(zone,index) in filterZones">
                                    {{ zone.zone_code }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>
                <div>
                    <Label class="" for="commune">Comuna
                        <Badge v-if="filters.commune_code" title="Borrar filtro de comuna" @click="resetFilter('communes')" class="cursor-pointer text-[10px] py-[2px] px-[5px] ml-1 mb-1" variant="destructive">
                            Limpiar
                            <CircleX size="11" class="ml-1" />
                        </Badge>
                    </Label>
                    <Select v-model="filters.commune_code">
                        <SelectTrigger>
                            <SelectValue placeholder="Selecciona una comuna" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem :value="commune.commune_code" v-for="(commune,index) in filterCommunes">
                                    {{ commune.commune_name }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>
                <div>
                    <Label class="" for="place">Puesto
                        <Badge v-if="filters.place_code" title="Borrar filtro de puesto" @click="resetFilter('places')" class="cursor-pointer text-[10px] py-[2px] px-[5px] ml-1 mb-1" variant="destructive">
                            Limpiar
                            <CircleX size="11" class="ml-1" />
                        </Badge>
                    </Label>
                    <Select v-model="filters.place_code">
                        <SelectTrigger>
                            <SelectValue placeholder="Selecciona un puesto" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem :value="place.place_code" v-for="(place,index) in filterPlaces">
                                    {{ place.place_name }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>  
            </div>
            <Separator class="mt-3"/>
            <div class="grid grid-flow-col auto-cols-auto auto-rows-min">
                <Card class="mt-4 mr-3">
                    <div class="h-full overflow-x-hidden align-content-center p-3">
                        <Map @select-department="selectDepartmentFromMap" :department="filters.department"></Map>
                    </div>
                </Card>
                <div class="py-4 col-span-3">
                    <div class="grid auto-rows-min gap-3 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3">
                        <div>
                            <Card class="h-full">
                                <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                    <CardTitle class="text-sm text-1xl">
                                    Total votos
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <div class="flex justify-between">
                                        <div v-for="item in report.cards?.total_votes">
                                            <div class="text-1xl font-bold">
                                                {{ new Intl.NumberFormat('es-CO').format(item.value) }}
                                            </div>
                                            <p class="text-xs text-muted-foreground">
                                                Año: {{ item.year }}
                                            </p>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                        <div>
                            <Card class="h-full">
                                <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                    <CardTitle class="text-1xl">
                                    No. de mesas
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <div class="text-2xl flex items-center" :class="[report.cards?.percentage_voting_table > 0 ? 'text-green-600' : 'text-red-600']">
                                                <template v-if="report.cards?.percentage_voting_table > 0">
                                                    <ChevronUp />
                                                </template>
                                                <template v-else>
                                                    <ChevronDown />
                                                </template>
                                                {{ report.cards?.percentage_voting_table }}%
                                            </div>
                                        </div>
                                        <div>
                                            <div v-for="(item,index) in report.cards?.total_voting_table" :class="[index == 0 ? 'mb-2' : '']">
                                                <div class="text-1xl font-bold">
                                                    {{ item.year }}
                                                </div>
                                                <template v-if="item.year == filters.yearComparative">
                                                    <p class="text-xs" :class="[report.cards?.percentage_voting_table > 0 ? 'text-green-600' : 'text-red-600']">
                                                        Mesas: {{ new Intl.NumberFormat('es-CO').format(item.value) }}
                                                    </p>
                                                </template>
                                                <template v-else>
                                                    <p class="text-xs text-muted-foreground">
                                                        Mesas: {{ new Intl.NumberFormat('es-CO').format(item.value) }}
                                                    </p>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                        <div>
                            <Card class="h-full">
                                <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                    <CardTitle class="text-1xl">
                                    No. de puestos
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <div class="text-2xl flex items-center" :class="[report.cards?.percentage_places > 0 ? 'text-green-600' : 'text-red-600']">
                                                <template v-if="report.cards?.percentage_places > 0">
                                                    <ChevronUp />
                                                </template>
                                                <template v-else>
                                                    <ChevronDown />
                                                </template>
                                                {{ report.cards?.percentage_places }}%
                                            </div>
                                        </div>
                                        <div>
                                            <div v-for="(item,index) in report.cards?.total_places" :class="[index == 0 ? 'mb-2' : '']">
                                                <div class="text-1xl font-bold">
                                                    {{ item.year }}
                                                </div>
                                                <template v-if="item.year == filters.yearComparative">
                                                    <p class="text-xs" :class="[report.cards?.percentage_places > 0 ? 'text-green-600' : 'text-red-600']">
                                                        Mesas: {{ new Intl.NumberFormat('es-CO').format(item.value) }}
                                                    </p>
                                                </template>
                                                <template v-else>
                                                    <p class="text-xs text-muted-foreground">
                                                        Mesas: {{ new Intl.NumberFormat('es-CO').format(item.value) }}
                                                    </p>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                        <div>
                            <Card class="h-full">
                                <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                    <CardTitle class="text-1xl">
                                    Participación
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <div class="text-2xl flex items-center" :class="[report.cards?.percentage_participation > 0 ? 'text-green-600' : 'text-red-600']">
                                                <template v-if="report.cards?.percentage_participation > 0">
                                                    <ChevronUp />
                                                </template>
                                                <template v-else>
                                                    <ChevronDown />
                                                </template>
                                                {{ report.cards?.percentage_participation }}%
                                            </div>
                                        </div>
                                        <div>
                                            <div v-for="(item,index) in report.cards?.total_participation" :class="[index == 0 ? 'mb-2' : '']">
                                                <div class="text-1xl font-bold">
                                                    {{ item.year }}
                                                </div>
                                                <template v-if="item.year == filters.yearComparative">
                                                    <p class="text-xs" :class="[report.cards?.percentage_participation > 0 ? 'text-green-600' : 'text-red-600']">
                                                        Participación: {{ new Intl.NumberFormat('es-CO').format(item.value) }}%
                                                    </p>
                                                </template>
                                                <template v-else>
                                                    <p class="text-xs text-muted-foreground">
                                                        Participación: {{ new Intl.NumberFormat('es-CO').format(item.value) }}%
                                                    </p>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                        <div>
                            <Card class="h-full">
                                <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                    <CardTitle class="text-1xl">
                                    Abstención
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <div class="text-2xl flex items-center" :class="[report.cards?.percentage_abstention > 0 ? 'text-green-600' : 'text-red-600']">
                                                <template v-if="report.cards?.percentage_abstention > 0">
                                                    <ChevronUp />
                                                </template>
                                                <template v-else>
                                                    <ChevronDown />
                                                </template>
                                                {{ report.cards?.percentage_abstention }}%
                                            </div>
                                        </div>
                                        <div>
                                            <div v-for="(item,index) in report.cards?.total_abstention" :class="[index == 0 ? 'mb-2' : '']">
                                                <div class="text-1xl font-bold">
                                                    {{ item.year }}
                                                </div>
                                                <template v-if="item.year == filters.yearComparative">
                                                    <p class="text-xs" :class="[report.cards?.percentage_abstention > 0 ? 'text-green-600' : 'text-red-600']">
                                                        Abstención: {{ new Intl.NumberFormat('es-CO').format(item.value) }}%
                                                    </p>
                                                </template>
                                                <template v-else>
                                                    <p class="text-xs text-muted-foreground">
                                                        Abstención: {{ new Intl.NumberFormat('es-CO').format(item.value) }}%
                                                    </p>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                        <div>
                            <Card class="h-full">
                                <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                    <CardTitle class="text-1xl">
                                    Censo electoral
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <div class="text-2xl flex items-center" :class="[report.cards?.percentage_electoral_census > 0 ? 'text-green-600' : 'text-red-600']">
                                                <template v-if="report.cards?.percentage_electoral_census > 0">
                                                    <ChevronUp />
                                                </template>
                                                <template v-else>
                                                    <ChevronDown />
                                                </template>
                                                {{ report.cards?.percentage_electoral_census }}%
                                            </div>
                                        </div>
                                        <div>
                                            <div v-for="(item,index) in report.cards?.total_electoral_census" :class="[index == 0 ? 'mb-2' : '']">
                                                <div class="text-1xl font-bold">
                                                    {{ item.year }}
                                                </div>
                                                <template v-if="item.year == filters.yearComparative">
                                                    <p class="text-xs" :class="[report.cards?.percentage_electoral_census > 0 ? 'text-green-600' : 'text-red-600']">
                                                        Personas: {{ new Intl.NumberFormat('es-CO').format(item.value) }}
                                                    </p>
                                                </template>
                                                <template v-else>
                                                    <p class="text-xs text-muted-foreground">
                                                        Personas: {{ new Intl.NumberFormat('es-CO').format(item.value) }}
                                                    </p>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                        <div class="col-span-full">
                            <Card class="p-3">
                                <p class="font-bold text-[18px] flex"><Users size="20" class="mr-2"/> Potencial electoral por sexo</p>
                                <div class="grid gap-3 grid-cols-[1fr_auto_1fr] mt-2">
                                    <div class="">
                                        <p class="font-bold">Hombres</p>
                                        <Separator class=""/>
                                        <div class="flex justify-between mt-2">
                                            <div class="w-full">
                                                <p class="font-bold mb-1">{{ filters.year }}</p>
                                                <p class="text-[13px]">Sufragantes</p>
                                                <p class="text-[15px]">{{ report.participation_by_gender.origin.total_votes_male }}</p>
                                                <p class="text-[13px]">Participación</p>
                                                <p class="text-[15px]">{{ report.participation_by_gender.origin.percentage_participation_male }}%</p>
                                            </div>
                                            <div class="w-[30px]">
                                                <Separator class="" orientation="vertical"/>
                                            </div>
                                            <div class="w-full">
                                                <p class="font-bold mb-1">{{ filters.yearComparative }}</p>
                                                <p class="text-[13px]">Sufragantes</p>
                                                <p class="text-[15px]" :class="[report.participation_by_gender.comparative.total_votes_male >= report.participation_by_gender.origin.total_votes_male ? 'text-green-600' : 'text-red-600']">{{ report.participation_by_gender.comparative.total_votes_male }}</p>
                                                <p class="text-[13px]">Participación</p>
                                                <p class="text-[15px]" :class="[report.participation_by_gender.comparative.total_votes_male >= report.participation_by_gender.origin.total_votes_male ? 'text-green-600' : 'text-red-600']">{{ report.participation_by_gender.comparative.percentage_participation_male }}%</p>
                                            </div>
                                        </div>
                                    </div>
                                    <Separator class="" orientation="vertical"/>
                                    <div class="">
                                        <p class="font-bold">Mujeres</p>
                                        <Separator class=""/>
                                        <div class="flex justify-between mt-2">
                                            <div class="w-full">
                                                <p class="font-bold mb-1">{{ filters.year }}</p>
                                                <p class="text-[13px]">Sufragantes</p>
                                                <p class="text-[15px]">{{ report.participation_by_gender.origin.total_votes_female }}</p>
                                                <p class="text-[13px]">Participación</p>
                                                <p class="text-[15px]">{{ report.participation_by_gender.origin.percentage_participation_female }}%</p>
                                            </div>
                                            <div class="w-[30px]">
                                                <Separator class="" orientation="vertical"/>
                                            </div>
                                            <div class="w-full">
                                                <p class="font-bold mb-1">{{ filters.yearComparative }}</p>
                                                <p class="text-[13px]">Sufragantes</p>
                                                <p class="text-[15px]" :class="[report.participation_by_gender.comparative.total_votes_female >= report.participation_by_gender.origin.total_votes_female ? 'text-green-600' : 'text-red-600']">{{ report.participation_by_gender.comparative.total_votes_female }}</p>
                                                <p class="text-[13px]">Participación</p>
                                                <p class="text-[15px]" :class="[report.participation_by_gender.comparative.total_votes_female >= report.participation_by_gender.origin.total_votes_female ? 'text-green-600' : 'text-red-600']">{{ report.participation_by_gender.comparative.percentage_participation_female }}%</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </Card>
                        </div>
                    </div>
                </div>
            </div>
            <div class="grid auto-rows-min gap-3 lg:grid-cols-2 mt-5">
                <div>
                    <Card class="p-2 h-full">
                        <p class="font-bold text-[18px]">Participación por ubicación de sufragantes</p>
                        <p class="mb-2 opacity-70">Información por {{ filters.department?'municipios':'departamentos' }}</p>
                        <Tabs :default-value="filters.year">
                            <TabsList class="grid w-full grid-cols-2">
                                <TabsTrigger :value="filters.year">
                                    {{ filters.year }}
                                </TabsTrigger>
                                <TabsTrigger :value="filters.yearComparative">
                                    {{ filters.yearComparative }}
                                </TabsTrigger>
                            </TabsList>
                            <TabsContent :value="filters.year">
                                <Chart type="bar" :data="chartDataLocationsYearOrigin" :options="chartOptions" />
                            </TabsContent>
                            <TabsContent :value="filters.yearComparative">
                                <Chart type="bar" :data="chartDataLocationsYearComparative" :options="chartOptions" />
                            </TabsContent>
                        </Tabs>
                    </Card>
                </div>
                <div>
                    <Card class="p-2 h-full">
                        <p class="font-bold text-[18px] mb-2">Distribución del voto</p>
                        <Tabs :default-value="filters.year">
                            <TabsList class="grid w-full grid-cols-2">
                                <TabsTrigger :value="filters.year">
                                    {{ filters.year }}
                                </TabsTrigger>
                                <TabsTrigger :value="filters.yearComparative">
                                    {{ filters.yearComparative }}
                                </TabsTrigger>
                            </TabsList>
                            <TabsContent :value="filters.year">
                                <div class="flex justify-center">
                                    <Chart type="pie" :data="chartDataPieYearOrigin" :options="chartOptionsPie" class="w-full md:w-[21rem]" />
                                </div>
                            </TabsContent>
                            <TabsContent :value="filters.yearComparative">
                                <div class="flex justify-center">
                                    <Chart type="pie" :data="chartDataPieYearComparative" :options="chartOptionsPie" class="w-full md:w-[21rem]" />
                                </div>
                            </TabsContent>
                        </Tabs>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
