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
            'index_verification' => app(IndexComparison::class)->forQuery($sql),
            'actual_execution_time_measured' => false,
            'database_modified' => false,
        ];

        return $result;
    }
}
