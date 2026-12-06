<?php

namespace App\Console\Commands;

use App\Ai\Agent\GeneralAgent;
use Illuminate\Console\Command;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;

class AgentCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'agent
                            {message? : Send a single message and print the reply; omit it for an interactive chat}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Chat with Google Gemini (free tier)';


    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $agent = new GeneralAgent();

        while (true) {
            $prompt = text('Prompt', required: true);
            $res = spin(fn() =>  $agent->prompt($prompt), 'Running...');

            dump($res);

            $this->info($res['response'] ?? 'No response from Gemini.');
        }
    }
}
