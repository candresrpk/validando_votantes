<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import { Toaster } from '@/components/ui/toast'
import { usePage } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3'
import { ref, watch, onMounted } from 'vue';
import CustomLoader from '@/app/components/CustomLoader.vue';
import flasher from "@flasher/flasher";

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();

const isLoading = ref(false)

router.on('start', () => {
    isLoading.value = true
})

router.on('finish', () => {
    isLoading.value = false
})

router.on('error', () => {
    isLoading.value = false
})

watch(() => page.props.messages, (newValue) => {
  if (newValue) {
    flasher.render(newValue);
  }
});

onMounted(() => {
  if (page.props.messages) {
    flasher.render(page.props.messages, { timeout: 5000 });
  }
});

</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <CustomLoader v-if="isLoading"/>
        <Toaster />
        <slot />
    </AppLayout>
</template>
