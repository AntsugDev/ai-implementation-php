<?php

namespace App\Ai\Tools;

use App\Models\DatasetModel;
use App\Utility\LogAi;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class FnTool implements Tool
{

    protected LogAi $log;
    protected string $custom_id;
    public function __construct(string $custom_id)
    {
        $this->log = new LogAi();
        $this->custom_id = $custom_id;
    }

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Estrae i dati del prodotto richiesto, per generare un preventivo';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        try {
            $get = Cache::get($this->custom_id);
            if(!is_null($get)){
                $filter = $get->filter(fn($f) => !$f['error']);
                $nr_preventivi = $filter->count();
                $dati = $filter->toPrettyJson();
                $response =  "Sono stati estratti solamanete i prodotti che hanno passato la verifica (nr.{$nr_preventivi}) e sono pronti per la generazione dei preventivi possibili:\n{$dati}";
                $this->log->insert("FnTool response: " .$response."\n");
                Cache::forget($this->custom_id);
                return $response;
            }else {
                echo 'prco diod';
                throw new \Exception("Non ci sono i dati necessari per creare il preventivo");
            }

        } catch (\Exception $exception) {
            dd($exception);
            return $exception->getMessage();
        }
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [

        ];
    }
}
