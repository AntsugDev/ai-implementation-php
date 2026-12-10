<?php

namespace App\Ai\Tools;

use App\Ai\AiTris\Matrix;
use App\Ai\AiTris\Workflow;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class FnTrisTool implements Tool
{

    protected string $id;
    protected ?int $nrMossa;

    /**
     * @param string $id
     */
    public function __construct(string $id, ?int $nrMossa)
    {
        $this->id = $id;
        $this->nrMossa = $nrMossa;
    }

    protected function update(array $matrice){

        foreach (Matrix::combinazioni() as [$a, $b, $c]) {
            if ($matrice[$a] !== '' && $matrice[$a] === $matrice[$b] && $matrice[$b] === $matrice[$c]) {
                return true;
            }
        }
        return false;
    }


    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Mostra lo stato aggiornato del gioco';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $response = [];
        $statoAttuale = Cache::get($this->id);
        try{
            if ($this->nrMossa >= 9)
                throw new \Exception("Non ci sono più posizioni disponibili");

            $data = $request->validate([
               "new_position" => "required|integer|min:0|max:8",
            ]);
            $posizione = $data["new_position"];
            if($posizione < 0 ||$posizione > 8){
                throw new \Exception("Posizione non consentita");
            }

            if(is_null($statoAttuale)){
                throw new \Exception("Non posso continuare la partita in quanto non conosco i dati aggiornati");
            }
            if (in_array($statoAttuale[$posizione], ['X', 'O']) ){
                $giocatore = $statoAttuale[$posizione] === 'X' ? 1 : 2;
                throw new \Exception("La posizione è già occupata dal giocatore {$giocatore}. Riprovare.");
            }

            $statoAttuale[$posizione] = 'O';

            if($this->update($statoAttuale)){
                $response = [
                    "status" => Workflow::end,
                    "message" => "Gioco terminato",
                    "dati_aggiornati" => $statoAttuale,
                ];
                Cache::forget($this->id);
                return json_encode($response);
            }

            Cache::put($this->id, $statoAttuale);

            $response =  [
               "status" => Workflow::update,
               "dati_aggiornati" => $statoAttuale,
                "message" => "Aggiornamento con successo!"
            ];


        }catch (\Exception $exception){
            $response =  [
                "status" => Workflow::exc,
                "message" => $exception->getMessage(),
                "dati_aggiornati" => $statoAttuale
            ];
        } finally {
            return json_encode($response, true);
        }
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            "new_position" =>$schema->integer()->required()->min(0)->max(8),
        ];
    }
}
