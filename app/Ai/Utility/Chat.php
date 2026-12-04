<?php

namespace App\Ai\Utility;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Ai\Approvals\Decisions;

class Chat extends AbstractGeneralAi
{

    protected string|Decisions|null $newMsg;


    /**
     * @param int|string $id
     * @param string|Decisions $newMsg
     * @param $class_agent
     * @param ?User $user
     */
    public function __construct(int|string|null $id, string|Decisions|null $newMsg, $class_agent, ?User $user = null)
    {
        parent::__construct($class_agent, $id, $user);
        $this->newMsg = $newMsg;
    }

    public function generate_id(): string
    {
        $id = Hash::make(str_shuffle(str_replace('-', '', Str::uuid()->toString()) . Carbon::now()->timestamp));
        $this->log->insert("Chat con id:\t{$id}");
        return $id;
    }

    public function setNewMsg(Decisions|string|null $newMsg): void
    {
        $this->log->insert("User\t:{$newMsg}");
        $this->newMsg = $newMsg;
    }


    public function chat_user()
    {
        try {
            $response = $this->class_agent->forUser($this->user)->prompt($this->newMsg);
            $l = $this->convert_for_log($response);
            $this->log->insert("Response:\t{$l}");
            return $response;

        } catch (\Exception $exception) {
            throw $exception;
        }
    }

    /**
     * @throws \Exception
     */
    public function run(...$arguments)
    {
        try {
            $response = $this->class_agent->continue($this->id, as: $this->user)->prompt($this->newMsg);
            $l = $this->convert_for_log($response);
            $this->log->insert("Response:\t{$l}");
            return $response;
        } catch (\Exception $e) {
            throw $e;
        }
    }

}
