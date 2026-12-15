<?php

declare(strict_types=1);

namespace App\Services\SqlDoctor;

final class VerifiedReport
{
    public static function append(
        string $report,
        array $evidence
    ): string {
        $index = $evidence['index_verification'] ?? [];

        $summary = [
            '## Authoritative verification — PHP/MySQL',
            '',
        ];

        if (
            ($index['verification_status'] ?? null)
            === 'verified_index_used'
        ) {
            $summary[] = '- Verification status: verified_index_used';

            $summary[] = '- Estimated rows before: '
                . number_format($index['estimated_rows_before']);

            $summary[] = '- Estimated rows after: '
                . number_format($index['estimated_rows_after']);

            $summary[] = '- Estimated row reduction: '
                . $index['estimated_reduction_percent'] . '%';

            $summary[] = '- Estimated row reduction factor: '
                . number_format(
                    $index['estimated_row_reduction_factor'],
                    2
                ) . 'x';
        } else {
            $summary[] = '- Index improvement: not verified.';
        }

        $summary[] = '- Actual execution time measured: no.';
        $summary[] = '- Database modified: no.';
        $summary[] = '- SQL rewrite equivalence: not independently verified.';
        $summary[] = '';
        $summary[] = 'These deterministic measurements take precedence '
            . 'over any conflicting AI-generated statements.';

        return rtrim($report)
            . "\n\n---\n\n"
            . implode("\n", $summary);
    }
}
