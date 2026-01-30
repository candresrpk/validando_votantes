<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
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
import { Separator } from '@/components/ui/separator';
import { ref, computed, onMounted, watch, reactive } from 'vue'
import { cn } from '@/lib/utils'
import type { CalendarRootProps } from 'reka-ui'
import { Calendar } from '@/components/ui/calendar'
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover'
import {
  DateFormatter,
  CalendarDate,
  type DateValue,
  getLocalTimeZone,
} from '@internationalized/date'
import { CalendarIcon, Search, CircleX, Check, ChevronsUpDown, Crown, Boxes, ShoppingCart, UserRoundSearch } from 'lucide-vue-next'
import axios from 'axios'
import { useToast } from '@/components/ui/toast/use-toast'
import { Badge } from '@/components/ui/badge'
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from '@/components/ui/card'
import { type SharedData, type User } from '@/types';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import { FilterMatchMode } from '@primevue/core/api';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';

const { toast } = useToast()

const page = usePage<SharedData>();
const user = page.props.auth.user as User;

const today = new Date()
const yesterday = new Date(today)
yesterday.setDate(yesterday.getDate() - 2)
today.setHours(0, 0, 0, 0) // Resetear hora para comparación limpia

const isDateUnavailable = (date: Date) => {
  const target = new Date(date)
  target.setHours(0, 0, 0, 0)
  return target < yesterday
}

const df = new DateFormatter('es-CO', {
  dateStyle: 'long',
})

const messageDefaultLabelSelectCandidates = "Asociar candidatos <sup>(Ten presente que al cambiar de años electorales, categorías electorales, departmentos o municipios los candidatos seleccionados se eliminarán)</sup>";
const labelSelectCandidates = ref(messageDefaultLabelSelectCandidates);
const searchCandidate = ref(null);
const candidates = ref(null);
const departments = ref(null);
const citiesService = ref(null);
const electoralParties = ref(null);
const filtersTableCandidates = ref({
    global: { value: null, matchMode: FilterMatchMode.CONTAINS },
    candidate_name: { value: null, matchMode: FilterMatchMode.STARTS_WITH },
});

const props = defineProps([
    'configHistoryElectoral',
    'electoralCategories',
    'subscriptionPlans',
    'startDate',
    'expirationDate',
    'suscriptionPlanId',
    'years',
    'electoralCategoriesId',
    'candidates',
    'departmentsId',
    'citiesId',
    'isPurchase',
    'readonly',
    'configPurchase'
]);

const subscriptionPlan = reactive({
    id: props.suscriptionPlanId ? props.suscriptionPlanId : null,
    years: props.years && props.years.length > 0 ? props.years : [],
    electoralCategoriesId: props.electoralCategoriesId && props.electoralCategoriesId.length > 0 ? props.electoralCategoriesId : [],
    startDate: props.startDate ? new CalendarDate(new Date(props.startDate).getFullYear(),new Date(props.startDate).getMonth() + 1,new Date(props.startDate).getDate()) : null,
    expirationDate: props.expirationDate ? new CalendarDate(new Date(props.expirationDate).getFullYear(),new Date(props.expirationDate).getMonth() + 1,new Date(props.expirationDate).getDate()) : null,
    candidates: props.candidates ? props.candidates : [],
    candidatesSelect: [],
    departmentsId: props.departmentsId && props.departmentsId.length > 0 ? props.departmentsId : [],
    citiesId: props.citiesId && props.citiesId.length > 0 ? props.citiesId : [],
    electoralParties: null
});

const conditionalAccessPlan = computed(() => {
    if(subscriptionPlan.id){
        const getItem = props.subscriptionPlans.filter(item => item.id == subscriptionPlan.id)[0];
        return (getItem.access_type == 'conditional');
    }
    return false;
});

