<?php

namespace App\Console\Commands;

use App\Ai\Agents\BaseAgent;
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

            $id = str_shuffle(Carbon::now()->timestamp . Str::replace('-', '', Str::uuid7()->toString()));
            $rTest = new ProgressBar(new ConsoleOutput(), $questions->count());
            $user = User::where('email', 'admin@admin.com')->first();
            $agent = new BaseAgent($id, $log);
            $questions->each(function ($question) use (&$rTest, $log, $id, $user, $agent) {
                echo ">User:\t {$question}\n";
                $log->start();
                $log->insert("User:\t{$question}");
                $response = $agent
                    ->forUser($user)
                    ->prompt($question);
                $conversationId = $response->conversationId;
                $log->insert("conversationId:\t{$conversationId}");
                $log->insert("Response:\t{$response}");
                $read = new ReadResponse($response);
                echo $read->msg();
                $choice = $this->choice("Seleziona una scelta(Verrano mostrati i totali):", $read->choice());
                $anagrafica = $this->ask('Indicami Nome e Cognome a cui instestare l\'ordine: ');
                $indirizzo = $this->ask('Indicami l\'indirizzo completo dell\'ordine:  ');
                $newMsg = $read->new_message($choice, [$anagrafica, $indirizzo]);
                echo ">User:\t {$newMsg}\n";
                $log->insert("User:\t{$newMsg}");
                $response = $agent->continue($conversationId, as: $user)->prompt($newMsg);
                $decisions =[];
                if ($response->hasPendingApprovals()) {
                    foreach ($response->pendingApprovals as $approval) {
                        $log->insert("Approval id:\t{$approval->id}");
                        $confirm_question = ReadResponse::conferma_ordine($approval->arguments);
                        $confirm = $this->confirm($confirm_question, true);

                        $decisions[$approval->id] = $confirm
                            ? Decision::approve()
                            : Decision::reject('Ordine non approvato');
                    }

                    $log->insert("Decision:\t" . json_encode($decisions));
                    if (count($decisions) === 0) throw new \Exception("Nessun decisione trovata");
                    $response = $agent
                        ->continue($conversationId, as: $user)
                        ->prompt(Decisions::from($decisions));
                    $log->insert("Response:\t{$response}");
                }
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
