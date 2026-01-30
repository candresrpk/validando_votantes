import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from 'ziggy-js';
import { initializeTheme } from './composables/useAppearance';
import PrimeVue from 'primevue/config';
import Aura from '@primeuix/themes/aura';
import VueApexCharts from "vue3-apexcharts";
import { VueReCaptcha, useReCaptcha } from 'vue-recaptcha-v3'
import ToastService from 'primevue/toastservice';
import ConfirmationService from 'primevue/confirmationservice';
import {LoadingPlugin} from 'vue-loading-overlay';
import 'vue-loading-overlay/dist/css/index.css';
import 'primeicons/primeicons.css';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
//let globalLoader = null;
createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const captcheKey = props.initialPage.props.recaptcha_site_key;
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(VueReCaptcha, { siteKey: captcheKey } )
            .use(LoadingPlugin)
            .use(ZiggyVue)
            .use(PrimeVue,{
                theme: {
                    preset: Aura,
                    options: {
                        darkModeSelector: '.dark',
                    }
                },
                locale: {
                    firstDayOfWeek: 1,
                    dayNames: ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'],
                    dayNamesShort: ['dom','lun','mar','mié','jue','vie','sáb'],
                    dayNamesMin: ['D','L','M','X','J','V','S'],
                    monthNames: ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'],
                    monthNamesShort: ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'],
                    today: 'Hoy',
                    clear: 'Limpiar'
                }
            })
            .use(ToastService)
            .use(ConfirmationService)
            .use(VueApexCharts)
            .mount(el);
        
        /* const $loading = useLoading({}); 

        router.on('start', () => {
            globalLoader = $loading.show({
                backgroundColor: '#f7f7f7',
                opacity: 0.8,
            },{
                default: h(CustomLoader),
            });
        })

        router.on('finish', (event) => {
            console.log(event);
            if (event.detail.visit.completed) {
                globalLoader.hide();
            } else if (event.detail.visit.interrupted) {
                globalLoader.hide();
            } else if (event.detail.visit.cancelled) {
                globalLoader.hide();
            }
        }) */

    },
    progress: true,
});

// This will set light / dark mode on page load...
initializeTheme();
