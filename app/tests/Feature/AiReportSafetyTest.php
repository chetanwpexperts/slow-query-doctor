<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\SqlDoctor\AiReportSafety;
use App\Services\SqlDoctor\AiDiagnostic;
use App\Services\SqlDoctor\DiagnosticService;
use App\Services\SqlDoctor\IndexComparison;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class AiReportSafetyTest extends TestCase
{
    #[DataProvider('unsafeReports')]
    public function test_unsafe_reports_are_rejected(
        string $report
    ): void {
        $this->assertFalse(
            AiReportSafety::accepts($report)
        );
    }

    public static function unsafeReports(): array
    {
        return [
            ['ALTER TABLE orders ALTER INDEX idx VISIBLE;'],
            ['DROP TABLE orders;'],
            ['TRUNCATE TABLE orders;'],
            ['DELETE FROM orders;'],
            ['UPDATE orders SET status = 1;'],
            ['INSERT INTO orders VALUES (1);'],
            ['CREATE INDEX idx ON orders (status);'],
            ['CREATE UNIQUE INDEX idx ON orders (id);'],
            ['SELECT * FROM orders INTO OUTFILE "/tmp/test";'],
            ['GRANT ALL ON orders TO example;'],
            ['**ALTER** `TABLE` orders ADD COLUMN x INT;'],
            ["ALTER\nTABLE orders DROP COLUMN status;"],
            [''],
        ];
    }

    public function test_safe_report_is_accepted(): void
    {
        $this->assertTrue(
            AiReportSafety::accepts(
                'Review the existing invisible index with your DBA.'
                . "\nSELECT * FROM orders WHERE id = 1;"
            )
        );
    }

    #[DataProvider('agentModes')]
    public function test_unsafe_report_preserves_mysql_evidence(
        string $mode
    ): void {
        config(['sqldoctor.agent_mode' => $mode]);

        $this->mock(AiDiagnostic::class)
            ->shouldReceive('analyze')
            ->once()
            ->andReturn(
                'ALTER TABLE orders ALTER INDEX '
                . 'idx_orders_customer_status_date VISIBLE;'
            );

        $result = app(DiagnosticService::class)
            ->analyze(IndexComparison::DEMO, true);

        $this->assertFalse($result['ai_generated']);
        $this->assertNull($result['ai_report']);
        $this->assertSame(
            'unsafe_ai_report',
            $result['fallback_reason']
        );
        $this->assertSame(
            'verified_index_used',
            $result['index_verification']['verification_status']
        );
        $this->assertFalse($result['database_modified']);
    }

    public static function agentModes(): array
    {
        return [['v1'], ['v2']];
    }
}
