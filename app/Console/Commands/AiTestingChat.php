<?php

namespace App\Console\Commands;

use App\Ai\Agents\BaseAgent;
use App\Models\DatasetModel;
use App\Utility\Dataset;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Enums\Lab;
use Laravel\Prompts\Output\ConsoleOutput;
use Symfony\Component\Console\Helper\ProgressBar;
use function Laravel\Ai\agent;

#[Signature('ai-chat {--l=2} {--f=0}')]
#[Description('Command description')]
class AiTestingChat extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            echo "Avvio test tool ai ... \n";
            $count = DatasetModel::query()->count();
            if($count === 0) {
                (new Dataset())->run();
                echo "Dataset completato ($count righe)\n";
                sleep(1);
            }
            echo "Ai call ... \n";
            $limit = intval($this->option('l'));
            $limitFake = intval($this->option('f'));

            $questions = DatasetModel::generate_questions($limit, $limitFake);
            $rTest = new ProgressBar(new ConsoleOutput(),$questions->count());
            $questions->each(function ($question) use(&$rTest){
                Storage::disk('log')->append('chat_log.md',"**Start:".Carbon::now()->format('Y-m-d H:i:s')."**\n");
                Storage::disk('log')->append('chat_log.md', "- *User*:{$question}");
                $response = BaseAgent::make()->prompt($question);
                Storage::disk('log')->append('chat_log.md', "- *Assistant*:\n  {$response}");
                Storage::disk('log')->append('chat_log.md',"\n**End:".Carbon::now()->format('Y-m-d H:i:s')."**");
                $rTest->advance();
            });
            $rTest->finish();

        } catch (\Exception $exception) {
            echo $exception->getMessage();
        }
    }
}
