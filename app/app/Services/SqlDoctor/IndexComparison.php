<?php

namespace App\Services\SqlDoctor;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class IndexComparison
{
    public function compare(): array
    {
        $db = DB::connection('doctor');

        $sql = "SELECT * FROM orders
                WHERE customer_id = 100
                AND status = 'completed'
                ORDER BY order_date DESC";

        $original = $db->selectOne(
            'SELECT @@SESSION.optimizer_switch AS settings'
        )->settings;

        try {
            $db->statement(
                "SET SESSION optimizer_switch =
                'use_invisible_indexes=off'"
            );

            $before = $db->select('EXPLAIN ' . $sql);

            $db->statement(
                "SET SESSION optimizer_switch =
                'use_invisible_indexes=on'"
            );

            $after = $db->select('EXPLAIN ' . $sql);

        } finally {
            $db->statement(
                'SET SESSION optimizer_switch = ?',
                [$original]
            );
        }

        $beforeRows = (int) ($before[0]->rows ?? 0);
        $afterRows = (int) ($after[0]->rows ?? 0);

        if ($beforeRows < 1 || $afterRows < 1) {
            throw new RuntimeException(
                'Valid optimizer estimates unavailable.'
            );
        }

        return [
            'measurement_type' => 'optimizer_estimate',
            'verification_status' =>
                ($after[0]->key ?? null)
                    === 'idx_orders_customer_status_date'
                    ? 'verified_index_used'
                    : 'candidate_index_not_used',
            'query' => $sql,
            'before' => $before,
            'after' => $after,
            'estimated_rows_before' => $beforeRows,
            'estimated_rows_after' => $afterRows,
            'estimated_reduction_percent' => round(
                (1 - $afterRows / $beforeRows) * 100,
                4
            ),
            'estimated_row_reduction_factor' => round(
                $beforeRows / $afterRows,
                2
            ),
            'actual_execution_time_measured' => false,
        ];
    }
}
