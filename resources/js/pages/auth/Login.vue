<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { useReCaptcha } from "vue-recaptcha-v3";

defineProps<{
    status?: string;
    canResetPassword?: boolean;
    fromPagePurchase?: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
    captcha_token : null
});

const { executeRecaptcha, recaptchaLoaded } = useReCaptcha()

const emit = defineEmits(['changeViewAuth'])

const emitchangeViewAuth = ($event) => {
  emit('changeViewAuth',{value: 2})
}

const submit = async () => {
    //await recaptchaLoaded()
    //form.captcha_token = await executeRecaptcha('login')
    form.post(route('login'), {
        onFinish: () => form.reset('password')
    });
};
</script>

<template>
    <AuthBase title="Iniciar sesión en tu cuenta" description="Ingresa tu correo electrónico y contraseña para ingresar" :fromPagePurchase="fromPagePurchase">
        <Head title="Iniciar sesión" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>
        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email">Correo electrónico</Label>
                    <Input
                        id="email"
                        type="email"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="email"
                        v-model="form.email"
                        placeholder="email@example.com"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password">Contraseña</Label>
                        <!--<TextLink v-if="canResetPassword" :href="route('password.request')" class="text-sm" :tabindex="5">
                            Forgot password?
                        </TextLink>-->
                    </div>
                    <Input
                        id="password"
                        type="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        v-model="form.password"
                        placeholder="Contraseña"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="flex items-center justify-between" :tabindex="3">
                    <Label for="remember" class="flex items-center space-x-3">
                        <Checkbox id="remember" v-model:checked="form.remember" :tabindex="4" />
                        <span>Recuerdame</span>
                    </Label>
                </div>

                <Button type="submit" class="mt-4 w-full" :tabindex="4" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Ingresar
                </Button>
                <InputError :message="form.errors.captcha_token" class="mt-2" />
            </div>

            <div class="text-center text-sm text-muted-foreground">
                ¿No tienes cuenta?
                <template v-if="!fromPagePurchase">
                    <TextLink :href="route('register')" :tabindex="5">Registrarse</TextLink>
                </template>
                <template v-else>
                    <span class="cursor-pointer font-bold text-black dark:text-white underline" @click="emitchangeViewAuth($event)" :tabindex="5">Registrarse</span>
                </template> 
            </div>
        </form>
    </AuthBase>
</template>
