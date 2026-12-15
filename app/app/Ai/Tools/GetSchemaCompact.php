<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Services\SqlDoctor\QueryInspector;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Throwable;

final class GetSchemaCompact implements Tool
{
    public function description(): Stringable|string
    {
        return 'Inspect compact column and index metadata for a permitted table.';
    }

    public function handle(Request $request): Stringable|string
    {
        try {
            return json_encode(
                $this->inspect((string) $request['table']),
                JSON_THROW_ON_ERROR
            );
        } catch (Throwable) {
            return '{"error":"Diagnostic request rejected or failed."}';
        }
    }

    public function inspect(string $table): array
    {
        if (!in_array($table, QueryInspector::TABLES, true)) {
            throw new \InvalidArgumentException(
                'Table is not permitted.'
            );
        }

        $db = DB::connection('doctor');

        $columns = array_map(
            static fn ($column) => [
                'name' => $column->Field,
                'type' => $column->Type,
                'nullable' => $column->Null === 'YES',
            ],
            $db->select("SHOW COLUMNS FROM `$table`")
        );

        $indexes = [];

        foreach ($db->select("SHOW INDEX FROM `$table`") as $index) {
            $indexes[$index->Key_name][(int) $index->Seq_in_index]
                = $index->Column_name;
        }

        foreach ($indexes as &$indexColumns) {
            ksort($indexColumns);
            $indexColumns = array_values($indexColumns);
        }

        unset($indexColumns);

        return [
            'table' => $table,
            'columns' => $columns,
            'indexes' => $indexes,
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'table' => $schema->string()->required(),
        ];
    }
}