const searchCandidates = () => {
    if(subscriptionPlan.years.length > 0 && ((searchCandidate.value && searchCandidate.value.length >= 3) || subscriptionPlan.electoralParties)){
        labelSelectCandidates.value = "Cargando candidatos...";
        axios.post(route('search_candidates'),{
            years: subscriptionPlan.years,
            searchCandidate: searchCandidate.value,
            electoralCategoriesId: subscriptionPlan.electoralCategoriesId,
            departmentsId: subscriptionPlan.departmentsId,
            citiesId: subscriptionPlan.citiesId,
            electoralParties: subscriptionPlan.electoralParties ? [subscriptionPlan.electoralParties] : [],
            searchCandidateEmpty: subscriptionPlan.electoralParties ? true : false
        }).then(response => {
            candidates.value = response.data
            labelSelectCandidates.value = messageDefaultLabelSelectCandidates;
        }).catch(error => {
            toast({
                title: 'Ocurrió un error al obtener los candidatos.',
            })
            labelSelectCandidates.value = messageDefaultLabelSelectCandidates;
        })
    }else{
        toast({
            title: 'Debe seleccionar un año y la busqueda debe ser mínimo de 3 letras.',
        });
    }
}

const addCandidatesSelect = () => {
    const idsExistentes = new Set(subscriptionPlan.candidates.map(obj => obj.candidate_code));
    const idsAInsertar = new Set(subscriptionPlan.candidatesSelect.filter(id => !idsExistentes.has(id)));
    if (idsAInsertar.size > 0) {
        const nuevosItems = candidates.value.filter(obj => idsAInsertar.has(obj.candidate_code));
        subscriptionPlan.candidates = subscriptionPlan.candidates.concat(nuevosItems);
    }
}

const searchElectoralParties = () => {
    if(!props.readonly && subscriptionPlan.years.length > 0 && subscriptionPlan.electoralCategoriesId && subscriptionPlan.electoralCategoriesId.length > 0 &&
    subscriptionPlan.departmentsId && subscriptionPlan.departmentsId.length > 0 && subscriptionPlan.citiesId && subscriptionPlan.citiesId.length > 0){
        axios.post(route('search_electoral_parties'),{
            years: subscriptionPlan.years,
            electoralCategoriesId: subscriptionPlan.electoralCategoriesId,
            departmentsId: subscriptionPlan.departmentsId,
            citiesId: subscriptionPlan.citiesId,
        }).then(response => {
            electoralParties.value = response.data
        }).catch(error => {
            toast({
                title: 'Ocurrió un error al obtener los partidos electorales.',
            })
        })
    }
}

watch(
  () => subscriptionPlan.candidatesSelect,
  (candidatesSelect) => {
    addCandidatesSelect(candidatesSelect)
  }
)

watch(
  () => subscriptionPlan.years,
  (years) => {
    subscriptionPlan.candidates = []
    subscriptionPlan.candidatesSelect = []
    searchCandidate.value = null
    candidates.value = null
  }
)

watch(
  () => subscriptionPlan.electoralCategoriesId,
  (electoralCategoriesId) => {
    subscriptionPlan.candidates = []
    subscriptionPlan.candidatesSelect = []
    searchCandidate.value = null
    candidates.value = null
  }
)

watch(
  () => subscriptionPlan.departmentsId,
  (departmentsId) => {
    subscriptionPlan.candidates = []
    subscriptionPlan.candidatesSelect = []
    searchCandidate.value = null
    candidates.value = null
  }
)

watch(
  () => subscriptionPlan.citiesId,
  (citiesId) => {
    subscriptionPlan.candidates = []
    subscriptionPlan.candidatesSelect = []
    searchCandidate.value = null
    candidates.value = null
    searchElectoralParties()
  }
)

watch(
  () => subscriptionPlan.electoralParties,
  (electoralParties) => {
    searchCandidates()
  }
)

