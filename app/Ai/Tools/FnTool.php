<?php

namespace App\Ai\Tools;

use App\Models\DatasetModel;
use App\Utility\LogAi;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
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
    { $response = "";
        try {

            if (Cache::has($this->custom_id)) {
                $get = json_decode(Cache::get($this->custom_id));
                $filter = array_values(array_filter($get, fn($f) => !$f->error));
                $response = json_encode($filter, JSON_PRETTY_PRINT);
                Cache::forget($this->custom_id);
            } else $response =  json_encode([
                "status" => 500,
                "error" => true,
                "note" => "Eccezione: Non esiste il dato per procedere con la richiesta di generazione dei preventivi"
            ], JSON_PRETTY_PRINT);
        } catch (\Exception $exception) {
            $response =  json_encode([
                "status" => 500,
                "error" => true,
                "note" => "Eccezione FnTool: {$exception->getMessage()}"
            ], JSON_PRETTY_PRINT);
        } finally {
            if ($response == "")
                $response =  json_encode([
                    "status" => 500,
                    "error" => true,
                    "note" => "Eccezione FnTool: Impossibile procedere"], JSON_PRETTY_PRINT);
            $this->log->insert("FnTool response: " . $response . "\n");
            return $response;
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
