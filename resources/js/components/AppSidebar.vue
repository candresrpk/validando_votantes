<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem
} from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    Folder,
    LayoutGrid,
    User,
    Database,
    ChartNoAxesCombined,
    ContactRound,
    TrendingUpDown,
    UserPlus,
    Handshake,
    Shield,
    BookUser,
    Zap,
    House,
    PackageCheck,
    Map
} from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

const page = usePage<SharedData>();
const user = page.props.auth.user as User;

const mainNavItems: [] = [
    {
        title: '',
        hasSeparator: false,
        items: [
            {
                title: 'Inicio',
                url: '/dashboard',
                icon: House,
            },
        ]
    },
    {
        title: 'PRECAMPAÑA',
        hasSeparator: true,
        permissions: ['history_electoral','stadistics_electoral','electoral_comparison','potential_contact','allies.my'],
        items: [
            {
                title: 'Histórico electoral',
                url: '/history_electoral',
                icon: Database,
                permission: 'history_electoral'
            },
            {
                title : 'Análisis Electoral',
                icon: ChartNoAxesCombined,
                items: [
                    {
                        title: 'Estadísticas electorales',
                        url: '/stadistics_electoral',
                        permission: 'stadistics_electoral'
                    },
                    {
                        title: 'Comparativa electoral',
                        url: '/electoral_comparison',
                        permission: 'electoral_comparison'
                    }
                ]
            },
            {
                title: 'Contactos potenciales',
                url: '/potential_contact',
                icon: ContactRound,
                permission: 'potential_contact'
            },
            {
                title: 'Aliados',
                icon: Handshake,
                items: [
                    {
                        title: 'Mis aliados',
                        url: '/allies',
                        permission: 'allies.my'
                    },
                ]
            },
        ]
    },
    {
        title: 'CAMPAÑA',
        hasSeparator: true,
        permissions: ['dynamizers.index','leaders.index','friends.index','day_electoral'],
        items: [
            {
                title: 'Mapa de votantes',
                url: '/voters/map',
                icon: Map,
                permission: 'voters.map'
            },
            {
                title: 'Dinamizadores',
                url: '/dynamizers',
                icon: Zap,
                permission: 'dynamizers.index'
            },
            {
                title: 'Líderes',
                url: '/leaders',
                icon: Shield,
                permission: 'leaders.index'
            },
            {
                title: 'Amigos',
                url: '/friends',
                icon: BookUser,
                permission: 'friends.index'
            },
            {
                title: 'Día Electoral',
                url: '/day_electoral',
                icon: PackageCheck,
                permission: 'day_electoral'
            },
        ]
    },
    {
        title: 'ADMINISTRACIÓN',
        hasSeparator: true,
        permissions: ['users.index','roles.index','permissions.index'],
        items: [
            {
                title : 'Administración',
                icon: User,
                items: [
                    {
                        title: 'Usuarios',
                        url: '/admin/users',
                        permission: 'users.index'
                    },
                    {
                        title: 'Roles',
                        url: '/admin/roles',
                        permission: 'roles.index'
                    },
                    {
                        title: 'Permisos',
                        url: '/admin/permissions',
                        permission: 'permissions.index'
                    }
                ]
            },
        ]
    },
    {
        title: 'COMPRAR',
        hasSeparator: true,
        items: [
            {
                title: 'Comprar',
                url: '/comprar',
                icon: UserPlus,
            },
        ]
    },
];

const footerNavItems: NavItem[] = [];

import { useSidebar } from "@/components/ui/sidebar";

const {
  state,
  open,
  setOpen,
  openMobile,
  setOpenMobile,
  isMobile,
  toggleSidebar,
} = useSidebar()
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent v-if="page.props.auth.user">
            <NavMain :items="mainNavItems" :is-collapsed="(isMobile) ? !openMobile : !open"/>
        </SidebarContent>

        <SidebarFooter v-if="page.props.auth.user">
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
