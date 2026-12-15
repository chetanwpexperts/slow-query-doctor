<?php

declare(strict_types=1);

namespace App\Services\SqlDoctor;

// SQL002 is retained for direct rule evaluation.
// Function predicates are blocked by QueryValidator.
final class SqlRules
{
    public function evaluate(
        string $sql,
        array $plan = []
    ): array {
        $rules = [];

        if (preg_match('/SELECT\s+\*/i', $sql)) {
            $rules[] = [
                'id' => 'SQL001',
                'severity' => 'medium',
                'finding' => 'SELECT wildcard detected.',
                'recommendation' =>
                    'Select only the required columns.',
            ];
        }

        if (preg_match(
            '/\b(DATE|YEAR|MONTH|LOWER|UPPER)\s*\(/i',
            $sql
        )) {
            $rules[] = [
                'id' => 'SQL002',
                'severity' => 'medium',
                'finding' => 'Potential non-sargable expression.',
                'recommendation' =>
                    'Avoid wrapping indexed filter columns in functions.',
            ];
        }

        if (preg_match("/LIKE\s+'%/i", $sql)) {
            $rules[] = [
                'id' => 'SQL003',
                'severity' => 'medium',
                'finding' => 'Leading wildcard search.',
                'recommendation' =>
                    'Consider prefix searches or full-text indexing.',
            ];
        }

        foreach ($plan as $row) {
            $table = $row['table'] ?? 'unknown';

            if (($row['type'] ?? '') === 'ALL') {
                $rules[] = [
                    'id' => 'SQL004',
                    'severity' => 'high',
                    'table' => $table,
                    'finding' => 'Full table scan.',
                    'recommendation' =>
                        'Evaluate indexes on filter and join columns.',
                ];
            }

            if (empty($row['key'])) {
                $rules[] = [
                    'id' => 'SQL005',
                    'severity' => 'medium',
                    'table' => $table,
                    'finding' => 'No index selected by optimizer.',
                    'recommendation' =>
                        'Review available indexes and query selectivity.',
                ];
            }

            $extra = $row['Extra'] ?? '';

            if (stripos($extra, 'Using filesort') !== false) {
                $rules[] = [
                    'id' => 'SQL006',
                    'severity' => 'medium',
                    'table' => $table,
                    'finding' => 'Filesort detected.',
                    'recommendation' =>
                        'Evaluate indexes supporting ORDER BY.',
                ];
            }

            if (stripos($extra, 'Using temporary') !== false) {
                $rules[] = [
                    'id' => 'SQL007',
                    'severity' => 'medium',
                    'table' => $table,
                    'finding' => 'Temporary table detected.',
                    'recommendation' =>
                        'Review grouping, sorting and aggregation.',
                ];
            }
        }

        return $rules;
    }
}
