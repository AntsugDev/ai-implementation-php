<?php

namespace App\Models;

use App\Utility\Dataset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class DatasetModel extends Model
{
    public $timestamps = false;
    protected $table = "dataset";

    protected $fillable = [
        "prodotto", "tipo", "marca", "prezzo", "sconto_percentuale", "quantita_scaffale", "quantita_magazzino"
    ];

    protected static function validate(): bool
    {
        try {
            if (DatasetModel::count() === 0) {
                return (new Dataset())->run();

            }
            return true;
        } catch (\Exception $exception) {
            throw new \Exception($exception->getMessage());
        }

    }

    /**
     * @throws \Exception
     */
    public static function generate_questions(int $limit = 2, int $limitFake = 0): Collection
    {
        try {
            $questions = new Collection();
            if (self::validate()) {
                for ($i = 0; $i < $limit; $i++) {
                    $random = DatasetModel::query()->inRandomOrder()->first();
                    $qtaRandom = rand(1, 100);
                    $questions->push("Per il prodotto {$random->prodotto} si richiedono le quantità nr. {$qtaRandom}");
                }

                if ($limitFake > 0) {
                    for ($i = 0; $i < $limitFake; $i++) {
                        $random = $random = DatasetModel::query()->inRandomOrder()->first();
                        $questions->push("Il prodotto {$random->prodotto} é disponibile?");
                    }

                    $questions->push("Per il prodotto AAAAA si richiedono le quantità nr. 1");
                    $questions->push("Vorrei fare un preventivo");
                    $questions->push("Ciao");

                }
                return $questions;
            }
        } catch (\Exception $exception) {
            throw $exception;
        }

    }
}
