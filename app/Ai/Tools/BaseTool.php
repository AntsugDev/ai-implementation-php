<?php

namespace App\Ai\Tools;

use App\Models\DatasetModel;
use App\Utility\LogAi;
use Carbon\Carbon;
use Illuminate\Contracts\JsonSchema\JsonSchema;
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
            $response = [];
            $data = $request->validate([
                'products' => 'required|array',
                'products.*.product' => 'string|required',
                'products.*.qta' => 'integer|nullable',
            ]);
            $get = DatasetModel::where('prodotto', $data['product'])->get();
            $responseAi = [];
            if($get->count() === 0){
                $responseAi[] = [
                    "response" => "Product not found",
                    "status" => 404,
                    "error" => true
                ];
            }
            DatasetModel::where( 'prodotto','like',  '%'.$data['product'].'%')->get()->each(function ($dataset) use($data,&$response, &$responseAi){

                $qtaTotal = $dataset->quantita_scaffale+$dataset->quantita_magazzino;
                $validRequest = $data['qta'] <= $qtaTotal;
                $price = $dataset->prezzo;
                $sconto =$dataset->sconto_percentuale > 0 ?  $dataset->sconto_percentuale/100 :0;
                $priceScontato = $sconto > 0 ? ($price - ($price * $sconto / 100)) : $price;
                $totale =   $price* $data['qta'];
                $response[] = [
                    "product_request" => $data['product'],
                    "qta_request" => $data['qta'],
                    "marca" => $dataset->marca,
                    "prezzo" => $priceScontato,
                    "totale" => $totale,
                ];
                $responseAi[] = [
                    "response" => $validRequest ? "Richiesta soddisfatta" : "Le quantità richieste sono superiori a quelle presenti, si può procedere con la generazione del preventivo",
                    "status" => $validRequest ? 200 : 406,
                    "error" => !$validRequest,
                    "marca" => $dataset->marca,
                ];
            });
            $countData  = count($responseAi);
            Cache::put($this->custom_id, $response, Carbon::now()->addMinutes(5));
            $response =  "Questa è la risposta del controllo prodotto/quantità.\tLa ricerca ha fornito nr. {$countData} risultati:\t".json_encode($responseAi);
            $this->log->insert("BaseTool response: " .$response."\n");
            return $response;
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
            'products' => $schema->array()->required()->description('Lista dei prodotti richiesti'),
            "products.*.product" => $schema->string()->required()->description('Nome del prodotto'),
            'products.*.qta' => $schema->integer()->nullable()->description('quantità del prodotto richiesto')->min(0),
        ];
    }
}
