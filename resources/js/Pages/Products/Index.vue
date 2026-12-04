<script setup>
import {onMounted, ref, watch} from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '../../Components/Common/AppLayout.vue';
import { clearChatSession } from '../../Utility/chat.js';


const searchQuery = ref(null);
const loading = ref(true);
const datasets = ref([])
const selectedProducts = ref([])
const selectionError = ref('')
const confirmationOpen = ref(false)
const requestMessage = ref('')
const clearingChat = ref(false)
const pagination = ref({
    current_page: 1,
    last_page: 0,
    per_page: 5,
    total: 0
})
const currentPage =ref(1)

function addProduct(item) {
    selectedProducts.value.push({
        key: `${item.id}-${Date.now()}-${selectedProducts.value.length}`,
        id: item.id,
        prodotto: item.prodotto,
        quantita: null,
    });
}

function isProductSelected(item) {
    return selectedProducts.value.some((selected) => selected.id === item.id);
}

function removeProduct(index) {
    selectedProducts.value.splice(index, 1);
    selectionError.value = '';
}

function clearProducts() {
    selectedProducts.value = [];
    selectionError.value = '';
}

function sendProducts() {
    selectionError.value = '';

    const hasInvalidQuantity = selectedProducts.value.some((item) => {
        const quantity = Number(item.quantita);
        return item.quantita === null || item.quantita === '' || !Number.isFinite(quantity) || quantity < 1;
    });

    if (hasInvalidQuantity) {
        selectionError.value = 'Inserisci una quantità valida (almeno 1) per ogni prodotto.';
        return;
    }

    const productList = selectedProducts.value
        .map((item) => `- Prodotto:${item.prodotto} Quantità:${item.quantita}`)
        .join('\n');

    requestMessage.value = `Per la lista dei prodotti seguenti:\n${productList}\nsi richiede di generare un ordine`;
    confirmationOpen.value = true;
}

async function confirmSend() {
    selectionError.value = '';
    clearingChat.value = true;
    sessionStorage.setItem('chat-draft', requestMessage.value);

    try {
        await clearChatSession();
        confirmationOpen.value = false;
        router.visit('/chat');
    } catch (error) {
        sessionStorage.removeItem('chat-draft');
        selectionError.value = error.message;
    } finally {
        clearingChat.value = false;
    }
}

/*
watch(
    () => props.pagination.current_page,
    (page) => {
        currentPage.value = page;
    },
);

watch(
    () => props.search,
    (value) => {
        searchQuery.value = value;
    },
);
*/
function loadPage() {
    const limit = 5;
    const page = pagination.value.current_page !== 1 ? pagination.value.current_page : 1
    const search = searchQuery.value ? searchQuery.value : null
    const normalizedSearch = typeof search === 'string' ? search.trim() : '';
    loading.value = true;
    fetch('products',
        {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                offset: (page - 1),
                search: normalizedSearch,
            }),
        }
    ).then(r => r.json()).then(response => {
        datasets.value = response?.datasets ?? []
        searchQuery.value = response?.search ?? null
        Object.assign(
            pagination.value, response?.pagination ?? {
            current_page: 1,
            last_page: 0,
            per_page: 5,
            total: 0
        })
    }).catch(e => {
        console.log(e)
    }).finally(() => {
        loading.value = false
    })

}

function changePage(value) {
    const page = Number(value);
    if (!Number.isInteger(page) || page < 1) return;
    pagination.value.current_page = page;
    currentPage.value = page
    loadPage();
}

function searchProducts() {
    searchQuery.value = typeof searchQuery.value === 'string' ? searchQuery.value.trim() : '';
    pagination.value.current_page = 1;
    currentPage.value = 1
    loadPage();
}

function clearSearch() {
    searchQuery.value = '';
    searchProducts();
}

function formatPrice(value) {
    if (value === null || value === undefined) return '-';

    return `${Number(value).toLocaleString('it-IT', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })} €`;
}

onMounted(() => loadPage(1));
</script>

