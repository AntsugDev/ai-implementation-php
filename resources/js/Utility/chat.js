async function postChatApi(url, payload = {}) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    if (!csrfToken) {
        throw new Error('Token CSRF non disponibile.');
    }

    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify(payload),
    });

    const result = await response.json().catch(() => null);
    if (!response.ok) {
        throw new Error(result?.error || result?.message || `Richiesta non riuscita (HTTP ${response.status}).`);
    }

    return result;
}

export async function clearChatSession() {
    const result = await postChatApi('/api/chat/clear');

    if (result?.cleared !== true) {
        throw new Error('La pulizia della chat non è stata confermata.');
    }
}

export function sendChatMessage(message) {
    return postChatApi('/api/chat/message', { message });
}

export function respondToChatApproval(approvalId, approved) {
    return postChatApi('/api/chat/approvals', {
        approval_id: approvalId,
        approved,
    });
}
