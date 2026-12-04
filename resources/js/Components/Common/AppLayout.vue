<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);

function logout() {
    router.post('/logout');
}
</script>

<template>
    <v-app>
        <v-app-bar elevation="1">
            <v-app-bar-title>AI Implementation</v-app-bar-title>
            <v-spacer />
            <v-btn href="/chat" variant="text">Chat</v-btn>
            <v-btn href="/products" variant="text">Prodotti</v-btn>
            <v-btn href="/ordini" variant="text">Ordini</v-btn>
            <v-btn v-if="user" icon="mdi-logout" title="Logout" @click="logout" />
        </v-app-bar>
        <v-main>
            <slot />
        </v-main>
    </v-app>
</template>
