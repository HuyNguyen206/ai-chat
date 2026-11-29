<?php

namespace App\Ai\Tools;

interface ToolInterface
{
    public function definition(): array;

    public function use(array $args = []);
}
