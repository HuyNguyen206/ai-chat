<?php

namespace App\Ai\Memory;

use Illuminate\Support\Facades\File;

class MarkdownFileStore implements Store
{
    public function fetch(): ?string
    {
        if (File::exists(base_path('MEMORY.md'))) {
            return File::get(base_path('MEMORY.md'));
        }

        return '';
    }

    public function update(string $memories)
    {
        File::put(base_path('MEMORY.md'), $memories);
    }
}
