<?php

namespace App\Ai\Tools;

use App\Ai\Memory\MarkdownFileStore;
use App\Ai\Memory\Store;
use Illuminate\Support\Facades\Http;

class Memory implements ToolInterface
{
    public function __construct(public Store $store = new MarkdownFileStore())
    {
    }

    public function definition(): array
    {
        return [
            'name' => 'remember',
            'description' => <<<'DESC'
    Save a stable, long-term fact about the user or their project.

    Before remembering a fact, check whether it's already covered by the contents of the user's project guideline
    or existing memories. If it's already known, do not duplicate it.

    Use this tool only for information that will remain useful across future
    sessions. Good examples:
      - Stated preferences ("prefers Pest over PHPUnit", "uses tabs, not spaces")
      - Persistent project context ("works on a Laravel + Inertia codebase")
      - Identity ("goes by Jeffrey")

    Do NOT use this tool for:
      - Transient state ("currently debugging a route issue")
      - Conversational pleasantries ("said hello")
      - Sensitive data (credentials, API keys, personal identifiers the
        user hasn't volunteered as context)
      - Anything you've already remembered — check the existing memories
        in your instructions before adding a new one

    Phrase the memory as a concise, third-person statement that will
    make sense in a future conversation without context. Prefer
    "User prefers Pest over PHPUnit" over "They like Pest".
    DESC,
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'fact' => [
                        'type' => 'string',
                        'description' => 'The fact to remember, as a concise third-person statement'
                    ],
                ],
                'required' => ['fact'],
            ]
        ];
    }

    public function use(array $args = [])
    {
        $fact = $args['fact'];

        $currentMemories = $this->store->fetch();

        $updateMemories = $this->refresh($currentMemories, $fact);

        if ($updateMemories === $currentMemories) {
            return "Fact already known: " . $fact;
        }

        $this->store->update($updateMemories);

        return "Fact remembered: " . $fact;
    }

    private function refresh(?string $currentMemories, mixed $fact)
    {
        $response = Http::withHeaders([
            'x-goog-api-key' =>config('services.gemini.api_key')
        ])
            ->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent', [
                'systemInstruction' => [
                    'parts' => [
                        ['text' => <<<'INSTR'
                                            You maintain a small markdown scratch document of stable,
                                            long-term facts about a user.

                                            Given the existing markdown and a new candidate fact, return the
                                            full updated markdown document. Apply these rules:

                                            - If the candidate is genuinely new information, add it.
                                            - If the candidate is already represented (including rephrasings
                                              or subsets), return the existing markdown unchanged.
                                            - If the candidate is a more specific or more current version of
                                              an existing fact, replace the old fact with the new one.
                                            - If the candidate contradicts an existing fact, replace the old
                                              fact (the new fact is presumed more current).
                                            - Do not editorialize. Do not add facts that weren't in the
                                              inputs. Do not remove facts unrelated to the candidate.
                                            - Return only markdown. Do not wrap it in a code fence.
                        INSTR],
                    ],
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => "Existing markdown memory:\n\n{$currentMemories}\n\nCandidate fact:\n\n{$fact}"],
                        ],
                    ],
                ],
            ])
            ->throw()
            ->json();

           return $response['candidates'][0]['content']['parts'][0]['text'] ?? $currentMemories;

    }
}
