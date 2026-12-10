<?php

namespace App\Ai\Agents\AiTris;

use App\Ai\AiTris\Matrix;
use App\Ai\Tools\FnTrisTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Model;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\ProviderTool;
use Stringable;
use function App\Ai\AiTris\tris_instructions;

#[Provider(Lab::DeepSeek)]
#[Model('deepseek-flash')]
class TrisAgent implements Agent, Conversational, HasTools,HasStructuredOutput
{
    use Promptable,RemembersConversations;

    protected string $id;
    protected ?int $nrMossa;

    /**
     * @param string $id
     */
    public function __construct(string $id,?int $nrMossa)
    {
        $this->id = $id;
        $this->nrMossa = $nrMossa;
    }

    public function setNrMossa(?int $nrMossa): void
    {
        $this->nrMossa = $nrMossa;
    }



    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return Matrix::tris_instructions();
    }

    /**
     * Get the list of messages comprising the conversation so far.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        return [];
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [
            new FnTrisTool($this->id, $this->nrMossa)
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            "new_position" =>$schema->integer()->required()->min(0)->max(8),
        ];
    }
}
