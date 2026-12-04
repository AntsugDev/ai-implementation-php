<?php

namespace App\Ai\Middleware;

use App\Ai\Tools\FnTool;
use App\Ai\Utility\ReadResponse;
use App\Utility\LogAi;
use Closure;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Responses\Data\FinishReason;

class AiMiddle
{

    protected LogAi $log;
    protected bool $isCall;

    public function __construct()
    {
        $this->log = new LogAi(isType: false);
        $this->isCall = false;
    }

    /**
     * Handle the pending generation step.
     */
    public function handle(PendingStep $step, Closure $next)
    {
        try {
            return $next($step)->then(function (StepResponse $response) {
                $FinishReason = $response->finishReason;
                $Tools = $response->toolCalls;
                if (count($Tools) === 0 && $FinishReason !== FinishReason::Stop) {
                    return json_encode(
                        [
                            "status" => 401,
                            "error" => true,
                            "note" => "Blocco middleware:Non esiste alcuna funzione da invocare, in quanto la richiesta non contiene i dati necessari"
                        ], JSON_PRETTY_PRINT
                    );
                }
                $nameTools = [];
                array_map(function ($item) use (&$nameTools) {
                    $nameTools[] = $item->name;
                }, $Tools);
                $this->log->insert('Tools: ' . implode("; ", $nameTools));
                $this->log->insert('Finish Reason: ' . $FinishReason->value);

                if ($FinishReason->value === 'stop') {
                    $read = new ReadResponse(json_encode($response->structured,true));
                    echo ">Assistant: \n{$read->msg()}\n";
                }
                if ($FinishReason->value === 'tool_calls' && in_array('FnTool', $nameTools, true)) {
                    if ($this->isCall) {
                        return json_encode(
                            [
                                "status" => 401,
                                "error" => true,
                                "note" => "Blocco middleware:Si è verificata un eccezione: il sistema ha invocato due volte la stessa funzione."
                            ], JSON_PRETTY_PRINT
                        );
                    }
                    $this->isCall = true;
                }
                return $response;
            });
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
}
