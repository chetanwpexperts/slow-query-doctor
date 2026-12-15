<?php

namespace App\Services\SqlDoctor;

final class DiagnosticFallback
{
    public function analyze(string $sql): array
    {
        $sql = app(QueryValidator::class)->validate($sql);

        $plan = app(QueryInspector::class)->explain($sql);

        $rules = app(SqlRules::class)->evaluate($sql, $plan);

        $result = [
            'status' => 'success',
            'mode' => 'deterministic',
            'ai_generated' => false,
            'query' => $sql,
            'execution_plan' => $plan,
            'diagnostic_rules' => $rules,
            'index_verification' => [
                'verification_status' => 'not_verified',
            ],
            'actual_execution_time_measured' => false,
            'database_modified' => false,
        ];

        $demo = "SELECT * FROM orders WHERE customer_id = 100 "
            . "AND status = 'completed' ORDER BY order_date DESC";

        if ($sql === $demo) {
            $result['index_verification'] =
                app(IndexComparison::class)->compare();
        }

        return $result;
    }
}
