<script setup lang="ts">
import { Head, useForm, router,usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { type SharedData } from '@/types';
import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import {
  Tabs,
  TabsContent,
  TabsList,
  TabsTrigger,
} from '@/components/ui/tabs'
import { Separator } from '@/components/ui/separator';
import { ref, watch, computed } from 'vue'
import { useToast } from '@/components/ui/toast/use-toast'
import SubscriptionPlan from '@app/components/SubscriptionPlan.vue'
import { Search } from 'lucide-vue-next'
const { toast } = useToast()

const page = usePage<SharedData>();

const props = defineProps([
    'roles',
    'user',
    'candidates',
    'configHistoryElectoral',
    'electoralCategories',
    'subscriptionPlans'
])

const breadcrumbs = [
    {
        title: 'Usuarios',
        href: '/admin/users'
    },
    {
        title: 'Editar',
        href: 'edit'
    }
]

const searchCandidate = ref(null);
const SubscriptionPlanRef = ref(null)
const labelSelectCandidates = ref("Asociar candidato");

const getStartDate = computed(() => {
    if(SubscriptionPlanRef.value && SubscriptionPlanRef.value.subscriptionPlan.startDate){
        const startDate = SubscriptionPlanRef.value.subscriptionPlan.startDate;
        return startDate.year + '-' + startDate.month + '-' + startDate.day;
    }
    return (props.user.plan && props.user.plan.length > 0) ? props.user.plan[0].pivot.start_date : null;
});

const getExpirationDate = computed(() => {
    if(SubscriptionPlanRef.value && SubscriptionPlanRef.value.subscriptionPlan.expirationDate){
        const expirationDate = SubscriptionPlanRef.value.subscriptionPlan.expirationDate;
        return expirationDate.year + '-' + expirationDate.month + '-' + expirationDate.day;
    }
    return (props.user.plan && props.user.plan.length > 0) ? props.user.plan[0].pivot.expiration_date : null;
});

const getPlanId = computed(() => {
    if(SubscriptionPlanRef.value && SubscriptionPlanRef.value.subscriptionPlan.id){
        return SubscriptionPlanRef.value.subscriptionPlan.id;
    }
    return (props.user.plan && props.user.plan.length > 0) ? props.user.plan[0].id : null;
});

const getYears = computed(() => {
    if(SubscriptionPlanRef.value && SubscriptionPlanRef.value.subscriptionPlan.years){
        return SubscriptionPlanRef.value.subscriptionPlan.years;
    }
    return (props.user.plan && props.user.plan.length > 0) ? props.user.plan[0].pivot.years : null;
});

const getElectoralCategoriesId = computed(() => {
    if(SubscriptionPlanRef.value && SubscriptionPlanRef.value.subscriptionPlan.electoralCategoriesId){
        return SubscriptionPlanRef.value.subscriptionPlan.electoralCategoriesId;
    }
    return (props.user.plan && props.user.plan.length > 0) ? props.user.plan[0].pivot.electoral_categories_id : null;
});

const getCandidates = computed(() => {
    if(SubscriptionPlanRef.value && SubscriptionPlanRef.value.subscriptionPlan.candidates){
        return SubscriptionPlanRef.value.subscriptionPlan.candidates;
    }
    return (props.user.plan && props.user.plan.length > 0) ? props.user.plan[0].pivot.candidates : null;
});

const getDepartments = computed(() => {
    if(SubscriptionPlanRef.value && SubscriptionPlanRef.value.subscriptionPlan.departmentsId){
        return SubscriptionPlanRef.value.subscriptionPlan.departmentsId;
    }
    return (props.user.plan && props.user.plan.length > 0) ? props.user.plan[0].pivot.departments_id : null;
});

const getCities = computed(() => {
    if(SubscriptionPlanRef.value && SubscriptionPlanRef.value.subscriptionPlan.citiesId){
        return SubscriptionPlanRef.value.subscriptionPlan.citiesId;
    }
    return (props.user.plan && props.user.plan.length > 0) ? props.user.plan[0].pivot.cities_id : null;
});

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    password: '',
    password_confirmation: '',
    role: props.user.roles.length ? props.user.roles[0].name : null,
    candidate_code: props.user.candidate_code,
    candidate_name: props.user.candidate_name,
    candidate_anio: props.user.candidate_anio,
    start_date: getStartDate,
    expiration_date: getExpirationDate,
    subscription_plan_id: getPlanId,
    years: getYears,
    electoral_categories_id: getElectoralCategoriesId,
    candidates: getCandidates,
    departments_id: getDepartments,
    cities_id: getCities
})

const setCandidateName = () => {
    if(form && form.candidate_code){
        const item = props.candidates.find((i) => i.candidate_code == form.candidate_code);
        if(item){
            form.candidate_name = item.candidate_name;
        }
    }
};

watch(
  () => form.candidate_code,
  (candidate_code) => {
    setCandidateName();
  }
)

const submit = () => {
    if(!form.subscription_plan_id){
        toast({
            title: 'Debe asociarle un plan al usuario.',
        });
        return false;
    }
    if(SubscriptionPlanRef.value.conditionalAccessPlan){
        if(!form.years){
            toast({
                title: 'Debe asociarle años electorales al plan asociado al usuario.',
            });
            return false;
        }
        if(!form.candidates && !form.departments_id && !form.cities_id){
            toast({
                title: 'Debe asignarle departamentos, municipios o candidatos al plan asociado al usuario.',
            });
            return false;
        }
        /*if(!form.start_date){
            toast({
                title: 'Debe asignarle una fecha de inicio al plan asociado al usuario.',
            });
            return false;
        }
        if(!form.expiration_date){
            toast({
                title: 'Debe asignarle una fecha de expiración al plan asociado al usuario.',
            });
            return false;
        }*/
    }
    form.put(route('admin.users.update',props.user.id));
}

