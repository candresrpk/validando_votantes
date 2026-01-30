<script setup>
import { usePage, Link } from '@inertiajs/vue3'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import {
  Sheet,
  SheetClose,
  SheetContent,
  SheetDescription,
  SheetFooter,
  SheetHeader,
  SheetTitle,
  SheetTrigger,
} from '@/components/ui/sheet'
import Login from '../pages/auth/Login.vue'
import Register from '../pages/auth/Register.vue'
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuGroup,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuPortal,
  DropdownMenuSeparator,
  DropdownMenuShortcut,
  DropdownMenuSub,
  DropdownMenuSubContent,
  DropdownMenuSubTrigger,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { User, LayoutDashboard, LogOut } from 'lucide-vue-next';
import eventBus from '@/eventBus'

const { props } = usePage()
const user = computed(() => usePage().props.auth?.user)

const valueViewAuth = ref(1)
const openShowAuth = ref(false)

const changeViewAuth = (params) => {
  valueViewAuth.value = params.value
}

const showViewAuthParent = (params) => {
  openShowAuth.value = true
  valueViewAuth.value = params.value
}

onMounted(() => {
  eventBus.on('showViewAuthFromChild', showViewAuthParent)
})

onBeforeUnmount(() => {
  eventBus.off('showViewAuthFromChild', showViewAuthParent)
})

</script>

<template>
  <div class="min-h-screen flex flex-col">
    <!-- Header -->
    <header class=" shadow">
      <div class="max-w-9xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center h-16">
        <Link href="/" class="text-xl font-bold text-gray-800">VData pro</Link>
        <nav class="space-x-4">
          <Link href="/" class="text-gray-600 hover:text-black">Inicio</Link>
          <Link href="/about" class="text-gray-600 hover:text-black">Acerca</Link>
          <Link href="/contact" class="text-gray-600 hover:text-black">Contacto</Link>
          <template v-if="user">
            <DropdownMenu>
              <DropdownMenuTrigger as-child>
                <Button variant="outline" class="bg-black text-white" title="Ir a mi cuenta">
                  <User /> Mi cuenta
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent class="w-56">
                <DropdownMenuLabel>Mis opciones</DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuGroup>
                  <DropdownMenuItem>
                    <Link :href="route('dashboard')" class="w-full flex items-center" title="Ingresar al sistema">
                      <LayoutDashboard size="16" class="mr-1"/> Dashboard
                    </Link>
                  </DropdownMenuItem>
                  <DropdownMenuItem>
                    <Link :href="route('profile.edit')" class="w-full flex items-center" title="Ir a mi perfil">
                      <User size="16" class="mr-1"/> Perfil
                    </Link>
                  </DropdownMenuItem>
                </DropdownMenuGroup>
                <DropdownMenuSeparator />
                <DropdownMenuItem>
                  <Link :href="route('logout')" method="post" class="w-full flex items-center" title="Cerrar sesión">
                    <LogOut size="16" class="mr-1"/> Salir
                  </Link>
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </template>
          <template v-else>
            <Sheet v-model:open="openShowAuth">
              <SheetTrigger as-child>
                <Button variant="outline" class="bg-black text-white">
                  Acceder
                </Button>
              </SheetTrigger>
              <SheetContent class="overflow-y-scroll">
                <div class="">
                  <template v-if="valueViewAuth == 1">
                    <Login :fromPagePurchase="true" @change-view-auth="changeViewAuth"/>
                  </template>
                  <template v-else>
                    <Register :fromPagePurchase="true" @change-view-auth="changeViewAuth"/>
                  </template>
                </div>
              </SheetContent>
            </Sheet>
          </template>
        </nav>
      </div>
    </header>

    <!-- Contenido -->
    <main class="flex-1 py-10">
      <div class="w-full mx-auto px-4 sm:px-6 lg:px-8">
        <slot>
        </slot>
      </div>
    </main>

    <!-- Footer -->
    <footer class=" border-t py-6 mt-auto">
      <div class="max-w-7xl mx-auto px-4 text-center text-sm text-gray-500">
        © {{ new Date().getFullYear() }} VData pro. Todos los derechos reservados.
      </div>
    </footer>
  </div>
</template>
