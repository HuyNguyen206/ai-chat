<?php

namespace App\Ai\Tools;

use Illuminate\Support\Facades\Process;
use Throwable;

class RunBash implements ToolInterface
{
    private const TIMEOUT_SECONDS = 30;
    private const MAX_OUTPUT_CHARS = 10000;

    public function definition(): array
    {
        return [
            'name'        => 'run_bash',
            'description' => 'Run a bash command in the project root and return its exit code, stdout and stderr. '
                . 'Commands time out after 30 seconds and output is truncated to 10000 characters.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'command' => ['type' => 'string', 'description' => 'The bash command to run, e.g. "ls -la app/Ai" or "php artisan about"'],
                ],
                'required' => ['command'],
            ],
        ];
    }

    public function use(array $args = [])
    {
        $command = trim((string) ($args['command'] ?? ''));

        if ($command === '') {
            return 'Error: command must not be empty.';
        }

        try {
            $result = Process::path(base_path())
                ->timeout(self::TIMEOUT_SECONDS)
                ->run(['bash', '-c', $command]);
        } catch (Throwable $e) {
            return 'Error: command could not be run: ' . $e->getMessage();
        }

        return implode(PHP_EOL, [
            'exit code: ' . $result->exitCode(),
            'stdout:',
            $this->truncate($result->output()),
            'stderr:',
            $this->truncate($result->errorOutput()),
        ]);
    }

    private function truncate(string $output): string
    {
        if (strlen($output) <= self::MAX_OUTPUT_CHARS) {
            return $output;
        }

        return substr($output, 0, self::MAX_OUTPUT_CHARS) . PHP_EOL . '(output truncated)';
    }
}
