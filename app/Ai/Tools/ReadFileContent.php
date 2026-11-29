<?php

namespace App\Ai\Tools;

class ReadFileContent implements ToolInterface
{

    public function definition(): array
    {
       return  [
           'name'        => 'read_file_content',
           'description' => 'Read the content of a file.',
           'parameters'  => [
               'type'       => 'object',
               'properties' => [
                   'filePath' => ['type' => 'string', 'description' => 'The path to the file to read'],
               ],
               'required' => ['filePath'],
           ],
       ];
    }

    public function use(array $args = [])
    {
        $filePath = $args['filePath'] ?? null;

        return file_get_contents(base_path($filePath));
    }
}
