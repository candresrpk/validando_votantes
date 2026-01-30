<script setup>
import { computed } from "vue";
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from "@/components/ui/accordion";

const props = defineProps({
  label: String,
  title: String,
  description: String,
  url: String, // Si hay URL, la tarjeta es clickeable
  expandableContent: String, // Contenido del acordeón opcional
});

// Determina si el Card debe ser clickeable o no
const isClickable = computed(() => !!props.url);
</script>

<template>
  <component
    :is="url ? 'a' : 'div'"
    :href="url"
    target="_blank"
    rel="noopener noreferrer"
    class="block rounded-lg border shadow-sm transition-all duration-200"
    :class="{ 'cursor-pointer hover:shadow-md hover:border-blue-500': isClickable }"
  >
    <Card>
      <!-- Header -->
      <CardHeader v-if="label">
        <CardTitle class="text-sm font-medium">
          {{ label }}
        </CardTitle>
      </CardHeader>

      <!-- Contenido principal -->
      <CardContent>
        <div v-if="title" class="text-2xl font-bold">
          {{ title }}
        </div>
        <CardDescription v-if="description">
          {{ description }}
        </CardDescription>
      </CardContent>

      <!-- Acordeón para contenido expandible -->
      <Accordion v-if="expandableContent" type="single" collapsible>
        <AccordionItem value="content">
          <AccordionTrigger @click.prevent class="text-blue-600 text-sm font-medium hover:underline">
            Ver más
          </AccordionTrigger>
          <AccordionContent>
            <CardContent class="border-t mt-2 pt-2 text-gray-600 text-sm">
              {{ expandableContent }}
            </CardContent>
          </AccordionContent>
        </AccordionItem>
      </Accordion>
    </Card>
  </component>
</template>
