<?php

namespace App\Ai\Tools;

use FilesystemIterator;
use Generator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Shared helpers for file tools. Every path the agent supplies is relative to
 * the project root and must stay inside it.
 */
trait InteractsWithProjectFiles
{
    /** Directories that are never listed, globbed or searched. */
    private const SKIPPED_DIRECTORIES = ['vendor', 'node_modules', '.git'];

    protected function projectRoot(): string
    {
        return realpath(base_path());
    }

    /**
     * Absolute path of an existing project-relative path, or null when it
     * does not exist or resolves outside the project (e.g. via "..").
     */
    protected function resolveInsideProject(string $path): ?string
    {
        $real = realpath(base_path(ltrim($path, '/')));

        if ($real === false || !$this->isInsideProject($real)) {
            return null;
        }

        return $real;
    }

    protected function isInsideProject(string $absolutePath): bool
    {
        $root = $this->projectRoot();

        return $absolutePath === $root || str_starts_with($absolutePath, $root . DIRECTORY_SEPARATOR);
    }

    /**
     * Yields project-relative paths of every file under an absolute directory
     * that lies inside the project, skipping SKIPPED_DIRECTORIES.
     *
     * @return Generator<int, string>
     */
    protected function projectFiles(string $absoluteDirectory): Generator
    {
        $root = $this->projectRoot();

        $iterator = new RecursiveIteratorIterator(
            new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator($absoluteDirectory, FilesystemIterator::SKIP_DOTS),
                fn (SplFileInfo $current) => !($current->isDir()
                    && in_array($current->getFilename(), self::SKIPPED_DIRECTORIES, true)),
            ),
            RecursiveIteratorIterator::LEAVES_ONLY,
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                yield substr($file->getPathname(), strlen($root) + 1);
            }
        }
    }

    /**
     * Converts a glob pattern to a regex: "*" matches within one path segment,
     * "?" matches one character, "**" matches across directories.
     */
    protected function globToRegex(string $glob): string
    {
        $regex = '';
        $length = strlen($glob);

        for ($i = 0; $i < $length; $i++) {
            $char = $glob[$i];

            if ($char === '*' && ($glob[$i + 1] ?? '') === '*') {
                $i++;
                if (($glob[$i + 1] ?? '') === '/') {
                    $i++;
                    $regex .= '(?:.*/)?';
                } else {
                    $regex .= '.*';
                }
            } elseif ($char === '*') {
                $regex .= '[^/]*';
            } elseif ($char === '?') {
                $regex .= '[^/]';
            } else {
                $regex .= preg_quote($char, '#');
            }
        }

        return '#^' . $regex . '$#';
    }
}
