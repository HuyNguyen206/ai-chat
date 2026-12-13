<?php

namespace Tests\Unit;

use App\Ai\Agent\Agent;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AgentTest extends TestCase
{
    /**
     * A basic unit test example.
     */
    public function testPrepareAgentInstruction(): void
    {
        $agent = new Agent();

        self::assertSame('You are a helpful assistant.', $agent->instruction());
    }

    public function testPrepareAgentInstructionWithMion(): void
    {
        $agent = new Agent();

        file_put_contents(base_path('MION.md'), $guideLine = "## Coding Requirements \n\n - Favor PHPUnit over Pest for testing.");

        self::assertStringContainsString($guideLine, $agent->instruction());

        unlink(base_path('MION.md'));
    }
}
