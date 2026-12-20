<?php

namespace App\Ai\Memory;

interface Store
{
    public function fetch(): ?string;

    public function update(string $memories);
}
