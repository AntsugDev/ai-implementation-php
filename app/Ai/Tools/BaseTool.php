<?php

namespace App\Ai\Tools;

use App\Models\DatasetModel;
use App\Utility\LogAi;
use Carbon\Carbon;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;


class BaseTool implements Tool
{

    protected LogAi $log;
    protected string $custom_id;

    public function __construct(string $custom_id)
    {
        $this->log = new LogAi(isType: false);
        $this->custom_id = $custom_id;
    }

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Verifica se il prodotto è presente nel catalogo e se le quantità disponibili siano sufficienti a soddisfare la richiesta. Il risultato della verifica può portare a più risultati';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $response = "";
        try {
            $data = $request->validate([
                'products' => 'required|array|min:1',
                'products.*' => 'required|array:product,qta',
                'products.*.product' => 'required|string',
                'products.*.qta' => 'nullable|integer|min:1',
            ]);
            $products = $data['products'];
            $productsCount = count($products);
            $this->log->insert("Nr prodotti richiesti:\t{$productsCount}");

            $globalCollection = new Collection();
            foreach ($products as $product) {
                $dataProduct = $product['product'];
                $dataQta = $product['qta'];
                $dataset =  DatasetModel::where( 'prodotto','like',  "%{$dataProduct}%")->get();

                if($dataset->count() === 0){
                    $globalCollection->push([
                        'prodotto_richiesto' => $dataProduct,
                        'qta_richiesta' => $dataQta,
                        'presente_a_catalogo' => 'SI',
                        'qta_sufficiente' => false,
                        'status' => 404,
                        'prezzo' =>  0,
                        'totale' =>  0,
                        'note' => 'Non presente nel catalogo',
                        'error' => true
                    ]);
                    continue;
                }
                $dataset->each(function ($row) use($dataQta,$dataProduct, &$globalCollection) {
                    $qtaTotal = $row->quantita_scaffale + $row->quantita_magazzino;
                    $validRequest =$dataQta <= $qtaTotal;
                    $price = $row->prezzo;
                    $sconto = $row->sconto_percentuale > 0 ? $row->sconto_percentuale / 100 : 0;
                    $priceScontato = $sconto > 0 ? ($price - ($price * $sconto / 100)) : $price;
                    $totale = $price * $dataQta;
                    $globalCollection->push([
                        'prodotto_richiesto' => $dataProduct,
                        'marca' => $row->marca,
                        'qta_richiesta' => $dataQta,
                        'presente_a_catalogo' => 'SI',
                        'qta_sufficiente' => $validRequest,
                        'status' => $validRequest ? 200 : 406,
                        'prezzo' => $validRequest ? $priceScontato : 0,
                        'totale' => $validRequest ? $totale : 0,
                        'note' => $validRequest ? 'Acquistabile' : 'Non acquistabile',
                        'error' => !$validRequest
                    ]);
                });

            }
            $response = $globalCollection->toPrettyJson();
            Cache::put($this->custom_id, $globalCollection->toJson(), Carbon::now()->addMinutes(5));

        } catch (\Exception $exception) {
            $response =  json_encode([
                "status" => 500,
                "error" => true,
                "note" => "Eccezione BaseTool: {$exception->getMessage()}"
            ], JSON_PRETTY_PRINT);
        } finally {
            if ($response == "")
                $response =  json_encode([
                    "status" => 500,
                    "error" => true,
                    "note" => "Eccezione BaseTool: Impossibile procedere"], JSON_PRETTY_PRINT);

            $this->log->insert('Base tool response :'.$response);
            return  $response;
        }
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {

        return [
            'products' => $schema->array()
                ->items(
                    $schema->object(fn ($schema) => [
                        'product' => $schema->string()
                            ->required()
                            ->description('Nome del prodotto'),

                        'qta' => $schema->integer()
                            ->min(1)
                            ->required()
                            ->description('Quantità del prodotto richiesto'),
                    ])
                )
                ->required()
                ->description('Lista dei prodotti richiesti'),
        ];
    }
}
