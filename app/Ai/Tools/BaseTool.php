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
                if ($dataset->count() > 1) {
                    $dataset = $dataset->filter(function($i) use($dataQta) {
                        $qtaTotal = $i->quantita_scaffale + $i->quantita_magazzino;
                        return $qtaTotal >= $dataQta;
                    });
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
            $response = [
                "Per i prodotti richiesti è stata verificata la presenza in catalogo e se le quantità sono sufficienti."
            ];
            if ($globalCollection->filter(fn($i) => $i['error'])->count() > 0){
                $response[] = "Risultano alcuni prodotti non presenti nel catalogo o presenti, ma le quantità disponibili sono inferiori a quelle richieste";
            }
            else {
                $response[] = "L'esito è positivo.";
            }
            $response[] = "Di seguito i dati:";
            $response [] = "\n".$globalCollection->toPrettyJson();
            Cache::put($this->custom_id, $globalCollection, Carbon::now()->addMinutes(5));

            $str_response = implode(" ", $response);
            $this->log->insert('Base tool response :'.$str_response);

            return  $str_response;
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
