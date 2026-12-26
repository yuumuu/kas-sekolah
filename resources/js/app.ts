import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { useIconPack } from './composables/useIconPack';
import { useTableDensity } from './composables/useTableDensity';
import { useTextScale } from './composables/useTextScale';
import { useTheme } from './composables/useTheme';

const appName = import.meta.env.VITE_APP_NAME || 'Buku Kas Sekolah';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const initialSettings = (props.initialPage?.props as {
            appSettings?: {
                default_theme?: 'light' | 'dark' | 'system';
                default_icon_pack?: 'sticker' | 'solar' | 'vadivam' | 'pixelarticons';
                default_table_density?: 'compact' | 'comfortable';
                table_striped?: boolean;
            } | null;
        })?.appSettings;
        useTheme(initialSettings?.default_theme);
        useIconPack(initialSettings?.default_icon_pack);
        useTableDensity(initialSettings?.default_table_density);
        useTextScale();
        if (typeof document !== 'undefined') {
            document.documentElement.classList.toggle('table-striped', initialSettings?.table_striped !== false);
        }

        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#266df0',
    },
});


