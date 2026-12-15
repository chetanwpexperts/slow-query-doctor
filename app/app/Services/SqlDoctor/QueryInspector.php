<?php

declare(strict_types=1);

namespace App\Services\SqlDoctor;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class QueryInspector
{
    public const TABLES = [
        'customers',
        'products',
        'orders',
    ];

    public function __construct(
        private readonly QueryValidator $validator
    ) {}

    public function schema(array $tables): array
    {
        $result = [];

        foreach (array_unique($tables) as $table) {
            if (!in_array($table, self::TABLES, true)) {
                throw new InvalidArgumentException(
                    'Table is not permitted.'
                );
            }

            $db = DB::connection('doctor');

            $result[$table] = [
                'columns' => $db->select(
                    "SHOW FULL COLUMNS FROM `$table`"
                ),
                'indexes' => $db->select(
                    "SHOW INDEX FROM `$table`"
                ),
            ];
        }

        return $result;
    }

    public function explain(string $sql): array
    {
        $sql = $this->validator->validate($sql);

        $db = DB::connection('doctor');

        $db->statement(
            'SET SESSION max_execution_time = 3000'
        );

        $db->statement(
            'SET SESSION lock_wait_timeout = 3'
        );

        $db->statement(
            'SET SESSION optimizer_search_depth = 5'
        );

        $db->statement(
            'SET SESSION range_optimizer_max_mem_size = 2097152'
        );

        $db->statement(
            "SET SESSION optimizer_switch = 'use_invisible_indexes=off'"
        );

        $rows = $db->select('EXPLAIN ' . $sql);

        return array_map(
            static fn ($row) => (array) $row,
            $rows
        );
    }

    public function compare(
        string $original,
        string $rewritten
    ): array {
        $before = $this->explain($original);
        $after = $this->explain($rewritten);

        $beforeRows = array_sum(
            array_column($before, 'rows')
        );

        $afterRows = array_sum(
            array_column($after, 'rows')
        );

        return [
            'before' => $before,
            'after' => $after,
            'estimated_rows_before' => $beforeRows,
            'estimated_rows_after' => $afterRows,
            'estimated_reduction_percent' => $beforeRows > 0
                ? round(
                    (($beforeRows - $afterRows) / $beforeRows)
                    * 100,
                    2
                )
                : null,
            'measurement_type' => 'optimizer_estimate',
        ];
    }
}
