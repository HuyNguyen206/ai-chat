<?php

namespace  App\Ai\Tools;

class GetCurrentTime implements ToolInterface
{

    public function definition(): array
    {
        return                 [
            'name'        => 'get_current_time',
            'description' => 'Get the current time of the app.',
//                    'parameters'  => [
//                        'type'       => 'object',
//                        'properties' => [
//                            'order_id' => ['type' => 'string', 'description' => 'The order ID, e.g. ORD-1234'],
//                        ],
//                        'required' => ['order_id'],
//                    ],
        ];
    }

    public function use(array $args = [])
    {
        return now()->toDateTimeString() . '|Vietnam time';
    }
}
