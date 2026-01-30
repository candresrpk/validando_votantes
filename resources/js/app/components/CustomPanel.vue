<script setup>
import { ScrollArea } from '@/components/ui/scroll-area'
import {
  Tabs,
  TabsContent,
  TabsList,
  TabsTrigger,
} from '@/components/ui/tabs'
import { CircleX, TextSearch, Search } from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge'
import { Input } from '@/components/ui/input'
import { ref } from 'vue';

const props = defineProps([
    'tagFilters',
    'defaultValueTabs'
])

const searchValue = ref('')

const emits = defineEmits(['onClickTagFilter','onSearch'])
</script>
<template>
    <div class="flex flex-col h-full">
        <div v-if="tagFilters" class="flex flex-wrap gap-2 mb-2 mx-3 mt-2">
            <Badge @click="$emit('onClickTagFilter',tagFilter)" v-for="(tagFilter, index) in tagFilters" :key="index" class="cursor-pointer">
                {{tagFilter.name}}
                <CircleX size="12" class="ml-1" />
            </Badge>
        </div>
        <Tabs v-if="$slots.tabsContent" class="flex flex-col h-full overflow-hidden" :default-value="defaultValueTabs ?? 'tab_1'">
            <TabsList class="mx-3 grid md:grid-cols-2 grid-cols-1 mb-2">
                <slot name="tabsList"></slot>
            </TabsList>
            <div v-if="false" class="flex mb-2">
                <div class="relative w-full items-center mx-3">
                    <Input id="search" type="text" placeholder="Buscar..." class="pl-10" v-model="searchValue"  @input="$emit('onSearch',searchValue)"/>
                    <span class="absolute start-0 inset-y-0 flex items-center justify-center px-2">
                        <Search class="size-6 text-muted-foreground" />
                    </span>
                </div>
            </div>
            <ScrollArea class="px-3 pb-2">
                <slot name="tabsContent"></slot>
            </ScrollArea>
        </Tabs>
        <div v-else class="h-full">
            <TextSearch
                class="max-w-[100px] m-auto"
                size="100%"
                stroke-width="1"
            />
        </div>
    </div>
</template>