<?php

namespace App\Ai\Utility;

use App\Models\User;
use Illuminate\Support\Collection;
use Laravel\Ai\Approvals\Decision;
use Laravel\Ai\Approvals\Decisions;

const deafult_reject = "Approvazione rigettata.";

class ManagementApprove extends AbstractGeneralAi
{

    protected bool $isApproved;
    protected array $decisions;
    protected array|Collection $listApproved;
    protected ?string $rejectStatus;

    public function __construct(bool $isApproved, array|Collection $listApproved, User $user, $class_agent, string|int|null $id = null, ?string $rejectStatus = null)
    {
        parent::__construct($class_agent, $id, $user);
        $this->isApproved = $isApproved;
        $this->listApproved = $listApproved;
        $this->decisions = [];
        $this->rejectStatus = !is_null($rejectStatus) ? $rejectStatus : deafult_reject;
    }

    protected function switch_confirmation(int $status, array $arguments)
    {
        try {
            switch ($status) {
                case 1:
                    return ReadResponse::conferma_ordine($arguments);
                default:
                    throw new \Exception("Niente da conferma");
            }
        } catch (\Exception $exception) {
            throw $exception;
        }

    }

    public function run(...$arguments)
    {
        try {
            if ($this->isApproved) {
                foreach ($this->listApproved as $key => $approval) {
                    $confirm = $arguments[0]->confirm($this->switch_confirmation(($key + 1), $approval->arguments));
                    $this->decisions[$approval->id] = $confirm
                        ? Decision::approve()
                        : Decision::reject($this->rejectStatus);
                }
                return (new Chat(id: $this->id, newMsg: $this->getDecisions(), class_agent: $this->class_agent, user: $this->user))->run();
            }
        } catch (\Exception $exception) {
            dd($exception);
            throw $exception;
        }
    }

    protected function getDecisions(): Decisions
    {
        $c = $this->convert_for_log($this->decisions);
        $this->log->insert("Decisions:\t{$c}");
        return Decisions::from($this->decisions);
    }


}
