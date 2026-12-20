<?php

namespace App\Ai\Agent;

use App\Ai\Attributes\CompactAfter;
use App\Ai\Memory\Store;
use App\Ai\Tools\GetCurrentTime;
use App\Ai\Tools\GetRevenue;
use App\Ai\Tools\Glob;
use App\Ai\Tools\ListFile;
use App\Ai\Tools\Memory;
use App\Ai\Tools\ReadFileContent;
use App\Ai\Tools\RunBash;
use App\Ai\Tools\SearchFile;
use App\Ai\Tools\WriteFileContent;

#[CompactAfter(3)]
class GeneralAgent extends Agent
{
    public function persona(): string
    {
        return 'You are a bit of jerk and are sarcastic with every reply';
    }

    public function tools(): array
    {
        return [
            new ReadFileContent(),
            new WriteFileContent(),
            new ListFile(),
            new SearchFile(),
            new RunBash(),
            new Glob(),
            new Memory
        ];
    }

    public function responseSchema(): array
    {
        return [
            'response' => ['type' => 'string'],
        ];
    }

    public function requiredResponseSchemeAttributes(): array
    {
        return ['response'];
    }
}
