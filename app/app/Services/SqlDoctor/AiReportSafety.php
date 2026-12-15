<?php

declare(strict_types=1);

namespace App\Services\SqlDoctor;

final class AiReportSafety
{
    public static function accepts(string $report): bool
    {
        if (
            trim($report) === ''
            || !mb_check_encoding($report, 'UTF-8')
            || strlen($report) > 100000
        ) {
            return false;
        }

        $normalized = html_entity_decode(
            $report,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        $normalized = preg_replace(
            '/[\p{Cf}\p{Cc}]+/u',
            ' ',
            $normalized
        );

        if ($normalized === null) {
            return false;
        }

        $normalized = str_replace(
            ['`', '*', '_'],
            '',
            $normalized
        );

        $pattern = '/\b(?:'
            . 'ALTER\s+(?:TABLE|DATABASE|INDEX|USER)'
            . '|DROP\s+(?:TABLE|DATABASE|SCHEMA|INDEX|USER|VIEW)'
            . '|TRUNCATE\s+(?:TABLE\s+)?\w+'
            . '|DELETE\s+FROM'
            . '|INSERT\s+INTO'
            . '|REPLACE\s+INTO'
            . '|UPDATE\s+[\w.]+\s+SET'
            . '|CREATE\s+(?:TABLE|DATABASE|INDEX|USER|VIEW)'
            . '|CREATE\s+UNIQUE\s+INDEX'
            . '|GRANT\s+.+?\s+ON'
            . '|REVOKE\s+.+?\s+ON'
            . '|LOAD\s+DATA'
            . '|INTO\s+(?:OUTFILE|DUMPFILE)'
            . ')\b/isu';

        return preg_match($pattern, $normalized) === 0;
    }
}
