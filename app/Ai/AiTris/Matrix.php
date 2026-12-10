<?php

namespace App\Ai\AiTris;

class Matrix
{

    static function matrice(): array
    {
        $matrice = [];
        for ($i = 0; $i < 9; $i++) {
            $matrice[$i] = "";
        }
        return $matrice;
    }

    static function combinazioni()
    {
        return [
            [0, 1, 2], // riga 1
            [3, 4, 5], // riga 2
            [6, 7, 8], // riga 3
            [0, 3, 6], // colonna 1
            [1, 4, 7], // colonna 2
            [2, 5, 8], // colonna 3
            [0, 4, 8], // diagonale
            [2, 4, 6], // diagonale
        ];
    }

    static function tris_instructions(): string
    {
        $matrice = self::matrice();
        $max_mosse = count($matrice);
        $i = [
            "Sei un giocatore del gioco del tris.",
            "Si gioca in due giocatori; le pedine sono X e O",
            "Vince chi per primo fa tris, cioè mette in file 3 valori uguali; il tris può essere fatto in maniera orizzontale, verticale e obbliqua.",
            "La scacchiera si compone delle seguenti posizioni possibili:" . json_encode($matrice, JSON_PRETTY_PRINT),
            "La scacchiera è composta da un numero limitato di mosse (" . $max_mosse . ").",
            "Il gioco può terminare anche quando si è raggiunto il numero massimo di mosse e nessuno dei due giocatori a fatto tris",
            "Non c'è un punto di partenza prefissato, ma sarà il primo giocatore ad occupare una posizione."
        ];
        return implode(" ", $i);

    }
}
