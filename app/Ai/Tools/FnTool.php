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

            if(Cache::has($this->custom_id)) {
                $get = json_decode(Cache::get($this->custom_id));
                $filter =array_values(array_filter($get, fn($f) => !$f->error));
                $nr_preventivi = count($filter);
                $json = json_encode($filter, JSON_PRETTY_PRINT);
                $response =  "Sono stati estratti solamanete i prodotti che hanno passato la verifica (nr.{$nr_preventivi}) e sono pronti per il preventivo:\n{$json}";
                $this->log->insert("FnTool response: " .$response."\n");
                Cache::forget($this->custom_id);
                return $response;
            }
            else return 'Eccezione:Non ci sono gli elementi necessari per definire i preventivi.';
        } catch (\Exception $exception) {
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
