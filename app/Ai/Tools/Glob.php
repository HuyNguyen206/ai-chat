<?php

namespace App\Ai\Tools;

class Glob implements ToolInterface
{
    use InteractsWithProjectFiles;

    private const MAX_RESULTS = 200;

    public function definition(): array
    {
        return [
            'name'        => 'glob_files',
            'description' => 'Find files in the project whose relative path matches a glob pattern. Please breakdown the list into multiple lines if there are many files/folders. '
                . 'Supports "*" (within one folder), "?" (one character) and "**" (any folders), '
                . 'e.g. "app/**/*.php" or "config/*.php". Returns up to 200 matching file paths.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'pattern' => ['type' => 'string', 'description' => 'The glob pattern, relative to the project root, e.g. "app/**/*.php"'],
                ],
                'required' => ['pattern'],
            ],
        ];
    }

    public function use(array $args = [])
    {
        $pattern = trim((string) ($args['pattern'] ?? ''));

        if ($pattern === '' || str_starts_with($pattern, '/') || str_contains($pattern, '..')) {
            return 'Error: pattern must be non-empty, relative to the project root, and must not contain "..".';
        }

        $regex = $this->globToRegex($pattern);
        $matches = [];

        foreach ($this->projectFiles($this->projectRoot()) as $relativePath) {
            if (preg_match($regex, str_replace(DIRECTORY_SEPARATOR, '/', $relativePath))) {
                $matches[] = $relativePath;

                if (count($matches) >= self::MAX_RESULTS) {
                    break;
                }
            }
        }

        if (empty($matches)) {
            return 'No files match pattern: ' . $pattern;
        }

        sort($matches);

        return implode(PHP_EOL, $matches)
            . (count($matches) >= self::MAX_RESULTS ? PHP_EOL . '(results truncated at ' . self::MAX_RESULTS . ')' : '');
    }
}
