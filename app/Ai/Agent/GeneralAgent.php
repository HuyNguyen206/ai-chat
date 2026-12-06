<?php

namespace App\Ai\Agent;

use App\Ai\Tools\GetCurrentTime;
use App\Ai\Tools\GetRevenue;
use App\Ai\Tools\ReadFileContent;
use App\Ai\Tools\WriteLog;

class GeneralAgent extends Agent
{
    protected $description = 'You are a general-purpose agent that can perform various tasks.';

    public function tools(): array
    {
        return [
            new GetCurrentTime,
            new WriteLog(),
            new ReadFileContent(),
            new GetRevenue
        ];
    }

    public function schema(): array
    {
        return [
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseJsonSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'response' => ['type' => 'string'],
                    ],
                    'required' => ['response'],
                    'additionalProperties' => false,
                ],
            ],
        ];
    }
}
