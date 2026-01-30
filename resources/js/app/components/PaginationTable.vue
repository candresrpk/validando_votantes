<script setup>
import { Button } from '@/components/ui/button';
import {
    Ellipsis,
    ChevronLeft,
    ChevronRight,
    ChevronsRight,
    ChevronsLeft
} from 'lucide-vue-next'
import { Link, router } from '@inertiajs/vue3';

const props = defineProps([
    'pagination'
])
</script>
<template>
    <div v-if="pagination && pagination.total && pagination.total > pagination.per_page" class="flex items-center justify-end px-2">
        <div class="flex items-center space-x-6 lg:space-x-8">
            <div class="flex w-[100px] items-center justify-center text-sm font-medium">
                {{ pagination.current_page }} de {{ pagination.last_page }}
            </div>
            <div class="flex items-center space-x-2">
                <Button
                    variant="outline"
                    class="h-8 w-8 p-0 flex"
                    @click="router.visit(pagination.first_page_url)"
                >
                    <ChevronsLeft class="h-4 w-4" />
                </Button>
                <Button
                    variant="outline"
                    class="h-8 w-8 p-0"
                    :disabled="!pagination.prev_page_url"
                    @click="router.visit(pagination.prev_page_url)"
                >
                    <ChevronLeft class="h-4 w-4" />
                </Button>
                <Button
                    variant="outline"
                    class="h-8 w-8 p-0"
                    :disabled="!pagination.next_page_url"
                    @click="router.visit(pagination.next_page_url)"
                >
                    <ChevronRight class="h-4 w-4" />
                </Button>
                <Button
                    variant="outline"
                    class="h-8 w-8 p-0 flex"
                    @click="router.visit(pagination.last_page_url)"
                >
                    <ChevronsRight class="h-4 w-4" />
                </Button>
            </div>
        </div>
    </div>
</template>