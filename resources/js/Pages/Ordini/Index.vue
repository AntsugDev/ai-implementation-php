<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '../../Components/Common/AppLayout.vue';

const props = defineProps({
    orders: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ current_page: 1, last_page: 1 }) },
});

const page = ref(props.pagination.current_page);
const selectedOrder = ref(null);

function changePage(value) {
    router.get('/ordini', { page: value }, {
        preserveState: true,
        preserveScroll: true,
    });
}

function openDetails(order) {
    selectedOrder.value = order;
}

function formatAnagrafica(value) {
    if (!value) return '-';
    if (Array.isArray(value)) return value.join(', ');
    if (typeof value === 'object') {
        return Object.entries(value)
            .map(([key, item]) => `${key}: ${item}`)
            .join(', ');
    }
    return String(value);
}

function formatProduct(item) {
    if (typeof item !== 'object' || item === null) return String(item);

    const name = item.nome || item.name || item.prodotto || '-';
    const quantity = item.quantita ?? item.quantita_scaffale ?? item.quantita_magazzino ?? '-';
    const unitPrice = item.prezzo_unitario ?? item.prezzo;

    if (unitPrice !== undefined) {
        return `${name} - quantità ${quantity} - prezzo unitario ${unitPrice}`;
    }

    return `${name} - quantità ${quantity}`;
}

function orderRows(order) {
    if (!order?.data_ordini) return [];
    return Array.isArray(order.data_ordini) ? order.data_ordini : [order.data_ordini];
}

function rowName(item) {
    return item.nome || item.name || item.prodotto || '-';
}

function rowQuantity(item) {
    return item.quantita ?? item.quantita_scaffale ?? item.quantita_magazzino ?? 0;
}

function rowUnitPrice(item) {
    return item.prezzo_unitario ?? item.prezzo ?? 0;
}

function rowTotal(item) {
    if (item.totale_riga !== undefined) return item.totale_riga;
    return Number(rowUnitPrice(item)) * Number(rowQuantity(item));
}

function orderTotal(order) {
    return orderRows(order).reduce((total, item) => {
        return total + Number(rowTotal(item) || 0);
    }, 0);
}

function formatAmount(value) {
    return `${Number(value || 0).toLocaleString('it-IT', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })} €`;
}
</script>

<template>
    <AppLayout>
        <v-container>
            <v-card>
                <v-card-title>Ordini</v-card-title>
                <v-card-text>
                    <v-table v-if="props.orders.length">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Anagrafica</th>
                                <th>Creato il</th>
                                <th>Azioni</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="order in props.orders" :key="order.id">
                                <td>{{ order.id }}</td>
                                <td>
                                    {{ formatAnagrafica(order.data_anagrafica) }}
                                </td>
                                <td>{{ order.created_at || '-' }}</td>
                                <td>
                                    <v-btn
                                        icon="mdi-eye"
                                        variant="text"
                                        color="primary"
                                        :title="`Dettagli ordine ${order.id}`"
                                        @click="openDetails(order)"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </v-table>

                    <div v-else class="text-medium-emphasis">
                        Nessun ordine presente.
                    </div>

                    <v-pagination
                        v-if="props.pagination.last_page > 1"
                        v-model="page"
                        :length="props.pagination.last_page"
                        :total-visible="7"
                        class="mt-4"
                        @update:model-value="changePage"
                    />
                </v-card-text>
            </v-card>

            <v-dialog
                :model-value="!!selectedOrder"
                max-width="600"
                @update:model-value="(value) => !value && (selectedOrder = null)"
            >
                <v-card v-if="selectedOrder">
                    <v-card-title>Dettagli ordine {{ selectedOrder.id }}</v-card-title>
                    <v-card-text>
                        <v-table density="compact">
                            <thead>
                                <tr>
                                    <th>Prodotto</th>
                                    <th class="text-right">Quantità</th>
                                    <th class="text-right">Prezzo unitario</th>
                                    <th class="text-right">Totale riga</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, index) in orderRows(selectedOrder)" :key="index">
                                    <td>{{ rowName(item) }}</td>
                                    <td class="text-right">{{ rowQuantity(item) }}</td>
                                    <td class="text-right">{{ formatAmount(rowUnitPrice(item)) }}</td>
                                    <td class="text-right">{{ formatAmount(rowTotal(item)) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-right"><strong>Totale</strong></td>
                                    <td class="text-right"><strong>{{ formatAmount(orderTotal(selectedOrder)) }}</strong></td>
                                </tr>
                            </tfoot>
                        </v-table>

                        <v-divider class="my-4" />
                        <strong>Anagrafica:</strong>
                        {{ formatAnagrafica(selectedOrder.data_anagrafica) }}
                    </v-card-text>
                    <v-card-actions>
                        <v-spacer />
                        <v-btn @click="selectedOrder = null">Chiudi</v-btn>
                    </v-card-actions>
                </v-card>
            </v-dialog>
        </v-container>
    </AppLayout>
</template>
