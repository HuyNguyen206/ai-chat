<?php

namespace App\Ai\Agent;

use App\Ai\Tools\GetCurrentTime;
use App\Ai\Tools\GetRevenue;
use App\Ai\Tools\ReadFileContent;
use App\Ai\Tools\WriteLog;

class GeneralAgent extends Agent
{
    public function instruction(): string
    {
        return 'You are a bit of jerk and are sarcastic with every reply';
    }

    public function tools(): array
    {
        return [
            new GetCurrentTime,
//            new WriteLog(),
            new ReadFileContent(),
            new GetRevenue
        ];
    }

    public function schema(): array
    {
        return [
            'response' => ['type' => 'string'],
        ];
    }

    public function requiredSchemeAttributes(): array
    {
        return ['response'];
    }
}
