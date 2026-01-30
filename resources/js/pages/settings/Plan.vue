<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem, type SharedData, type User } from '@/types';
import { Separator } from '@/components/ui/separator';
import SubscriptionPlan from '@app/components/SubscriptionPlan.vue'
import { ref } from 'vue'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import { AlertCircle } from 'lucide-vue-next'

const props = defineProps([
    'configHistoryElectoral',
    'electoralCategories',
    'subscriptionPlans',
]);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Plan asociado',
        href: '/settings/plan',
    },
];

const page = usePage<SharedData>();
const user = page.props.auth.user as User;

const SubscriptionPlanRef = ref(null)

</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Plan asociado" />
        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <HeadingSmall title="Información de tu plan asociado" description="Visualiza todas la información a la que tienes acceso" />
                <div v-if="user.plan && user.plan.length > 0">
                    <div v-if="(user.plan[0].pivot.start_date && new Date() < new Date(user.plan[0].pivot.start_date)) || (user.plan[0].pivot.expiration_date && new Date() > new Date(user.plan[0].pivot.expiration_date))" class="mb-4">
                        <Alert variant="destructive">
                            <AlertCircle class="w-4 h-4" />
                            <AlertTitle>Upps!</AlertTitle>
                            <AlertDescription>
                                No cuentas con plan activo en este momento.
                            </AlertDescription>
                        </Alert>
                    </div>
                    <div class="text-end mb-3">
                        <Button class="" title="Comprar un nuevo plan" as-child>
                            <Link :href="route('purchase')">
                                Cambiar plan
                            </Link>
                        </Button>
                    </div>
                    <SubscriptionPlan
                        ref="SubscriptionPlanRef"
                        :suscriptionPlanId="user.plan[0].id"
                        :configHistoryElectoral="props.configHistoryElectoral"
                        :electoralCategories="props.electoralCategories"
                        :subscriptionPlans="props.subscriptionPlans"
                        :startDate="user.plan[0].pivot.start_date"
                        :expirationDate="user.plan[0].pivot.expiration_date"
                        :years="user.plan[0].pivot.years"
                        :electoralCategoriesId="user.plan[0].pivot.electoral_categories_id"
                        :departmentsId="user.plan[0].pivot.departments_id"
                        :citiesId="user.plan[0].pivot.cities_id"
                        :candidates="user.plan[0].pivot.candidates"
                        :readonly="true"
                    />
                </div>
                <div v-else>
                    <Alert variant="destructive">
                        <AlertCircle class="w-4 h-4" />
                        <AlertTitle>No tienes plan asignado</AlertTitle>
                        <AlertDescription>
                            Para mas información contacta con el administrador del sistema.
                        </AlertDescription>
                    </Alert>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
