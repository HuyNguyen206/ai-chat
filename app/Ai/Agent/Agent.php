<?php

namespace App\Ai\Agent;

use App\Ai\Attributes\CompactAfter;
use App\Ai\Tools\ToolInterface;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use function Laravel\Prompts\spin;

class Agent
{
    public int $maxApiCall = 10;

    /**
     * The conversation so far, in Gemini's "contents" format.
     *
     * @var array<int, array{role: string, parts: array<int, array{text: string}>}>
     */
    public array $history = [];

    public function instruction(): string
    {
        $instruction = $this->persona();

        if (File::exists(base_path('MION.md'))) {
            $instruction = File::get(base_path('MION.md')) . "\n\n" . $instruction;
        }

        return $instruction;
    }

    public function persona(): string
    {
        return 'You are a helpful assistant.';
    }

    public function tools(): array
    {
        return [];
    }

    public function responseSchema(): array
    {
        return [];
    }

    public function requiredResponseSchemeAttributes(): array
    {
        return [];
    }

    public function baseResponseSchema()
    {
        return [
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseJsonSchema' => [
                    'type' => 'object',
                    'properties' => $this->responseSchema(),
                    'required' => $this->requiredResponseSchemeAttributes(),
                    'additionalProperties' => false,
                ],
            ],
        ];
    }

    public function messages(): array
    {
        return $this->history;
    }

    public function getFunctionCall($response)
    {
        $parts = $response['candidates'][0]['content']['parts'];

        return collect($parts)
            ->filter(function($functionCall) {
                return !empty($functionCall['functionCall']);
            });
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

    public function prompt(string $prompt)
    {
        $attributes = (new \ReflectionClass($this))->getAttributes(CompactAfter::class);

        $config = $attributes ? $attributes[0]?->newInstance() : new CompactAfter(30);

        if ($this->shouldCompact($config)) {
            //compact and sumarize the history
            $this->compact();
        }

        $this->history[] = ['role' => 'user', 'parts' => [['text' => $prompt]]];

        $maxCall = 0;

        $response = $this->callAI();
        $maxCall++;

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

                Log::info('This tool has been called: ' . $function['name']);
            });

            dump($this->history);

            if ($maxCall > $this->maxApiCall) {
                throw new \Exception('Max API call reached: ' . $this->maxApiCall);
            }

            $response = $this->callAI();
            $maxCall++;

            dump($response);
        }

        $aiResponseMessage = $response['candidates'][0]['content']['parts'][0]['text'] ?? 'No response from Gemini.';

        $this->history[] = ['role' => 'model', 'parts' => [['text' => $aiResponseMessage]]];
        dump('history: ', $this->history);

        Log::info('Agent log: ' . $aiResponseMessage);
        Log::info('Inner loop Api Call Count: ' . $innerLoopApiCallCount);
        Log::info('Total call Tool Count: ' . $callToolCount);

        return json_decode($aiResponseMessage, true);
    }

    /**
     * @return mixed
     */
    public function callAI(bool $useTools = true): mixed
    {
        return Http::withHeaders(['x-goog-api-key' => config('services.gemini.api_key')])
            ->timeout(60)
            ->post(sprintf(
                'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
                config('services.gemini.model'),
            ), [
                    'contents' => $this->history,
                    'tools' => $useTools ? $this->readTools() : [],
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $this->instruction()],
                        ],
                    ],
                    ...$this->baseResponseSchema()
                ]
            )
            ->throw()
            ->json();
    }

    public function shouldCompact(CompactAfter $config): bool
    {
        return count($this->history) > $config->threshold;
    }

    /**
     * @return array
     */
    public function compact(): array
    {
        $this->history[] = [
            'role' => 'user',
            'parts' => [
                ['text' => 'Please summarize the conversation history concisely. Preserve key facts, decision, tool results and unsolved questions. Do not use any tool.
                Omit pleasantries and redundant exchanges']
            ]
        ];

        $response = $this->callAI(false);
        dump('Response from compact: ', $response);
        $aiResponseMessage = $response['candidates'][0]['content']['parts'][0]['text'] ?? 'No response from Gemini.';

        $this->history = [
            [
                'role' => 'model',
                'parts' => [
                    ['text' => 'Summary of the conversation: \n\n' . $aiResponseMessage]
                ]
            ]
        ];

        return array($response, $aiResponseMessage);
    }
}
