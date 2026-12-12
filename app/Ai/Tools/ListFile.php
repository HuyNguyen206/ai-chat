<?php

namespace App\Ai\Tools;

class ListFile implements ToolInterface
{
    use InteractsWithProjectFiles;

    public function definition(): array
    {
        return [
            'name'        => 'list_files',
            'description' => 'List the files and folders directly inside a project folder. Folders are listed first. Please breakdown the list into multiple lines if there are many files/folders.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'directory' => ['type' => 'string', 'description' => 'The folder to list, relative to the project root. Use "." for the root.'],
                ],
                'required' => [],
            ],
        ];
    }

    public function use(array $args = [])
    {
        $directory = (string) ($args['directory'] ?? '.');
        $absolute = $this->resolveInsideProject($directory === '' ? '.' : $directory);

        if ($absolute === null) {
            return 'Error: folder not found inside the project: ' . $directory;
        }

        if (!is_dir($absolute)) {
            return 'Error: not a folder: ' . $directory;
        }

        $directories = [];
        $files = [];

        foreach (scandir($absolute) as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            $path = $absolute . DIRECTORY_SEPARATOR . $name;

            if (is_dir($path)) {
                $directories[] = '[dir]  ' . $name . '/';
            } else {
                $files[] = '[file] ' . $name . ' (' . filesize($path) . ' bytes)';
            }
        }

        $lines = array_merge($directories, $files);

        return empty($lines) ? 'The folder is empty: ' . $directory : implode(PHP_EOL, $lines);
    }
}
