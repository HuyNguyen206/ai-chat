<?php

namespace App\Ai\Tools;

class WriteFileContent implements ToolInterface
{
    use InteractsWithProjectFiles;

    private const PROTECTED_FOLDERS = ['vendor', 'node_modules', '.git'];

    public function definition(): array
    {
        return [
            'name'        => 'write_file_content',
            'description' => 'Write text content to a file in the project, creating the file and any missing folders. '
                . 'An existing file is overwritten completely. Files in vendor, node_modules, .git and .env files cannot be written.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'filePath' => ['type' => 'string', 'description' => 'The file to write, relative to the project root'],
                    'content'  => ['type' => 'string', 'description' => 'The full text content to write to the file'],
                ],
                'required' => ['filePath', 'content'],
            ],
        ];
    }

    public function use(array $args = [])
    {
        $filePath = trim((string) ($args['filePath'] ?? ''), '/ ');
        $content = (string) ($args['content'] ?? '');

        if ($filePath === '') {
            return 'Error: filePath must not be empty.';
        }

        $relative = $this->normalizeRelative($filePath);

        if ($relative === null) {
            return 'Error: path must stay inside the project: ' . $filePath;
        }

        $segments = explode('/', $relative);
        $basename = end($segments);

        if (array_intersect($segments, self::PROTECTED_FOLDERS) || str_starts_with($basename, '.env')) {
            return 'Error: writing to this path is not allowed: ' . $filePath;
        }

        $absolute = $this->projectRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

        // Guard against a symlinked folder that points outside the project.
        $existingAncestor = dirname($absolute);
        while (!file_exists($existingAncestor) && $existingAncestor !== dirname($existingAncestor)) {
            $existingAncestor = dirname($existingAncestor);
        }
        if (!$this->isInsideProject(realpath($existingAncestor) ?: '')) {
            return 'Error: path must stay inside the project: ' . $filePath;
        }

        if (is_dir($absolute)) {
            return 'Error: path is a folder, not a file: ' . $filePath;
        }

        if (!is_dir(dirname($absolute)) && !mkdir(dirname($absolute), 0775, true)) {
            return 'Error: could not create folder for: ' . $filePath;
        }

        $bytes = file_put_contents($absolute, $content);

        if ($bytes === false) {
            return 'Error: could not write file: ' . $filePath;
        }

        return 'Wrote ' . $bytes . ' bytes to ' . $relative;
    }

    /**
     * Collapses "." and ".." segments without touching the filesystem.
     * Returns null when the path climbs above the project root.
     */
    private function normalizeRelative(string $path): ?string
    {
        $parts = [];

        foreach (explode('/', str_replace('\\', '/', $path)) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                if (empty($parts)) {
                    return null;
                }
                array_pop($parts);
                continue;
            }

            $parts[] = $segment;
        }

        return empty($parts) ? null : implode('/', $parts);
    }
}
