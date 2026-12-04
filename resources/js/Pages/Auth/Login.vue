<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const form = useForm({
    email: '',
    password: '',
});

const page = usePage();
const errors = computed(() => page.props.errors);

function submit() {
    form.post('/login');
}
</script>

<template>
    <v-app>
        <v-main class="login-page">
            <v-container class="fill-height d-flex align-center justify-center">
                <v-card width="420" elevation="4" class="pa-6">
                    <v-card-title class="text-h5 mb-4">Accedi</v-card-title>

                    <v-form @submit.prevent="submit">
                        <v-text-field
                            v-model="form.email"
                            label="Email"
                            type="email"
                            required
                            :error-messages="errors.email"
                        />
                        <v-text-field
                            v-model="form.password"
                            label="Password"
                            type="password"
                            required
                            :error-messages="errors.password"
                        />
                        <v-btn
                            type="submit"
                            color="primary"
                            block
                            :loading="form.processing"
                        >
                            Login
                        </v-btn>
                    </v-form>
                </v-card>
            </v-container>
        </v-main>
    </v-app>
</template>
