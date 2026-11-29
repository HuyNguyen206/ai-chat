<?php

namespace App\Ai\Tools;

use Illuminate\Support\Facades\Log;

class WriteLog implements ToolInterface
{

    public function definition(): array
    {
       return  [
           'name'        => 'add_log',
           'description' => 'Add a message to log.',
           'parameters'  => [
               'type'       => 'object',
               'properties' => [
                   'logMessage' => ['type' => 'string', 'description' => 'The log message to add'],
               ],
               'required' => ['logMessage'],
           ],
       ];
    }

    public function use(array $args = [])
    {
        $logMessage = $args['logMessage'] ?? '';

        Log::info('Agent log: ' . $logMessage);
    }
}
