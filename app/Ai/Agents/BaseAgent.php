<?php

namespace App\Ai\Agents;

use App\Ai\Middleware\AiMiddle;
use App\Ai\Tools\BaseTool;
use App\Ai\Tools\FnTool;
use App\Utility\LogAi;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Model;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\ProviderTool;
use Stringable;

const instructions = [
    "Sei un assistente cliente",
    "Il tuo scopo è verificare se per i prodotti richiesti esistono e le quantità disponibili sono maggiori o uguali a quelle richieste.",
    "Una volta verificato per ogni prodotto sia presente a catalogo e che le quantità richieste sia sufficienti, genera il preventivo.",
    "Dai dati dell'elaborazione, per lo stesso prodotto potrebbero essere presenti più righe; in questo caso, genera il preventivo per tutte le possibili soluzioni.",
    "Lo scopo è generare tanti preventi con tutti i prodotto richiesti, in modo da esporre il costo totale",
    "Se nelle risposte delle funzionalità, trovi Eccezione o Stop, non continuare e termina con una risposta che contenga l'eccezione."
];

#[Provider(Lab::DeepSeek)]
#[Model('deepseek-flash')]
class BaseAgent  implements Agent, Conversational, HasTools, HasMiddleware
{
    use Promptable,RemembersConversations;

    protected string $custom_id;
    protected LogAi $log;

    public function __construct(string $custom_id, LogAi $logAi)
    {
        $this->custom_id = $custom_id;
        $this->log = $logAi;
    }


    public function middleware(): array
    {
        return [
            new AiMiddle()
        ];
    }


    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        $str_instructions =  implode(" ", instructions);
        return $str_instructions;
    }

    /**
     * Get the list of messages comprising the conversation so far.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        $messages = [];
        $this->log->insert("MESSAGES() INVOCATO");

        $this->log->insert("Numero messaggi: " . count($messages));

        foreach ($messages as $message) {
            $this->log->insert(
                "Role: {$message->role} | Content: {$message->content}"
            );
        }
        return $messages;
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [
            new BaseTool($this->custom_id),
            new FnTool($this->custom_id),
        ];
    }
}