<template>
    <AppLayout>
        <v-container>
            <v-card>
                <v-card-title>Prodotti</v-card-title>
                <v-card-text>
                    <v-row class="mb-2">
                        <v-col cols="12" sm="9">
                            <v-text-field
                                v-model="searchQuery"
                                label="Cerca prodotto"
                                prepend-inner-icon="mdi-magnify"
                                clearable
                                hide-details
                                @keydown.enter.prevent="searchProducts"
                                @click:clear="clearSearch"
                            />
                        </v-col>
                        <v-col cols="12" sm="3">
                            <v-btn
                                block
                                color="primary"
                                height="56"
                                @click="searchProducts"
                            >
                                Cerca
                            </v-btn>
                        </v-col>
                    </v-row>
                    <v-progress-linear v-if="loading" indeterminate class="mb-4"/>

                    <v-table v-if="datasets.length">
                        <thead>
                        <tr>
                            <th class="font-weight-bold">Prodotto</th>
                            <th class="font-weight-bold">Tipo</th>
                            <th class="font-weight-bold">Marca</th>
                            <th class="text-right font-weight-bold">Prezzo</th>
                            <th class="text-right font-weight-bold">Sconto %</th>
                            <th class="text-right font-weight-bold">Quantità scaffale</th>
                            <th class="text-right font-weight-bold">Quantità magazzino</th>
                            <th class="text-right font-weight-bold">Azioni</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr v-for="item in datasets" :key="item.id">
                            <td>{{ item.prodotto || '-' }}</td>
                            <td>{{ item.tipo || '-' }}</td>
                            <td>{{ item.marca || '-' }}</td>
                            <td class="text-right">{{ formatPrice(item.prezzo) }}</td>
                            <td class="text-right">{{ item.sconto_percentuale ?? '-' }}</td>
                            <td class="text-right">{{ item.quantita_scaffale ?? '-' }}</td>
                            <td class="text-right">{{ item.quantita_magazzino ?? '-' }}</td>
                            <td class="text-right">
                                <v-btn
                                    v-if="!isProductSelected(item)"
                                    icon="mdi-plus"
                                    size="small"
                                    color="primary"
                                    variant="tonal"
                                    :title="`Aggiungi ${item.prodotto}`"
                                    @click="addProduct(item)"
                                />
                            </td>
                        </tr>
                        </tbody>
                    </v-table>

                    <div v-else-if="!loading" class="text-medium-emphasis">
                        Nessun prodotto presente.
                    </div>

                    <v-card variant="outlined" class="mt-6">
                        <v-card-title class="d-flex align-center justify-space-between">
                            <span>Prodotti selezionati</span>
                            <div class="d-flex align-center ga-2">
                                <v-chip size="small">{{ selectedProducts.length }}</v-chip>
                                <template v-if="selectedProducts.length > 0">
                                    <v-btn
                                        icon="mdi-send"
                                        size="small"
                                        color="primary"
                                        variant="tonal"
                                        title="Invia alla chat"
                                        @click="sendProducts"
                                    />
                                    <v-btn
                                        icon="mdi-delete-sweep"
                                        size="small"
                                        color="error"
                                        variant="text"
                                        title="Svuota prodotti selezionati"
                                        @click="clearProducts"
                                    />
                                </template>
                            </div>
                        </v-card-title>
                        <v-card-text class="selected-products-list">
                            <div v-if="selectedProducts.length === 0" class="text-medium-emphasis">
                                Nessun prodotto selezionato.
                            </div>
                            <v-alert
                                v-if="selectionError"
                                type="error"
                                density="compact"
                                class="mb-2"
                            >
                                {{ selectionError }}
                            </v-alert>

                            <v-row
                                v-for="(item, index) in selectedProducts"
                                :key="item.key"
                                class="align-center selected-product-row"
                                dense
                            >
                                <v-col cols="7">
                                    {{ item.prodotto }}
                                </v-col>
                                <v-col cols="3">
                                    <v-text-field
                                        v-model.number="item.quantita"
                                        label="Quantità"
                                        type="number"
                                        min="1"
                                        step="1"
                                        density="compact"
                                        hide-details
                                    />
                                </v-col>
                                <v-col cols="2" class="text-right">
                                    <v-btn
                                        icon="mdi-minus"
                                        size="x-small"
                                        color="error"
                                        variant="text"
                                        :title="`Rimuovi ${item.prodotto}`"
                                        @click="removeProduct(index)"
                                    />
                                </v-col>
                            </v-row>
                        </v-card-text>
                    </v-card>

                    <v-pagination
                        v-if="pagination.total > pagination.per_page"
                        :model-value="currentPage"
                        :length="pagination.last_page"
                        :total-visible="7"
                        class="mt-4"
                        @update:model-value="changePage"
                    />
                </v-card-text>
            </v-card>

            <v-dialog v-model="confirmationOpen" max-width="600">
                <v-card>
                    <v-card-title>Richiesta Chat</v-card-title>
                    <v-card-text>
                        <p class="mb-3">Stai per inviare alla chat la seguente richiesta:</p>
                        <div class="request-preview">{{ requestMessage }}</div>
                    </v-card-text>
                    <v-card-actions>
                        <v-spacer />
                        <v-alert v-if="selectionError" type="error" density="compact">
                            {{ selectionError }}
                        </v-alert>
                        <v-btn
                            color="error"
                            variant="flat"
                            :disabled="clearingChat"
                            @click="confirmationOpen = false"
                        >
                            Esci
                        </v-btn>
                        <v-btn
                            color="primary"
                            variant="flat"
                            :loading="clearingChat"
                            :disabled="clearingChat"
                            @click="confirmSend"
                        >
                            Invia
                        </v-btn>
                    </v-card-actions>
                </v-card>
            </v-dialog>
        </v-container>
    </AppLayout>
</template>

<style scoped>
.request-preview {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    padding: 12px;
    border-radius: 4px;
    background: rgba(var(--v-theme-on-surface), 0.06);
}

.selected-products-list {
    max-height: 280px;
    overflow-y: auto;
}

.selected-product-row {
    min-height: 48px;
    border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
}

.selected-product-row:last-child {
    border-bottom: 0;
}
</style>
