<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { marked } from 'marked';
import AppLayout from '../../Components/Common/AppLayout.vue';
import {
    clearChatSession,
    respondToChatApproval,
    sendChatMessage,
} from '../../Utility/chat.js';

const props = defineProps({
    messages: { type: Array, default: () => [] },
    pendingApprovals: { type: Array, default: () => [] },
});

const message = ref('');
const sending = ref(false);
const clearing = ref(false);
const clearError = ref('');
const requestError = ref('');
const approvalInProgress = ref(null);
const messages = ref([...props.messages]);
const pendingApprovals = ref([...props.pendingApprovals]);
const chatContainer = ref(null);

const hasMessages = computed(() => messages.value.length > 0);

watch(
    () => props.messages,
    (value) => {
        messages.value = [...value];
    },
);

watch(
    () => props.pendingApprovals,
    (value) => {
        pendingApprovals.value = [...value];
    },
);

function renderMarkdown(content) {
    return marked.parse(content || '');
}

async function scrollToLastAssistant() {
    await nextTick();
    if (!chatContainer.value) return;

    const container = chatContainer.value.$el || chatContainer.value;
    const assistantMessages = container.querySelectorAll('[data-role="assistant"]');
    const last = assistantMessages[assistantMessages.length - 1];
    (last || container).scrollIntoView({ behavior: 'smooth', block: 'end' });
}

function applyChatState(result) {
    if (!Array.isArray(result?.messages) || !Array.isArray(result?.pendingApprovals)) {
        throw new Error('Risposta chat non valida.');
    }

    messages.value = result.messages;
    pendingApprovals.value = result.pendingApprovals;
}

async function submit() {
    const text = message.value.trim();
    if (!text || sending.value || pendingApprovals.value.length > 0) return;

    sending.value = true;
    requestError.value = '';

    try {
        const result = await sendChatMessage(text);
        applyChatState(result);
        message.value = '';
        await nextTick();
        await scrollToLastAssistant();
    } catch (error) {
        requestError.value = error.message;
    } finally {
        sending.value = false;
    }
}

async function answerApproval(approvalId, approved) {
    if (approvalInProgress.value !== null) return;

    approvalInProgress.value = approvalId;
    requestError.value = '';

    try {
        const result = await respondToChatApproval(approvalId, approved);
        applyChatState(result);
        await nextTick();
        await scrollToLastAssistant();
    } catch (error) {
        requestError.value = error.message;
        pendingApprovals.value = pendingApprovals.value.map((approval) => ({
            ...approval,
            decided: false,
        }));
    } finally {
        approvalInProgress.value = null;
    }
}

async function clearChat() {
    if (clearing.value) return;

    clearing.value = true;
    clearError.value = '';

    try {
        await clearChatSession();
        sessionStorage.removeItem('chat-draft');
        messages.value = [];
        pendingApprovals.value = [];
        message.value = '';
    } catch (error) {
        clearError.value = error.message;
    } finally {
        clearing.value = false;
    }
}

onMounted(async () => {
    await scrollToLastAssistant();

    const draft = sessionStorage.getItem('chat-draft');
    if (!draft) return;

    sessionStorage.removeItem('chat-draft');
    message.value = draft;
    await nextTick();
    await submit();
});
</script>

<template>
    <AppLayout>
        <v-container class="chat-page" ref="chatContainer">
            <v-card class="chat-card" elevation="2">
                <v-card-title class="d-flex align-center justify-space-between">
                    <span>Chat</span>
                    <v-btn
                        color="error"
                        variant="tonal"
                        prepend-icon="mdi-delete-sweep"
                        :loading="clearing"
                        :disabled="sending || clearing"
                        @click="clearChat"
                    >
                        Pulisci chat
                    </v-btn>
                </v-card-title>
                <v-card-text class="chat-messages">
                    <v-alert v-if="clearError" type="error" density="compact" class="mb-3">
                        {{ clearError }}
                    </v-alert>
                    <v-alert v-if="requestError" type="error" density="compact" class="mb-3">
                        {{ requestError }}
                    </v-alert>
                    <div v-if="!hasMessages" class="empty-chat">
                        Nessun messaggio. Scrivi una domanda per iniziare.
                    </div>

                    <div
                        v-for="(item, index) in messages"
                        :key="index"
                        class="message-row"
                        :class="item.role"
                        :data-role="item.role"
                    >
                        <v-sheet
                            class="message-bubble pa-3"
                            :class="item.role"
                            elevation="1"
                        >
                            <div v-if="item.role === 'assistant'" v-html="renderMarkdown(item.content)" />
                            <span v-else>{{ item.content }}</span>
                        </v-sheet>
                    </div>

                    <v-card
                        v-for="approval in pendingApprovals"
                        :key="approval.id"
                        variant="outlined"
                        class="mb-3"
                    >
                        <v-card-text>
                            <p v-if="approval.reason" class="mb-3">{{ approval.reason }}</p>
                            <div class="approval-summary">{{ approval.summary }}</div>
                            <v-alert v-if="approval.decided" type="info" density="compact" class="mt-3">
                                Decisione registrata; in attesa delle altre approvazioni.
                            </v-alert>
                        </v-card-text>
                        <v-card-actions v-if="!approval.decided">
                            <v-spacer />
                            <v-btn
                                color="error"
                                variant="flat"
                                :disabled="approvalInProgress !== null || sending || clearing"
                                @click="answerApproval(approval.id, false)"
                            >
                                Rifiuta
                            </v-btn>
                            <v-btn
                                color="success"
                                variant="flat"
                                :loading="approvalInProgress === approval.id"
                                :disabled="approvalInProgress !== null || sending || clearing"
                                @click="answerApproval(approval.id, true)"
                            >
                                Approva
                            </v-btn>
                        </v-card-actions>
                    </v-card>
                </v-card-text>

                <v-divider />

                <v-card-actions class="chat-input pa-4">
                    <v-textarea
                        v-model="message"
                        label="Scrivi un messaggio"
                        rows="2"
                        hide-details
                        auto-grow
                        :disabled="sending || clearing || pendingApprovals.length > 0"
                        @keydown.ctrl.enter.prevent="submit"
                    />
                    <v-btn
                        icon="mdi-send"
                        color="primary"
                        class="ml-3"
                        :loading="sending"
                        :disabled="sending || clearing || pendingApprovals.length > 0"
                        @click="submit"
                    />
                </v-card-actions>
            </v-card>
        </v-container>
    </AppLayout>
</template>

<style scoped>
.approval-summary {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
</style>
