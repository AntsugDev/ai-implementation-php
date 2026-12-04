import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { createVuetify } from 'vuetify';
import 'vuetify/styles';
import '@mdi/font/css/materialdesignicons.css';
import Login from './Pages/Auth/Login.vue';
import ChatIndex from './Pages/Chat/Index.vue';
import ProductsIndex from './Pages/Products/Index.vue';
import OrdiniIndex from './Pages/Ordini/Index.vue';

const vuetify = createVuetify();

createInertiaApp({
    resolve: (name) => ({
        'Auth/Login': Login,
        'Chat/Index': ChatIndex,
        'Products/Index': ProductsIndex,
        'Ordini/Index': OrdiniIndex,
    })[name],
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(vuetify)
            .mount(el);
    },
});
