<?php

namespace App\Console\Commands;

use App\Ai\Agents\BaseAgent;
use App\Ai\Utility\Chat;
use App\Ai\Utility\ManagementApprove;
use App\Ai\Utility\ReadResponse;
use App\Models\DatasetModel;
use App\Models\User;
use App\Utility\Dataset;
use App\Utility\LogAi;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Ai\Approvals\Decision;
use Laravel\Ai\Approvals\Decisions;
use Laravel\Ai\Enums\Lab;
use Laravel\Prompts\Output\ConsoleOutput;
use Symfony\Component\Console\Helper\ProgressBar;
use function Laravel\Ai\agent;

#[Signature('ai-chat {--l=2} {--f=0} {--q=?}')]
#[Description('Command description')]
class AiTestingChat extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            echo "Start ... \n";
            $user = User::where('email', 'admin@admin.com')->first();
            $log = new LogAi(isType: false);
            $count = DatasetModel::query()->count();
            if ($count === 0) {
                (new Dataset())->run();
                echo "Dataset completato ($count righe)\n";
                sleep(1);
            }
            $limit = intval($this->option('l'));
            $limitFake = intval($this->option('f'));
            $onlyQuestion = $this->option('q');

            if ($onlyQuestion === '?')
                $questions = DatasetModel::generate_questions($limit, $limitFake);
            else {
                $questions = new Collection();
                $questions->push($onlyQuestion);
            }
            $rTest = new ProgressBar(new ConsoleOutput(), $questions->count());

            // todo inizio lavori agente ....

            $agent = new BaseAgent($log);
            $chat = new Chat(id: null, newMsg: null, class_agent: $agent, user: $user);
            $agent->setCustomId($chat->generate_id());

            $questions->each(function ($question) use (&$rTest, $log, $user, $agent, &$chat) {
                $log->start();
                echo ">\tUser:\t{$question}\n";
                $chat->setNewMsg($question);
                $response = $chat->chat_user();
                $chat->setId($response->conversationId);
                $read = new ReadResponse($response);

                $choice = $this->choice("Seleziona una scelta(Verrano mostrati i totali):", $read->choice());
                $anagrafica = $this->ask('Indicami Nome e Cognome a cui instestare l\'ordine: ');
                $indirizzo = $this->ask('Indicami l\'indirizzo completo dell\'ordine:  ');
                $newMsg = $read->new_message($choice, [$anagrafica, $indirizzo]);
                $chat->setNewMsg($newMsg);
                echo ">\tUser:\t{$newMsg}\n";
                $response = $chat->run();
                $response = (new ManagementApprove(isApproved: $response->hasPendingApprovals(), listApproved: $response->pendingApprovals, user: $user, class_agent: $agent, id: $chat->getConversationId()))
                    ->run($this);
                $log->end();
                $rTest->advance();
            });
            $rTest->finish();

        } catch (\Exception $exception) {
            dd($exception);
            echo "Eccezione: " . $exception->getMessage();
        }
    }
}
