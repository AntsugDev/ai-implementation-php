<?php

namespace App\Ai\Utility;

use Illuminate\Support\Collection;

class ReadResponse
{
    protected string $response;

    public function __construct($response)
    {
        $this->response = $response;
    }

    public function getResponse(): array
    {
        return json_decode($this->response, true);
    }

    protected function verify(array $response): bool
    {
        try {
            if (array_key_exists('message', $response) && array_key_exists('preventivi', $response)
            ) {
                return true;
            }
            return false;

        } catch (\Exception $e) {
            throw $e;
        }

    }

    protected function read(int $staus): array|string
    {
        try {
            $response = $this->getResponse();
            if ($this->verify($response)) {
                if ($staus === 1) return array_map(fn($item) => ['id_preventivo' => $item['id_preventivo'], 'totale_preventivo' => floatval($item['totale_preventivo'])], $response['preventivi']);
                else if ($staus === 2) return $response['preventivi'];
                else return $response['message'];

            } else throw new \Exception("Eccezione:Impossibile leggere i dati perchè non sono stati specificati alcuni campi essenziali.");
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function choice(): array
    {
        try {
            $preventivi = $this->read(1);
            $choice = [];
            array_map(function ($item) use (&$choice) {
                $choice[] = number_format($item['totale_preventivo'], 2) . " €({$item['id_preventivo']})";
            }, $preventivi);

            return $choice;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function msg(): string
    {
        try {
            $response = $this->read(3);
            return "> Assistant:\t" . $response;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    protected function __filter(int $choice)
    {
        try {
            $preventivi = $this->read(2);
            $filtered = array_values(array_filter($preventivi, fn($i) => $i['id_preventivo'] == $choice));
            if (count($filtered) > 0)
                return $filtered[0];
            else throw new \Exception("Eccezione: La soluzione scelta non esiste");
        } catch (\Exception $e) {
            throw $e;
        }

    }

    public function new_message(string $choice, array $anagrafica): string
    {

        try {
            $convert_choice = $this->__filter(intval(str_replace(')', '', str_replace('(', '', explode('€', $choice)[1]))));
            $oggetto = json_encode($convert_choice['oggetti_preventivo'], true);
            return "Ho scelto il preventivo nr. {$convert_choice['id_preventivo']}({$oggetto}). Il preventivo dovrà essere creato per la seguente anagrafica:" . implode(', ', $anagrafica);
        } catch (\Exception $e) {
            throw $e;
        }

    }

    public static function conferma_ordine(array $arguments)
    {
        try {
            $anagrafica = $arguments['anagrafica'];
            $ordine = "";
            $totale = 0;
            array_map(function ($item) use (&$ordine, &$totale) {
                $totale .= floatval($item['totale_riga']);
                $prezzo = number_format(floatval($item['prezzo_unitario']), 2) . " €";
                $tRiga = number_format(floatval($item['totale_riga']), 2) . " €";
                $ordine .= "-\t{$item['nome']}\t\t{$item['quantita']}*{$prezzo} = {$tRiga}€\n";
            }, $arguments['data_ordini']);

            return "Confermi il seguente ordine:\n {$ordine} \n per un totale di :{$totale}, da spedire a {$anagrafica}? S/N";

        } catch (\Exception $e) {
            throw $e;
        }
    }


}
