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
        try {
            return $next($step)->then(function (StepResponse $response) {
                $FinishReason = $response->finishReason;
                $Tools = $response->toolCalls;
                if (count($Tools) === 0 && $FinishReason !== FinishReason::Stop) {
                    throw new \Exception("Non esiste alcuna funzione da invocare, in quanto la richiesta non contiene i dati necessari");
                }
                $nameTools = [];
                array_map(function ($item) use (&$nameTools) {
                    $nameTools[] = $item->name;
                }, $Tools);
                $this->log->insert('Tools: ' . implode("; ", $nameTools));
                $this->log->insert('Finish Reason: ' . $FinishReason->value);

                echo ">Reason: " . $FinishReason->value . "\n";
                echo ">Tools: " . implode("; ", $nameTools) . "\n";


                return $response;
            });
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }
}
