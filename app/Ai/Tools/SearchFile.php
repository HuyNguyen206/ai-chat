<?php

namespace App\Ai\Tools;

class SearchFile implements ToolInterface
{
    use InteractsWithProjectFiles;

    private const MAX_RESULTS = 100;
    private const MAX_FILE_BYTES = 1048576; // 1 MB
    private const MAX_LINE_CHARS = 300;

    public function definition(): array
    {
        return [
            'name'        => 'search_file_content',
            'description' => 'Search the text inside project files for a literal string (case-sensitive). '
                . 'Returns matching lines as "path:line: text", up to 100 results. Skips vendor, node_modules and .git.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'query'       => ['type' => 'string', 'description' => 'The exact text to search for'],
                    'directory'   => ['type' => 'string', 'description' => 'Folder to search in, relative to the project root. Defaults to the whole project.'],
                    'filePattern' => ['type' => 'string', 'description' => 'Optional glob to limit which files are searched by relative path, e.g. "app/**/*.php"'],
                ],
                'required' => ['query'],
            ],
        ];
    }

    public function use(array $args = [])
    {
        $query = (string) ($args['query'] ?? '');

        if ($query === '') {
            return 'Error: query must not be empty.';
        }

        $directory = (string) ($args['directory'] ?? '.');
        $absolute = $this->resolveInsideProject($directory === '' ? '.' : $directory);

        if ($absolute === null || !is_dir($absolute)) {
            return 'Error: folder not found inside the project: ' . $directory;
        }

        $filePattern = isset($args['filePattern']) && $args['filePattern'] !== ''
            ? $this->globToRegex((string) $args['filePattern'])
            : null;

        $results = [];

        foreach ($this->projectFiles($absolute) as $relativePath) {
            if ($filePattern !== null && !preg_match($filePattern, str_replace(DIRECTORY_SEPARATOR, '/', $relativePath))) {
                continue;
            }

            $path = $this->projectRoot() . DIRECTORY_SEPARATOR . $relativePath;

            if (filesize($path) > self::MAX_FILE_BYTES) {
                continue;
            }

            $contents = file_get_contents($path);

            if ($contents === false || str_contains($contents, "\0")) {
                continue; // unreadable or binary
            }

            foreach (preg_split('/\r\n|\r|\n/', $contents) as $index => $line) {
                if (!str_contains($line, $query)) {
                    continue;
                }

                $results[] = sprintf(
                    '%s:%d: %s',
                    $relativePath,
                    $index + 1,
                    mb_strimwidth(trim($line), 0, self::MAX_LINE_CHARS, '...'),
                );

                if (count($results) >= self::MAX_RESULTS) {
                    $results[] = '(results truncated at ' . self::MAX_RESULTS . ')';
                    return implode(PHP_EOL, $results);
                }
            }
        }

        return empty($results)
            ? 'No matches for: ' . $query
            : implode(PHP_EOL, $results);
    }
}
