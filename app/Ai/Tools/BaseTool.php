<?php

namespace App\Ai\Tools;

use App\Models\DatasetModel;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;


class BaseTool implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Verifica se il prodotto è presente nel catalogo e se le quantità disponibili siano sufficienti a soddisfare la richiesta.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        try {
            $response = [];
            $data = $request->validate([
                'product' => 'string|required',
                'qta' => 'integer|nullable',
            ]);
            $get = DatasetModel::where('prodotto', $data['product'])->get();
            if($get->count() === 0){
                $response[] = [
                    "product_request" => $data['product'],
                    "qta_request" => $data['qta'],
                    "response" => "Product not found",
                    "status" => 404,
                    "error" => true
                ];
            }
            DatasetModel::where('prodotto', $data['product'])->get()->each(function ($dataset) use($data,&$response){

                $qtaTotal = $dataset->quantita_scaffale+$dataset->quantita_magazzino;
                $validRequest = $data['qta'] <= $qtaTotal;
                $response[] = [
                    "product_request" => $data['product'],
                    "qta_request" => $data['qta'],
                    "response" => $validRequest ? "Richiesta soddisfatta" : "Le quantità richieste sono superiori a quelle presenti",
                    "status" => $validRequest ? 200 : 406,
                    "error" => $validRequest
                ];
            });
            return json_encode($response);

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
            'product' => $schema->string()->required()->description('nome del prodotto richiesto'),
            'qta' => $schema->integer()->nullable()->description('quantità del prodotto richiesto'),
        ];
    }
}
