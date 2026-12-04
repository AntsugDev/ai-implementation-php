<?php

namespace App\Http\Controllers;

use App\Ai\Agents\BaseAgent;
use App\Ai\Utility\Chat;
use App\Ai\Utility\ReadResponse;
use App\Utility\LogAi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Ai\Approvals\Decision;
use Laravel\Ai\Approvals\Decisions;
use Laravel\Ai\Responses\TextResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

class ChatController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->forgetChatState($request);

        return Inertia::render('Chat/Index', [
            'messages' => [],
            'pendingApprovals' => [],
        ]);
    }

    public function clear(Request $request): JsonResponse
    {
        $this->forgetChatState($request);

        return response()->json(['cleared' => true]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string'],
        ]);

        if ($request->session()->has('chat_pending_approvals')) {
            return response()->json([
                'error' => 'Prima devi rispondere alla richiesta di approvazione.',
            ], 409);
        }

        $message = trim($validated['message']);
        $messages = $request->session()->get('chat_messages', []);
        $messages[] = ['role' => 'user', 'content' => $message];

        try {
            $agent = $this->agent($request);
            $conversationId = $request->session()->get('chat_conversation_id');

            if ($conversationId) {
                $chat = new Chat(
                    id: $conversationId,
                    newMsg: $message,
                    class_agent: $agent,
                    user: $request->user()
                );
                $response = $chat->run();
            } else {
                $chat = new Chat(
                    id: null,
                    newMsg: $message,
                    class_agent: $agent,
                    user: $request->user()
                );
                $customId = $chat->generate_id();
                $agent->setCustomId($customId);
                $response = $chat->chat_user();

                $request->session()->put('chat_custom_id', $customId);
            }

            if ($response->conversationId) {
                $request->session()->put('chat_conversation_id', $response->conversationId);
            }

            return response()->json($this->storeResponse($response, $messages, $request));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'error' => 'La richiesta alla chat non è riuscita. Riprova.',
            ], 500);
        }
    }

    public function decideApproval(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'approval_id' => ['required', 'string'],
            'approved' => ['required', 'boolean'],
        ]);

        $pending = $request->session()->get('chat_pending_approvals', []);
        $approvalId = $validated['approval_id'];

        if (! collect($pending)->contains(fn (array $approval) => $approval['id'] === $approvalId)) {
            return response()->json([
                'error' => 'La richiesta di approvazione non è più disponibile.',
            ], 422);
        }

        $decisions = $request->session()->get('chat_approval_decisions', []);
        if (array_key_exists($approvalId, $decisions)) {
            return response()->json([
                'error' => 'Hai già risposto a questa richiesta di approvazione.',
            ], 409);
        }

        $decisions[$approvalId] = (bool) $validated['approved'];
        $request->session()->put('chat_approval_decisions', $decisions);

        if (count($decisions) < count($pending)) {
            return response()->json([
                'messages' => $request->session()->get('chat_messages', []),
                'pendingApprovals' => $this->publicApprovals($pending, $decisions),
            ]);
        }

        try {
            $decisionMap = [];
            $decisionMessages = [];

            foreach ($pending as $approval) {
                $isApproved = $decisions[$approval['id']];
                $decisionMap[$approval['id']] = $isApproved
                    ? Decision::approve()
                    : Decision::reject('Approvazione rigettata.');
                $decisionMessages[] = ($isApproved ? 'Approvo: ' : 'Rifiuto: ').$approval['summary'];
            }

            $messages = $request->session()->get('chat_messages', []);
            $messages[] = [
                'role' => 'user',
                'content' => implode("\n", $decisionMessages),
            ];

            $agent = $this->agent($request);
            $chat = new Chat(
                id: $request->session()->get('chat_conversation_id'),
                newMsg: Decisions::from($decisionMap),
                class_agent: $agent,
                user: $request->user()
            );
            $response = $chat->run();

            return response()->json($this->storeResponse($response, $messages, $request));
        } catch (Throwable $exception) {
            report($exception);
            $request->session()->forget('chat_approval_decisions');

            return response()->json([
                'error' => 'Non è stato possibile elaborare la decisione. Riprova.',
            ], 500);
        }
    }

    private function agent(Request $request): BaseAgent
    {
        $agent = new BaseAgent(new LogAi());
        $customId = $request->session()->get('chat_custom_id');

        if ($customId) {
            $agent->setCustomId($customId);
        }

        return $agent;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{messages: array, pendingApprovals: array}
     */
    private function storeResponse(TextResponse $response, array $messages, Request $request): array
    {
        $text = $response->text;
        $decoded = json_decode($text, true);
        if (is_array($decoded) && isset($decoded['message'])) {
            $text = $decoded['message'];
        }

        if (trim($text) !== '') {
            $messages[] = ['role' => 'assistant', 'content' => $text];
        }

        $pending = [];
        foreach ($response->pendingApprovals as $approval) {
            $summary = ReadResponse::conferma_ordine($approval->arguments);
            $pending[] = [
                'id' => $approval->id,
                'tool' => $approval->tool,
                'arguments' => $approval->arguments,
                'reason' => $approval->reason,
                'summary' => $summary,
            ];
        }

        $request->session()->put('chat_messages', $messages);
        if ($pending !== []) {
            $request->session()->put('chat_pending_approvals', $pending);
            $request->session()->put('chat_approval_decisions', []);
        } else {
            $request->session()->forget(['chat_pending_approvals', 'chat_approval_decisions']);
        }

        return [
            'messages' => $messages,
            'pendingApprovals' => $this->publicApprovals($pending),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $pending
     * @param  array<string, bool>  $decisions
     * @return array<int, array{id: string, tool: string, reason: ?string, summary: string, decided: bool}>
     */
    private function publicApprovals(array $pending, array $decisions = []): array
    {
        return array_map(fn (array $approval) => [
            'id' => $approval['id'],
            'tool' => $approval['tool'],
            'reason' => $approval['reason'],
            'summary' => $approval['summary'],
            'decided' => array_key_exists($approval['id'], $decisions),
        ], $pending);
    }

    private function forgetChatState(Request $request): void
    {
        $request->session()->forget([
            'chat_messages',
            'chat_conversation_id',
            'chat_custom_id',
            'chat_initial_message',
            'chat_pending_approvals',
            'chat_approval_decisions',
        ]);
    }
}
