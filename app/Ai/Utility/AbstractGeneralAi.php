<?php

namespace App\Ai\Utility;

use App\Models\User;
use App\Utility\LogAi;

abstract class AbstractGeneralAi
{
    protected LogAi $log;
    protected $class_agent;
    protected string|int|null $id;
    protected ?User $user;

    /**
     * @param $class_agent
     * @param int|string $id
     * @param ?User $user
     */
    public function __construct($class_agent, int|string $id = null,?User $user = null)
    {
        $this->class_agent = $class_agent;
        $this->id = $id;
        $this->user = $user;
        $this->log = new LogAi();
    }

    public function setId(int|string|null $id): void
    {
        $this->id = $id;
    }

    public function setUser(?User $user): void
    {
        $this->user = $user;
    }

    protected function convert_for_log($data)
    {
        if(is_array($data)){
            return json_encode($data);
        }
        return $data;

    }

    public function getConversationId(): int|string|null
    {
        return $this->id;
    }


    abstract public function run(...$arguments);
}
