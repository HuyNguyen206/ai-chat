<?php

namespace App\Console\Commands;

use App\Ai\Tools\GetCurrentTime;
use App\Ai\Tools\GetRevenue;
use App\Ai\Tools\ReadFileContent;
use App\Ai\Tools\ToolInterface;
use App\Ai\Tools\WriteLog;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
     * The conversation so far, in Gemini's "contents" format.
     *
     * @var array<int, array{role: string, parts: array<int, array{text: string}>}>
     */
    private array $history = [];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
//        $toolNameKeys = collect($this->tools())->mapWithKeys(function(ToolInterface $tool) {
//            return [$tool->definition()['name'] => $tool];
//        });
//        dd($toolNameKeys);
        while (true) {
            $message = text('Message', required: true);
            $this->history[] = ['role' => 'user', 'parts' => [['text' => $message]]];

            $response = $this->callAI();

            dump($response);

            $innerLoopApiCallCount = 0;
            $callToolCount = 0;

            while (($functionCalls = $this->getFunctionCall($response)) && $functionCalls->isNotEmpty()) {
                $innerLoopApiCallCount++;

                $parts = $response['candidates'][0]['content']['parts'];
                foreach ($parts as $index => $part) {
                    if (isset($part['functionCall']['args'])) {
                        $part['functionCall']['args'] = (object) ($function['args'] ?? []);
                    }
                    $parts[$index] = $part;
                }
                $this->history[] = ['role' => 'model', 'parts' => $parts];

                $toolNameKeys = collect($this->tools())->mapWithKeys(function(ToolInterface $tool) {
                    return [$tool->definition()['name'] => $tool];
                });

                $functionCalls->each(function($functionCall) use (&$callToolCount, $toolNameKeys) {
                    $callToolCount++;

                    $function = $functionCall['functionCall'];

                    $result = $toolNameKeys[$function['name']]->use(args: ($function['args'] ?? []));

//                    $result = $this->{$function['name']}(...($function['args'] ?? []));

                    $functionResponse = [
                        'name' => $function['name'],
                        'response' => ['result' => $result],
                    ];
                    if (isset($function['id'])) {
                        $functionResponse['id'] = $function['id'];
                    }
                    $this->history[] = ['role' => 'user', 'parts' => [['functionResponse' => $functionResponse]]];
                    $this->info('This tool has been called: ' . $function['name']);
                });
                dump($this->history);

                $response = $this->callAI();

                dump($response);
            }

                $aiResponseMessage = $response['candidates'][0]['content']['parts'][0]['text'] ?? 'No response from Gemini.';
                $this->history[] = ['role' => 'model', 'parts' => [['text' => $aiResponseMessage]]];
                $this->info($aiResponseMessage);
                $this->info('Inner loop Api Call Count: ' . $innerLoopApiCallCount);
                $this->info('Total call Tool Count: ' . $callToolCount);

        }
    }

    protected function tools(): array
    {
        return [
                new GetCurrentTime,
                new WriteLog(),
                new ReadFileContent(),
                new GetRevenue
           ];
    }

    protected function readTools(): array
    {
        $definitions = [];
        foreach ($this->tools() as $tool) {
            $definitions[] = $tool->definition();
        }

        return [[
            'functionDeclarations' => $definitions,
        ]];
    }

    /**
     * @return mixed
     */
    public function callAI(): mixed
    {
        $response = spin(fn() => Http::withHeaders(['x-goog-api-key' => config('services.gemini.api_key')])
            ->timeout(60)
            ->post(sprintf(
                'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
                config('services.gemini.model'),
            ), [
                    'contents' => $this->history,
                    'tools' => $this->readTools(),
                ]
            )
            ->throw()
            ->json(),
            'Running...'
        );
        return $response;
    }

    public function getFunctionCall($response)
    {
        $parts = $response['candidates'][0]['content']['parts'];

        return collect($parts)
            ->filter(function($functionCall) {
                return !empty($functionCall['functionCall']);
            });
    }
}
