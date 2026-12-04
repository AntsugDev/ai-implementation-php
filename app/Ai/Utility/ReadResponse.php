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
                $choice[] = number_format($item['totale_preventivo'], 2) . " €";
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

    protected function __filter(float $choice)
    {
        try {
            $preventivi = $this->read(2);
            $filtered = array_values(array_filter($preventivi, fn($i) => floatval($i['totale_preventivo']) == $choice));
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
            $convert_choice = $this->__filter(floatval(trim(str_replace('€', '', $choice))));
            $oggetto = json_encode($convert_choice['oggetti_preventivo'],true);
            return "Ho scelto il preventivo nr. {$convert_choice['id_preventivo']}({$oggetto}). Il preventivo dovrà essere creato per la seguente anagrafica:" . implode(', ', $anagrafica);
        } catch (\Exception $e) {
            throw $e;
        }

    }


}
