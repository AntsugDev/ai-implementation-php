<?php

namespace App\Console\Commands;

use App\Ai\Agents\AiTris\TrisAgent;
use App\Ai\AiTris\Matrix;
use App\Ai\Utility\Chat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

#[Signature('tris-command')]
#[Description('Test uso ai gioco del tris')]
class TrisCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {

            $id = Str::random(10);
            $matrice = Matrix::matrice();
            $maxMosse = count($matrice);
            $agent = new TrisAgent($id, null);
            $user = User::where('email', 'admin@admin.com')->first();
            $chat = new Chat(id: null, newMsg: null, class_agent: $agent, user: $user);
            Cache::put($id, $matrice, Carbon::now()->addMinutes(2));
            $mossa = 1;
            echo "Mossa nr {$mossa}\n";
            $agent->setNrMossa($mossa);
            $chat->setNewMsg("Inizia il gioco dimmi la tua posizione");
            $response = $chat->chat_user();
            $chat->setId($response->conversationId);

            for ($i = 0; $i < $maxMosse; $i++) {
                $m = ++$mossa;
                echo "Mossa nr {$m}\n";
                $agent->setNrMossa($m);
                $chat->setNewMsg("Continua con le prossime mosse");
                $response = $chat->run();
                echo $response->text;
            }
            echo "Gioco terminato con successo!\n";
        } catch (\Exception $exception) {
            echo $exception->getMessage();
        }
    }

    protected
    function read_matrice(array $matrice): string
    {
        $string = "";
        $c = 0;
        array_map(function ($posizione) use (&$string, &$c) {

            $string .= $posizione . "| ";
            $c++;
            if ($c % 3 === 0) $string .= "\n - - - \n ";
        }, $matrice);
        return $string;
    }
}
