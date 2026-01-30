<script setup lang="ts">
import GuestLayout from '@/layouts/GuestLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Ellipsis, ChevronLeft, ChevronRight, ChevronsRight, ChevronsLeft } from 'lucide-vue-next'
import { ref } from 'vue';
import SubscriptionPlan from '@/app/components/SubscriptionPlan.vue'
import { type SharedData, type User } from '@/types';
import eventBus from '@/eventBus'
import Map from '@app/components/Map.vue';

const page = usePage<SharedData>();
const user = page.props.auth.user as User;

const props = defineProps([
    'users',
    'filters',
    'configHistoryElectoral',
    'electoralCategories',
    'subscriptionPlans',
])

const showViewAuth = (params) => {
    eventBus.emit('showViewAuthFromChild', params)
}

</script>
<template>
    <Head title="Bienvenido(a)" />
    <GuestLayout>
        <template #default>
            <div class="grid auto-rows-min gap-3 lg:grid-cols-2 mb-2">
                <div>
                    
                </div>
                <div class="h-full overflow-x-hidden p-6 mx-6 align-content-center">
                    
                </div>
            </div>
            <div class="px-4 py-6">
                <SubscriptionPlan
                    ref="SubscriptionPlanRef"
                    :configHistoryElectoral="props.configHistoryElectoral"
                    :electoralCategories="props.electoralCategories"
                    :subscriptionPlans="props.subscriptionPlans"
                    :isPurchase="true"
                    :configPurchase="page.props.configPurchase"
                    @show-view-auth="showViewAuth"
                />
            </div>
        </template>
    </GuestLayout>
</template>