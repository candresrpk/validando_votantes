<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { useReCaptcha } from "vue-recaptcha-v3";

defineProps<{
    fromPagePurchase: boolean;
}>();

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    captcha_token: null,
});

const { executeRecaptcha, recaptchaLoaded } = useReCaptcha()

const emit = defineEmits(['changeViewAuth'])

const emitchangeViewAuth = ($event) => {
  emit('changeViewAuth',{value: 1})
}

const submit = async () => {
    await recaptchaLoaded()
    form.captcha_token = await executeRecaptcha('login')
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AuthBase title="Crear una cuenta" description="Introduzca sus datos a continuación para crear su cuenta" :fromPagePurchase="fromPagePurchase">
        <Head title="Registrarme" />

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="name">Nombre</Label>
                    <Input id="name" type="text" required autofocus :tabindex="1" autocomplete="name" v-model="form.name" placeholder="Nombre completo" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">Correo electrónico</Label>
                    <Input id="email" type="email" required :tabindex="2" autocomplete="email" v-model="form.email" placeholder="email@example.com" />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Contraseña</Label>
                    <Input
                        id="password"
                        type="password"
                        required
                        :tabindex="3"
                        autocomplete="new-password"
                        v-model="form.password"
                        placeholder="Contraseña"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">Confirmar contraseña</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        required
                        :tabindex="4"
                        autocomplete="new-password"
                        v-model="form.password_confirmation"
                        placeholder="Confirmar contraseña"
                    />
                    <InputError :message="form.errors.password_confirmation" />
                </div>

                <Button type="submit" class="mt-2 w-full" tabindex="5" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Crear cuenta
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                ¿Ya tienes una cuenta?
                <template v-if="!fromPagePurchase">
                    <TextLink :href="route('login')" class="underline underline-offset-4" :tabindex="6">Inicia sesión</TextLink>
                </template>
                <template v-else>
                    <span class="cursor-pointer font-bold text-black dark:text-white underline" @click="emitchangeViewAuth($event)" :tabindex="5">Inicia sesión</span>
                </template>
            </div>
        </form>
    </AuthBase>
</template>
