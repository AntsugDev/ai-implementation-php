<?php

namespace App\Ai\Tools;

use App\Models\Ordini;
use App\Utility\LogAi;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Concerns\InteractsWithApprovals;
use Laravel\Ai\Contracts\Approvable;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class FinalTool implements Tool, Approvable
{
    use InteractsWithApprovals;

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
        return 'Genera l\'ordine, dopo la scelta dell\'utenza';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $response = [];
        try {
            $data = $request->validate([
                "id" => "required|integer",
                "anagrafica" => "required|string",
                "data_ordini" => "required|array",
            ]);
            $anagrafica = json_encode(explode(',', $data['anagrafica']));
            $ordine = Ordini::create([
                "data_ordini" => json_encode($data['data_ordini']),
                "data_anagrafica" => $anagrafica
            ]);
            $idOrdine = str_pad($ordine->id, 6, '0', STR_PAD_LEFT);
            $response = json_encode([
                "status" => 200,
                "error" => false,
                "note" => "Ordine creato con id {$idOrdine}"
            ], JSON_PRETTY_PRINT);


        } catch (\Exception $exception) {
            dd($exception);
            $response = json_encode([
                "status" => 500,
                "error" => true,
                "note" => "Eccezione FinalTool: {$exception->getMessage()}"
            ], JSON_PRETTY_PRINT);
        } finally {
            if ($response == "")
                $response = json_encode([
                    "status" => 500,
                    "error" => true,
                    "note" => "Eccezione FnTool: Impossibile procedere"], JSON_PRETTY_PRINT);
            $this->log->insert("FinalTool response: " . $response . "\n");
            return $response;
        }
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'anagrafica' => $schema->string()->required(),
            'data_ordini' => $schema->array()->items($schema->object([
                'nome' => $schema->string()->required(),
                'quantita' => $schema->integer()->required(),
                "marca" => $schema->string()->nullable(),
                'prezzo_unitario' => $schema->string()->required(),
                'totale_riga' => $schema->string()->required(),
            ]))->required(),
        ];
    }


}
