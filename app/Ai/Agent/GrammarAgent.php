<?php

namespace App\Ai\Agent;

use App\Ai\Tools\GetCurrentTime;
use App\Ai\Tools\GetRevenue;
use App\Ai\Tools\ReadFileContent;
use App\Ai\Tools\WriteLog;

class GrammarAgent extends Agent
{
    public function instruction(): string
    {
        return 'You are a helpful grammar AI assistant for third grade. Your sole job is to convert a sentence given via prompt into its various grammatical parts ';
    }


    public function schema(): array
    {
        return [
            'nouns' => ['type' => 'string'],
            'adjectives' => ['type' => 'string'],
            'verbs' => ['type' => 'string'],
        ];
    }

    public function requiredSchemeAttributes(): array
    {
        return ['nouns', 'adjectives', 'verbs'];
    }
}
