<script setup lang="ts">
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubItem,
    SidebarMenuSubButton
} from '@/components/ui/sidebar';
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { ChevronRight, type LucideIcon } from 'lucide-vue-next'
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import {
  Popover,
  PopoverTrigger,
  PopoverContent,
} from '@/components/ui/popover'
import { useAuthorization } from '@app/composables/useAuthorization'
const { hasPermission } = useAuthorization();
import { ref } from "vue"
import { Separator } from '@/components/ui/separator'

defineProps<{
    items: NavItem[];
    isCollapsed: Boolean;
}>();

const page = usePage();

const activePopover = ref(null)
let closeTimeout = null

function showPopover(title) {
  clearTimeout(closeTimeout)
  activePopover.value = title
}

function delayedHidePopover() {
  closeTimeout = setTimeout(() => {
    activePopover.value = null
  }, 150) // puedes ajustar el delay
}

</script>
<template>
<SidebarGroup class="px-2 py-0">
  <SidebarGroupLabel></SidebarGroupLabel>
  <SidebarMenu>
    <template v-for="(itemMain,keyMain) in items" :key="itemMain.title">
      <template v-if="!isCollapsed && (!itemMain.permissions || itemMain.permissions.some(p => hasPermission(p)))">
        <div>
          <span v-if="itemMain.title" class="text-[12px] font-medium text-gray-500">{{ itemMain.title }}</span>
        </div>
      </template>
      <template v-for="item in itemMain.items" :key="item.title">
        <template v-if="item.items">
          <!-- Mostrar solo si hay permisos -->
          <template v-if="item.items.some(x => hasPermission(x.permission))">
              
            <!-- Si el sidebar está colapsado, usar Popover -->
            <template v-if="isCollapsed">
              <SidebarMenuItem>
                <Popover :open="activePopover == item.title">
                  <PopoverTrigger 
                      as-child
                      @mouseenter="showPopover(item.title)"
                      @mouseleave="delayedHidePopover"
                  >
                    <SidebarMenuButton :tooltip="item.id" class="flex justify-center">
                      <component :is="item.icon" v-if="item.icon" class="!w-[30px] !h-[30px]"/>
                    </SidebarMenuButton>
                  </PopoverTrigger>
                  <PopoverContent side="right" class="w-[250px] p-3" @mouseenter="showPopover(item.title)" @mouseleave="delayedHidePopover">
                    <p class="font-medium mb-2">{{ item.title }}</p>
                    <SidebarMenuSub class="ps-0">
                      <SidebarMenuSubItem
                        v-for="subItem in item.items"
                        :key="subItem.title"
                      >
                        <SidebarMenuSubButton
                          as-child
                          :is-active="page.url.search(subItem.url) >= 0"
                          v-if="hasPermission(subItem.permission)"
                          class="ps-2"
                        >
                          <Link :href="subItem.url">
                            <span>{{ subItem.title }}</span>
                          </Link>
                        </SidebarMenuSubButton>
                      </SidebarMenuSubItem>
                    </SidebarMenuSub>
                  </PopoverContent>
                </Popover>
              </SidebarMenuItem>
            </template>

            <!-- Si el sidebar está expandido, usar Collapsible -->
            <template v-else>
              <Collapsible
                as-child
                class="group/collapsible"
                :default-open="item.items.some(item => page.url.search(item.url) >= 0)"
              >
                <SidebarMenuItem>
                  <CollapsibleTrigger as-child>
                    <SidebarMenuButton :tooltip="item.title">
                      <component :is="item.icon" v-if="item.icon" class="!w-[30px] !h-[30px]"/>
                      <span>{{ item.title }}</span>
                      <ChevronRight
                        class="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90"
                      />
                    </SidebarMenuButton>
                  </CollapsibleTrigger>
                  <CollapsibleContent>
                    <SidebarMenuSub>
                      <SidebarMenuSubItem
                        v-for="subItem in item.items"
                        :key="subItem.title"
                      >
                        <SidebarMenuSubButton
                          as-child
                          :is-active="page.url.search(subItem.url) >= 0"
                          v-if="hasPermission(subItem.permission)"
                        >
                          <Link :href="subItem.url">
                            <span>{{ subItem.title }}</span>
                          </Link>
                        </SidebarMenuSubButton>
                      </SidebarMenuSubItem>
                    </SidebarMenuSub>
                  </CollapsibleContent>
                </SidebarMenuItem>
              </Collapsible>
            </template>

          </template>
        </template>

        <!-- Ítem simple sin submenú -->
        <template v-else>
          <SidebarMenuItem v-if="hasPermission(item.permission)">
            <SidebarMenuButton
              as-child
              :is-active="page.url.search(item.url) >= 0"
              :tooltip="item.title"
            >
              <Link :href="item.url" :class="[isCollapsed ?'flex justify-center !ps-4':'']">
                <component :is="item.icon" class="!w-[30px] !h-[30px]"/>
                <span>{{ item.title }}</span>
              </Link>
            </SidebarMenuButton>
          </SidebarMenuItem>
        </template>
      </template>
      <Separator v-if="itemMain.hasSeparator && keyMain < (items.length - 1) && (!itemMain.permissions || itemMain.permissions.some(p => hasPermission(p)))" class="mt-2"/>
    </template>
  </SidebarMenu>
</SidebarGroup>
</template>
