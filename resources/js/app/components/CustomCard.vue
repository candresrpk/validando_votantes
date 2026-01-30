<script setup>
import { computed, ref } from 'vue'
import axios from 'axios'
import { router } from '@inertiajs/vue3'
import {
  Card,
  CardContent,
  CardFooter,
  CardHeader,
  CardTitle,
} from '@/components/ui/card'
import { CircleArrowRight, ChevronsUpDown, MessageSquarePlus, Award, ChartNetwork,
    MapPinPlusInside, Loader2
 } from 'lucide-vue-next';
import { useToast } from '@/components/ui/toast/use-toast'
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from '@/components/ui/collapsible'
import { Button } from '@/components/ui/button';

const { toast } = useToast()

const props = defineProps([
    'label','title','url','contact','iconTitle','candidatesCodes',
    'isActiveGeo','isLoadingGeo'
])

const emit = defineEmits(['ativeGeo'])

const showHeader = computed(() => {
    return props.label
})

const showCollapsible = ref(false)

const isClickable = computed(() => !!props.url)

const goToUrl = () => {
    if(isClickable){
        router.get(props.url)
    }
}

const storeContact = () => {
    if(props.contact){
        axios.post(route('potential_contact.store'),{
            candidate_code: props.contact.candidate_code,
            candidate_name: props.contact.candidate_name
        }).then(response => {
            toast({
                title: 'Solicitud registrada.',
                description: 'Tu solicitud de contacto se ha registrado con éxito.',
            })
        })
    }
}
</script>
<template>
    <Card
        class="transition-all duration-200"
        :class="{'cursor-pointer hover:shadow-md hover:shadow-gray-300 dark:hover:shadow-gray-800' : isClickable}"
        @click="goToUrl"
    >
        <CardContent class="p-3">
            <div>
                <div class="text-md font-bold uppercase text-center mb-1 flex">
                    <Award v-if="iconTitle" class="mr-2" /> {{ title }}
                    <div class="ml-auto flex items-center">
                        <Button size="icon"
                            :variant="isActiveGeo ? 'default' :'outline'"
                            v-if="candidatesCodes && candidatesCodes.length > 0"
                            @click="emit('ativeGeo')"
                            :disabled="isLoadingGeo"
                        >
                            <MapPinPlusInside
                                class="hover:cursor-pointer"
                                v-if="!isLoadingGeo"
                            />
                            <Loader2 v-else class="animate-spin"/>
                        </Button>
                    </div>
                </div>
                <slot></slot>
            </div>
        </CardContent>
        <CardFooter class="p-3 pt-0">
            <div class="flex flex-wrap justify-end items-end gap-3 w-full">
                
                <MessageSquarePlus
                    v-if="contact"
                    class="text-primary hover:cursor-pointer"
                    :size="18"
                    @click.stop="storeContact"
                />
                <ChevronsUpDown
                    v-if="$slots.cardCollapseContent"
                    class="text-primary hover:cursor-pointer"
                    :size="18"
                    @click="showCollapsible = !showCollapsible"
                />
                <CircleArrowRight
                    class="text-primary"
                    v-if="url"
                    :size="18"
                />
                <a
                    v-if="candidatesCodes && candidatesCodes.length > 0"
                    target="_blank"
                    :href="route('electoral_comparison.index',{candidates: candidatesCodes})"
                >
                    <ChartNetwork
                        class="text-primary hover:cursor-pointer"
                        :size="18"
                    />
                </a>
            </div>
        </CardFooter>
        <div>
            <Collapsible
                v-model:open="showCollapsible"
            >
                <CollapsibleContent>
                    <slot name="cardCollapseContent"></slot>
                </CollapsibleContent>
            </Collapsible>
        </div>
    </Card>
</template>