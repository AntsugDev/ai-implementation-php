<?php

namespace App\Console\Commands;

use App\Ai\Agents\BaseAgent;
use App\Models\DatasetModel;
use App\Utility\Dataset;
use App\Utility\LogAi;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
            $questions->each(function ($question) use (&$rTest, $log, $id) {
                echo ">User:\t {$question}\n";
                $log->start();
                $log->insert("User:\t{$question}");
                $response = (new BaseAgent($id, $log))
                    ->forParticipant((object)["custom_id" => $id])
                    ->prompt($question);
                dd($response);
                $log->insert("Assistant:\n{$response}");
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
