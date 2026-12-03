<?php

namespace App\Ai\Middleware;

use App\Utility\LogAi;
use Closure;
use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Responses\Data\FinishReason;

class AiMiddle
{

    protected LogAi $log;

    public function __construct()
    {
        $this->log = new LogAi(isType: false);
    }

    /**
     * Handle the pending generation step.
     */
    public function handle(PendingStep $step, Closure $next)
    {
        return $next($step)->then(function (StepResponse $response) {
            $FinishReason = $response->finishReason;
            $Tools = $response->toolCalls;
            if (count($Tools) === 0 && $FinishReason !== FinishReason::Stop) {
                throw new \Exception("Non esiste alcuna funzione da invocare, in quanto la richiesta non contiene i dati necessari");
            }
            $this->log->insert('Tools: ' . json_encode($Tools, true));
            $this->log->insert('Finish Reason: ' . json_encode($FinishReason, true));
            return $response;
        });

        // return $next($step);
    }
}
