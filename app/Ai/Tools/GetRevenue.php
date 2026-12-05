<?php

namespace App\Ai\Tools;

class GetRevenue implements ToolInterface
{

    public function definition(): array
    {
       return  [
           'name'        => 'site_revenue',
           'description' => 'Get detail about daily/monthly/quarterly/yearly revenue in integer numbers (such as 200, 300, 400 ...).
            Once you have the result, please stop using this tool.',
           'parameters'  => [
               'type'       => 'object',
               'properties' => [
                   'period' => [
                       'type' => 'string',
                       'enum' => ['daily', 'monthly', 'quarterly', 'yearly'],
                       'description' => 'The period of time to fetch revenue data. It can be one of the following values: daily, monthly, quarterly, or yearly.',
                   ],
               ],
               'required' => ['period'],
           ]
       ];
    }

    public function use(array $args = [])
    {
        return match ($args['period'] ?? null) {
            'daily' => '$900',
            'monthly' => '$2000',
            'quarterly' => '$5000',
            'yearly' => '$10000',
            default => throw new \Exception('Invalid period. Please provide one of the following values: daily, monthly, quarterly, or yearly.'),
        };
    }
}