const removeCandidate = (candidate,index) => {
    subscriptionPlan.candidates.splice(index,1)
    const indexCandidatesSelect = subscriptionPlan.candidatesSelect.indexOf(candidate.candidate_code)
    if(indexCandidatesSelect > -1){
        subscriptionPlan.candidatesSelect.splice(indexCandidatesSelect,1)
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

onMounted(() => {
    getDepartmentsCities()
})

const cities = computed(() => {
    if(subscriptionPlan.departmentsId.length > 0 && citiesService.value){
        const data = citiesService.value.filter(item => subscriptionPlan.departmentsId.includes(item.department_id));
        return data;
    }
    return null;
});

const removeDepartment = (index) => {
    subscriptionPlan.departmentsId.splice(index,1)
}

const removeCity = (index) => {
    subscriptionPlan.citiesId.splice(index,1)
}

const removeElectoralCategorie = (index) => {
    subscriptionPlan.electoralCategoriesId.splice(index,1)
}

const totalPurchaseDepartments = computed(() => {
    if(subscriptionPlan.departmentsId.length > 0 && props.configPurchase.priceDepartment){
        return subscriptionPlan.departmentsId.length * props.configPurchase.priceDepartment;
    }
    return 0;
});

const totalPurchaseCities = computed(() => {
    if(subscriptionPlan.citiesId.length > 0 && props.configPurchase.priceCity){
        return subscriptionPlan.citiesId.length * props.configPurchase.priceCity;
    }
    return 0;
});

const totalPurchaseCandidates = computed(() => {
    if(subscriptionPlan.candidates.length > 0 && props.configPurchase.priceCandidate){
        return subscriptionPlan.candidates.length * props.configPurchase.priceCandidate;
    }
    return 0;
});

const totalPurchaseElectoralCategories = computed(() => {
    if(subscriptionPlan.electoralCategoriesId.length > 0 && props.configPurchase.priceElectoralCategorie){
        return subscriptionPlan.electoralCategoriesId.length * props.configPurchase.priceElectoralCategorie;
    }
    return 0;
});

const totalPurchase = computed(() => {
    if(subscriptionPlan.id && !conditionalAccessPlan.value){
        const item = props.subscriptionPlans.filter(item => item.id == subscriptionPlan.id);
        if(item && item.length > 0){
            return item[0].price;
        }
    }else if(conditionalAccessPlan.value){
        return totalPurchaseDepartments.value + totalPurchaseCities.value + totalPurchaseCandidates.value + totalPurchaseElectoralCategories.value;
    }
    return 0;
});

const emit = defineEmits(['showViewAuth'])

const registerPurchase = () => {
    if(!confirm('¿Está seguro(a) de continuar con el pago?')){
        return false;
    }
    if(!user){
        toast({
            title: 'Debe iniciar sesión para poder continuar con tu compra.',
        });

        emit('showViewAuth',{value: 1})
        return false;
    }
    if(!subscriptionPlan.id){
        toast({
            title: 'Debe seleccionar un plan para poder continuar.',
            variant: 'destructive'
        });
        return false;
    }
    if(conditionalAccessPlan.value){
        if(!subscriptionPlan.years){
            toast({
                title: 'Debe asignar por lo menos un año electoral para poder continuar.',
                variant: 'destructive'
            });
            return false;
        }
        if((!subscriptionPlan.electoralCategoriesId || subscriptionPlan.electoralCategoriesId.length <= 0) &&
        (!subscriptionPlan.departmentsId || subscriptionPlan.departmentsId.length <= 0) &&
        (!subscriptionPlan.citiesId || subscriptionPlan.citiesId.length <= 0) &&
        (!subscriptionPlan.candidates || subscriptionPlan.candidates.length <= 0)){
            toast({
                title: 'Debe asignar categorías electorales, departamentos, municipios o candidatos a su plan para poder continuar.',
                variant: 'destructive'
            });
            return false;
        }
    }

    /*ENVIAR FORMULARIO DE REGISTRO DE COMPRA*/

    const form = useForm({
        years: subscriptionPlan.years,
        electoral_categories_id: subscriptionPlan.electoralCategoriesId,
        departments_id: subscriptionPlan.departmentsId,
        cities_id: subscriptionPlan.citiesId,
        candidates: subscriptionPlan.candidates,
        subscription_plan_id: subscriptionPlan.id,
    });

    form.post(route('register_purchase'), {
        preserveScroll: true,
        onError: (errors) => {
            let messageError = 'Ocurrió un error inesperado al procesar la transacción. Por favor, intente de nuevo.'
            if(errors.customError){
                messageError = errors.customError
            }
            toast({
                title: 'Error.',
                description: messageError,
                variant: 'destructive'
            });
        }
    });

    /************************************/
}

const changePlan = (plan) => {
    if(!props.readonly){
        subscriptionPlan.id = plan.id;
    }
}

defineExpose({
  subscriptionPlan,
  conditionalAccessPlan,
  totalPurchaseDepartments,
  totalPurchaseCities,
  totalPurchaseCandidates,
  totalPurchaseElectoralCategories,
  totalPurchase
})

</script>
<template>
<div class="">
    <div class="text-1xl font-bold mb-2 text-center" v-if="!props.readonly">
        Planes disponibles
    </div>
    <div class="mb-4 grid place-items-center gap-3 md:grid-cols-2">
        <div v-for="plan in subscriptionPlans" class="w-full md:max-w-[480px] h-full" @click="changePlan(plan)">
            <Card class="cursor-pointer shadow-xl hover:shadow-2xl h-full dark:bg-black dark:text-white border-black rounded-xl" :class="[plan.id == subscriptionPlan.id ? 'border-[3px] border-black border-yellow-500' : 'opacity-85']" :title="'Seleccionar ' + plan.name">
                <CardHeader class="pb-2">
                    <CardTitle class="text-center font-bold">
                        <Crown size="25" class="ml-1" :class="[plan.id == subscriptionPlan.id ? 'text-yellow-500' : '']" v-if="plan.access_type == 'total_access'"/>
                        <Boxes size="25" class="ml-1" :class="[plan.id == subscriptionPlan.id ? 'text-yellow-500' : '']" v-if="plan.access_type == 'conditional'"/>
                        <div class="text-[25px] mb-4">
                             {{ plan.name }}
                        </div>
                    </CardTitle>
                </CardHeader>
                <CardContent class=" text-center">
                    <div class="text-[13px] mb-4">
                        {{ plan.description }}
                    </div>
                    <div class="text-3xl font-bold">
                        <div v-if="plan.access_type == 'total_access'"> 
                            ${{ new Intl.NumberFormat('es-CO').format(plan.price) }} 
                        </div>
                        <div v-else>
                            <div>${{ conditionalAccessPlan ? new Intl.NumberFormat('es-CO').format(totalPurchase) : 0 }}</div>
                            <span class="text-[10px]">* El precio se calcula de acuerdo a tu elección.</span>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
    <div class="grid auto-rows-min gap-3 md:grid-cols-2 mb-2" v-if="!props.isPurchase">
        <div>
            <Label for="">Fecha de inicio</Label>
            <Popover :disabled="props.readonly">
                <PopoverTrigger as-child>
                    <Button
                        variant="outline"
                        :class="cn(
                        'w-full justify-start text-left font-normal',
                        !subscriptionPlan.startDate && 'text-muted-foreground',
                        )"
                    >
                        <CalendarIcon class="mr-2 h-4 w-4" />
                        {{subscriptionPlan.startDate ? df.format(subscriptionPlan.startDate.toDate(getLocalTimeZone())) : "Sin fecha de inicio" }}
                    </Button>
                </PopoverTrigger>
                <PopoverContent class="w-auto p-0">
                    <Calendar v-model="subscriptionPlan.startDate" initial-focus :is-date-unavailable="isDateUnavailable" :disabled="props.readonly"/>
                </PopoverContent>
            </Popover>
        </div>
        <div>
            <Label for="">Fecha de expiración</Label>
            <Popover :disabled="props.readonly">
                <PopoverTrigger as-child>
                    <Button
                        variant="outline"
                        :class="cn(
                        'w-full justify-start text-left font-normal',
                        !subscriptionPlan.expirationDate && 'text-muted-foreground',
                        )"
                    >
                        <CalendarIcon class="mr-2 h-4 w-4" />
                        {{subscriptionPlan.expirationDate ? df.format(subscriptionPlan.expirationDate.toDate(getLocalTimeZone())) : "Sin fecha de expiración" }}
                    </Button>
                </PopoverTrigger>
                <PopoverContent class="w-auto p-0">
                    <Calendar v-model="subscriptionPlan.expirationDate" initial-focus :is-date-unavailable="isDateUnavailable" :disabled="props.readonly"/>
                </PopoverContent>
            </Popover>
        </div>
    </div>
    <div v-if="subscriptionPlan.id && conditionalAccessPlan">
        <Separator label="Configuración del plan" class="mt-5 mb-4" />
        <div class="grid auto-rows-min gap-3 md:grid-cols-2 lg:grid-cols-2 xl:grid-cols-4 mb-2">
            <div class="">
                <Label for="">Años electorales</Label>
                <Select v-model="subscriptionPlan.years" multiple :disabled="props.readonly">
                    <SelectTrigger>
                        <SelectValue placeholder="Selecciona uno o mas años" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectGroup>
                            <SelectItem v-for="config in configHistoryElectoral" :key="config.year" :value="config.year">
                                {{ config.year }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
            </div>
            <div :class="{'col-span-2': props.readonly}">
                <Label for="">Categorías electorales</Label>
                <Select v-model="subscriptionPlan.electoralCategoriesId" multiple :disabled="props.readonly">
                    <SelectTrigger>
                        <SelectValue placeholder="Selecciona una o mas categorías electorales" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectGroup>
                            <SelectItem v-for="electoralCategorie in electoralCategories" :key="electoralCategorie.id" :value="electoralCategorie.id">
                                {{ electoralCategorie.name }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
            </div>
            <div class="" v-if="!props.readonly">
                <Label for="">Departamentos</Label>
                <Select v-model="subscriptionPlan.departmentsId" multiple :disabled="props.readonly">
                    <SelectTrigger>
                        <SelectValue placeholder="Selecciona uno o mas departamentos" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectGroup>
                            <SelectItem v-for="department in departments" :key="department.department_id" :value="department.department_id">
                                {{ department.department_name }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
            </div>
            <div class="" v-if="!props.readonly">
                <Label for="">Municipios</Label>
                <Select v-model="subscriptionPlan.citiesId" multiple :disabled="props.readonly">
                    <SelectTrigger>
                        <SelectValue placeholder="Selecciona uno o mas municipios" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectGroup>
                            <SelectItem v-for="city in cities" :key="city.city_id" :value="city.city_id">
                                {{ city.department_name }} - {{ city.city_name }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
            </div>
        </div>
        <div class="w-full">
            <div class="grid auto-rows-min gap-3 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 mb-2" v-if="!props.readonly">
                <div class="lg:col-span-1">
                    <Label for="">Buscar candidato por nombre</Label>
                    <div class="relative items-center">
                        <Input
                            placeholder="Mínimo 3 letras..."
                            class="w-full pl-10"
                            v-model="searchCandidate"
                            @keyup.prevent.enter="searchCandidates"
                        />
                        <span class="absolute start-0 inset-y-0 flex items-center justify-center px-2 cursor-pointer" @click.prevent="searchCandidates">
                            <Search class="size-6 text-muted-foreground" />
                        </span>
                    </div>
                </div>
                <div class="lg:col-span-2">
                    <Label for="">Partidos electorales</Label>
                    <Select v-model="subscriptionPlan.electoralParties">
                        <SelectTrigger>
                            <SelectValue placeholder="Selecciona un partido electoral" />
                        </SelectTrigger>
                        <SelectContent>
                        <SelectGroup>
                            <SelectItem v-for="electoralParty in electoralParties" :key="electoralParty.electoral_party_code" :value="electoralParty.electoral_party_code">
                                {{ electoralParty.electoral_party_code }} - {{ electoralParty.electoral_party_name }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                    </Select>
                </div>
            </div>
            <div v-if="!props.readonly && candidates && candidates.length > 0">
                <Card class="p-4">
                    <p class="mb-0 text-2xl flex"><UserRoundSearch class="mr-2"/> Listado de candidatos</p>
                    <DataTable v-model:selection="subscriptionPlan.candidates" :value="candidates" scrollable scrollHeight="400px" tableStyle="min-width: 50rem" size="small" dataKey="candidate_code" v-model:filters="filtersTableCandidates" :globalFilterFields="['candidate_name']" showGridlines>
                        <template #header>
                            <div class="flex justify-end">
                                <IconField>
                                    <InputIcon>
                                        <i class="pi pi-search" />
                                    </InputIcon>
                                    <InputText v-model="filtersTableCandidates['global'].value" placeholder="Buscar candidatos..." />
                                </IconField>
                            </div>
                        </template>
                        <template #empty>No se encontraron candidatos.</template>
                        <template #loading>Cargando candidatos...</template>
                        <Column selectionMode="multiple" headerStyle="width: 3rem"></Column>
                        <Column field="candidate_name" header="Nombre candidato"></Column>
                    </DataTable>
                </Card>
            </div>
            <Separator class="mt-7" label="Características del plan"/>
            <div v-if="subscriptionPlan.electoralCategoriesId && subscriptionPlan.electoralCategoriesId.length > 0">
                <div class="grid auto-rows-min gap-3 mt-7" :class="[props.isPurchase ? 'md:grid-cols-3': 'md:grid-cols-1']">
                    <div class="col-span-2">
                        <h3 class="mb-2">Categorías electorales asignadas:</h3>
                        <Badge v-for="(electoralCategorie, index) in subscriptionPlan.electoralCategoriesId" :key="index" class="cursor-pointer mr-2">
                            {{ electoralCategories && electoralCategories.length > 0 ? electoralCategories.filter(item => item.id == electoralCategorie)[0].name : '' }}
                            <CircleX size="12" class="ml-1" @click="removeElectoralCategorie(index)" v-if="!props.readonly"/>
                        </Badge>
                    </div>
                    <div v-if="props.isPurchase && configPurchase.priceElectoralCategorie">
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-center space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium opacity-50">
                                    Total categorías electorales
                                </CardTitle>
                            </CardHeader>
                            <CardContent class="flex flex-row items-center justify-center">
                                <div class="text-2xl font-bold">
                                    ${{ new Intl.NumberFormat('es-CO').format(totalPurchaseElectoralCategories) }}
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>
                <Separator class="mt-3 mb-3"/>
            </div>
            <div v-if="subscriptionPlan.departmentsId && subscriptionPlan.departmentsId.length > 0">
                <div class="grid auto-rows-min gap-3" :class="[props.isPurchase ? 'md:grid-cols-3': 'md:grid-cols-1']" >
                    <div class="col-span-2">
                        <h3 class="mb-2">Departamentos asignados:</h3>
                        <Badge v-for="(department, index) in subscriptionPlan.departmentsId" :key="index" class="cursor-pointer mr-2">
                            {{ departments && departments.length > 0 ? departments.filter(item => item.department_id == department)[0].department_name : '' }}
                            <CircleX size="12" class="ml-1" @click="removeDepartment(index)" v-if="!props.readonly"/>
                        </Badge>
                    </div>
                    <div v-if="props.isPurchase && configPurchase.priceDepartment">
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-center space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium opacity-50">
                                    Total departamentos
                                </CardTitle>
                            </CardHeader>
                            <CardContent class="flex flex-row items-center justify-center">
                                <div class="text-2xl font-bold">
                                    ${{ new Intl.NumberFormat('es-CO').format(totalPurchaseDepartments) }}
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>
                <Separator class="mt-3 mb-3"/>
            </div>
            <div v-if="subscriptionPlan.citiesId && subscriptionPlan.citiesId.length > 0">
                <div class="grid auto-rows-min gap-3" :class="[props.isPurchase ? 'md:grid-cols-3': 'md:grid-cols-1']">
                    <div class="col-span-2">
                        <h3 class="mb-2">Municipios asignados:</h3>
                        <Badge  v-for="(city, index) in subscriptionPlan.citiesId" :key="index" class="cursor-pointer mr-2">
                            {{ cities && cities.length > 0 ? cities.filter(item => item.city_id == city)[0].department_name : '' }} - {{ cities && cities.length > 0 ? cities.filter(item => item.city_id == city)[0].city_name : '' }}
                            <CircleX size="12" class="ml-1" @click="removeCity(index)" v-if="!props.readonly"/>
                        </Badge>
                    </div>
                    <div v-if="props.isPurchase && configPurchase.priceCity">
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-center space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium opacity-50">
                                    Total ciudades
                                </CardTitle>
                            </CardHeader>
                            <CardContent class="flex flex-row items-center justify-center">
                                <div class="text-2xl font-bold">
                                    ${{ new Intl.NumberFormat('es-CO').format(totalPurchaseCities) }}
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>
                <Separator class="mt-3 mb-3"/>
            </div>
            <div v-if="subscriptionPlan.candidates && subscriptionPlan.candidates.length > 0">
                <div class="grid auto-rows-min gap-3" :class="[props.isPurchase ? 'md:grid-cols-3': 'md:grid-cols-1']">
                    <div class="col-span-2">
                        <h3 class="mb-2">Candidatos asignados:</h3>
                        <Badge  v-for="(candidate, index) in subscriptionPlan.candidates" :key="index" class="cursor-pointer mr-2">
                                {{candidate.candidate_name}}
                            <CircleX size="12" class="ml-1" @click="removeCandidate(candidate,index)" v-if="!props.readonly"/>
                        </Badge>
                    </div>
                    <div v-if="props.isPurchase && configPurchase.priceCandidate">
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-center space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium opacity-50">
                                    Total candidatos
                                </CardTitle>
                            </CardHeader>
                            <CardContent class="flex flex-row items-center justify-center">
                                <div class="text-2xl font-bold">
                                    ${{ new Intl.NumberFormat('es-CO').format(totalPurchaseCandidates) }}
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>
                <Separator class="mt-3 mb-3"/>
            </div>
        </div>
    </div>
    <div v-if="props.isPurchase" class="">
        <div class="w-full">
            <Card class="">
                <CardHeader class="flex flex-row items-center justify-end pb-2">
                    <CardTitle class="text-sm font-medium opacity-50">
                        Total a pagar
                    </CardTitle>
                </CardHeader>
                <CardContent class="flex flex-row items-center justify-end">
                    <div class="text-3xl font-bold">
                        ${{ new Intl.NumberFormat('es-CO').format(totalPurchase) }}
                    </div>
                </CardContent>
            </Card>
        </div>
        <div v-if="props.isPurchase" class="mt-3 text-end">
            <p class="text-[12px] mb-2 opacity-50">* Verifica la elección de tu plan antes de continuar con el pago.</p>
            <Button :disabled="totalPurchase <= 0" type="button" @click.prevent="registerPurchase" class="text-[19px]" title="Continuar con el pago">
                <ShoppingCart size="10" class="ml-1"/> Continuar con el pago
            </Button>
        </div>
    </div>
</div>
</template>
<style scoped>

</style>