const searchCandidates = () => {
    if(form.candidate_anio && searchCandidate.value && searchCandidate.value.length >= 3){
        router.post(route('admin.users.edit',props.user.id),{
            years: [form.candidate_anio],
            searchCandidate: searchCandidate.value
        });
    }else{
        toast({
            title: 'Debe seleccionar un año y la busqueda debe ser mínimo de 3 letras.',
        });
    }
}

</script>
<template>
    <Head title="Editar usuario" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="px-4 py-6">
            <Heading title="Editar usuario" />
            <form @submit.prevent="">
                <Tabs default-value="information" class="w-full" :unmountOnHide="false">
                    <TabsList class="grid w-full grid-cols-1 sm:grid-cols-3">
                        <TabsTrigger value="information">
                            Información básica
                        </TabsTrigger>
                        <TabsTrigger value="candidate">
                            Candidato asociado
                        </TabsTrigger>
                        <TabsTrigger value="plan">
                            Plan asociado
                        </TabsTrigger>
                    </TabsList>
                    <TabsContent value="information" class="p-3 pb-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <Label for="name">Nombre*</Label>
                                <Input
                                    id="name"
                                    type="text"
                                    class="mt-1 block w-full"
                                    autocomplete="name"
                                    placeholder="Nombre"
                                    v-model="form.name"
                                />
                                <InputError :message="form.errors.name" />
                            </div>
                            <div>
                                <Label for="email">Correo electrónico*</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    class="mt-1 block w-full"
                                    autocomplete="email"
                                    placeholder="Email"
                                    v-model="form.email"
                                />
                                <InputError :message="form.errors.email" />
                            </div>
                            <div>
                                <Label for="password">Contraseña*</Label>
                                <Input
                                    id="password"
                                    v-model="form.password"
                                    type="password"
                                    class="mt-1 block w-full"
                                    autocomplete="new-password"
                                    placeholder="Contraseña"
                                />
                                <InputError :message="form.errors.password" />
                            </div>
                            <div>
                                <Label for="confirm_password">Confirmar contraseña*</Label>
                                <Input
                                    id="confirm_password"
                                    type="password"
                                    class="mt-1 block w-full"
                                    autocomplete="confirm-password"
                                    placeholder="Contraseña"
                                    v-model="form.password_confirmation"
                                />
                            </div>
                            <div>
                                <Label for="current_password5">Rol*</Label>
                                <Select v-model="form.role" required="">
                                    <SelectTrigger>
                                        <SelectValue placeholder="Seleccionar un rol" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectGroup>
                                            <SelectItem v-for="role in roles" :key="role.id" :value="role.name">
                                                {{ role.name }}
                                            </SelectItem>
                                        </SelectGroup>
                                    </SelectContent>
                                </Select>
                                <InputError :message="form.errors.role" />
                            </div>
                        </div>
                    </TabsContent>
                    <TabsContent value="candidate" class="p-3 pb-4">
                        <div class="w-full">
                            <div v-if="props.user.candidate_anio">
                                <Label for="">Candidato actual asociado</Label>
                                <p class="text-[14px]">({{props.user.candidate_anio}}) {{props.user.candidate_name}}</p>
                            </div>
                            <Separator label="Cambiar candidato" class="mt-4 mb-4"/>
                            <div class="grid auto-rows-min gap-3 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 mb-2 mt-2">
                                <div class="">
                                    <Label for="">Año electoral</Label>
                                    <Select v-model="form.candidate_anio">
                                        <SelectTrigger>
                                            <SelectValue placeholder="Selecciona un año" />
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
                                <div class="lg:col-span-2">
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
                            </div>
                            <Label for="">{{ labelSelectCandidates }}</Label>
                            <Select v-model="form.candidate_code">
                                <SelectTrigger>
                                    <SelectValue placeholder="Selecciona un candidato" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem v-for="candidate in candidates" :key="candidate.candidate_code" :value="candidate.candidate_code">
                                            {{ candidate.candidate_name }}
                                        </SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                        </div>
                    </TabsContent>
                    <TabsContent value="plan" class="p-3 pb-4">
                        <SubscriptionPlan
                            ref="SubscriptionPlanRef"
                            :configHistoryElectoral="props.configHistoryElectoral"
                            :electoralCategories="props.electoralCategories"
                            :subscriptionPlans="props.subscriptionPlans"
                            :startDate="form.start_date"
                            :expirationDate="form.expiration_date"
                            :suscriptionPlanId="form.subscription_plan_id"
                            :years="form.years"
                            :electoralCategoriesId="form.electoral_categories_id"
                            :departmentsId="form.departments_id"
                            :citiesId="form.cities_id"
                            :candidates="form.candidates"
                            :configPurchase="page.props.configPurchase"
                        />
                    </TabsContent>
                </Tabs>
                <Separator />
                <div class="mt-4">
                    <Button :disabled="form.processing" type="button" @click.prevent="submit">Editar usuario</Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>