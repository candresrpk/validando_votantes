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
import PaginationTable from '@app/components/PaginationTable.vue';
import {
  Table,
  TableHeader,
  TableRow,
  TableHead,
  TableBody,
  TableCell
} from '@/components/ui/table';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuSeparator,
  DropdownMenuShortcut,
  DropdownMenuSub,
  DropdownMenuSubContent,
  DropdownMenuSubTrigger,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Ellipsis, ChevronLeft, ChevronRight, ChevronsRight, ChevronsLeft, SquareArrowOutUpRight } from 'lucide-vue-next'
import { Badge } from '@/components/ui/badge'

const props = defineProps([
    'transactions',
]);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Historial de compras',
        href: '/settings/purchase_history',
    },
];

const page = usePage<SharedData>();
const user = page.props.auth.user as User;

</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Historial de compras" />
        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <HeadingSmall title="Historial de compras de planes de suscripción" description="Visualiza todas las transacciones de compra de planes de suscripción" />
                <div class="space-y-4">
                    <div class="flex justify-end sm:flex-row flex-col gap-2">
                        <Button class="order-first sm:order-last">
                            <Link :href="route('purchase')">
                                Nueva compra
                            </Link>
                        </Button>
                    </div>
                    <div class="rounded-md border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>
                                        ID
                                    </TableHead>
                                    <TableHead>
                                        Valor
                                    </TableHead>
                                    <TableHead>
                                        Link de pago
                                    </TableHead>
                                    <TableHead>
                                        Estado de pago
                                    </TableHead>
                                    <TableHead>
                                        Plan
                                    </TableHead>
                                    <TableHead>
                                        Fecha creación
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <template v-if="transactions.total">
                                    <TableRow
                                        v-for="transaction in transactions.data"
                                        :key="transaction.id"
                                    >
                                        <TableCell>
                                            {{ transaction.id }}
                                        </TableCell>
                                        <TableCell>
                                            <span class="font-bold">${{ new Intl.NumberFormat('es-CO').format(transaction.payment_total) }}</span>
                                        </TableCell>
                                        <TableCell>
                                            <Button variant="link" title="Ir al link de pago" class="font-bold hover:opacity-85">
                                                <a class="flex items-center underline" :href="transaction.link_payment" target="_blank"> 
                                                    Pagar <SquareArrowOutUpRight class="ml-1"/>
                                                </a>
                                            </Button>
                                        </TableCell>
                                        <TableCell>
                                            <Badge v-if="transaction.payment_status <= 0" variant="secondary" class="bg-yellow-500">
                                                Pago pendiente
                                            </Badge>
                                            <Badge v-if="transaction.payment_status == 1" class="bg-green-600">
                                                Pago aprobado
                                            </Badge>
                                            <Badge v-if="transaction.payment_status == 2" variant="destructive">
                                                Pago rechazado
                                            </Badge>
                                        </TableCell>
                                        <TableCell>
                                            <span class="font-bold">
                                                {{ transaction.plan_name }}
                                            </span>
                                        </TableCell>
                                        <TableCell>
                                            <span class="font-bold">
                                                {{ transaction.created_at }}
                                            </span>
                                            <br>
                                            <span>{{ transaction.created_at_formatted }}</span>
                                        </TableCell>
                                    </TableRow>
                                </template>
                                <TableRow v-else>
                                    <TableCell
                                        colspan="3"
                                        class="h-24 text-center"
                                    >
                                        No hay usuarios para mostrar.
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                    <PaginationTable :pagination="transactions" />
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
