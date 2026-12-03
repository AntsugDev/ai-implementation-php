<?php

namespace App\Ai\Tools;

use App\Models\DatasetModel;
use App\Utility\LogAi;
use Illuminate\Contracts\JsonSchema\JsonSchema;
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
            if(is_array($get)){
                echo "\ncache ok\n";
                $nr_preventivi = count($get);
                $dati = json_encode($get, true);
                $response =  "Si possono creare nr.{$nr_preventivi}, con i seguenti dati {$dati}";
                $this->log->insert("FnTool response: " .$response."\n");
                return $response;
            }else
                throw new \Exception("Non ci sono i dati necessari per creare il preventivo");

        } catch (\Exception $exception) {
            return "Si è verificata un eccezione:{$exception->getMessage()}";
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
