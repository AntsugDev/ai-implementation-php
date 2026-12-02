<?php

namespace App\Utility;

use App\Models\DatasetModel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\ConsoleOutput;

class Dataset
{

    protected function normalize($data): float|int
    {
        if(!is_null($data) && !empty($data)){
            return floatval($data);
        }
        return 0;

    }

    public function run(): bool
    {
        try {
            $dataGrezzo = explode("\r\n", Storage::disk('import')->get('prodotti_selezione.csv'));
            unset($dataGrezzo[0]);
            $body = $dataGrezzo;
            DB::delete("DELETE FROM dataset");
            $bar = new ProgressBar(new ConsoleOutput(), count($body));
            array_map(function ($row) use(&$bar){
                $item = explode(";", $row);
                if (array_key_exists(1, $item)) {
                    $qt1 = array_key_exists(7, $item) ? $this->normalize($item[7]) : 0;
                    $qt2 = array_key_exists(8, $item) ? $this->normalize($item[8]) : 0;
                    DatasetModel::create([
                        "prodotto" => $item[1],
                        "tipo" => $item[2],
                        "marca" => $item[4],
                        "prezzo" => $this->normalize($item[5]),
                        "sconto_percentuale" => $this->normalize($item[6]),
                        "quantita_scaffale" => $qt1,
                        "quantita_magazzino" => $qt2
                    ]);
                }
                $bar->advance();
            }, $body);
            $bar->finish();
            return true;
        } catch (\Exception $e) {
            throw $e;
        }

    }




}
