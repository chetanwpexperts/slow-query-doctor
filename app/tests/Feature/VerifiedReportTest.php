<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\SqlDoctor\VerifiedReport;
use App\Services\SqlDoctor\AiDiagnostic;
use App\Services\SqlDoctor\DiagnosticService;
use App\Services\SqlDoctor\IndexComparison;
use Tests\TestCase;

final class VerifiedReportTest extends TestCase
{
    public function test_verified_statistics_come_from_php(): void
    {
        $report = VerifiedReport::append(
            'AI interpretation.',
            [
                'index_verification' => [
                    'verification_status' => 'verified_index_used',
                    'estimated_rows_before' => 99704,
                    'estimated_rows_after' => 2,
                    'estimated_reduction_percent' => 99.998,
                    'estimated_row_reduction_factor' => 49852,
                ],
            ]
        );

        $this->assertStringContainsString('99,704', $report);
        $this->assertStringContainsString('99.998%', $report);
        $this->assertStringContainsString('49,852.00x', $report);
        $this->assertStringContainsString(
            'Actual execution time measured: no.',
            $report
        );
        $this->assertStringContainsString(
            'Database modified: no.',
            $report
        );
    }

    public function test_unverified_index_has_no_invented_metrics(): void
    {
        $report = VerifiedReport::append(
            'AI interpretation.',
            [
                'index_verification' => [
                    'verification_status' => 'not_verified',
                ],
            ]
        );

        $this->assertStringContainsString(
            'Index improvement: not verified.',
            $report
        );

        $this->assertStringNotContainsString(
            'Estimated row reduction factor:',
            $report
        );
    }

    public function test_v2_appends_authoritative_evidence(): void
    {
        config(['sqldoctor.agent_mode' => 'v2']);

        $this->mock(AiDiagnostic::class)
            ->shouldReceive('analyze')
            ->once()
            ->with(
                IndexComparison::DEMO,
                \Mockery::type('array')
            )
            ->andReturn('Simulated AI interpretation.');

        $result = app(DiagnosticService::class)
            ->analyze(IndexComparison::DEMO, true);

        $this->assertTrue($result['ai_generated']);

        $this->assertStringContainsString(
            'Authoritative verification',
            $result['ai_report']
        );

        $this->assertStringContainsString(
            number_format(
                $result['index_verification']
                    ['estimated_row_reduction_factor'],
                2
            ) . 'x',
            $result['ai_report']
        );
    }

    public function test_v1_report_remains_unchanged(): void
    {
        config(['sqldoctor.agent_mode' => 'v1']);

        $this->mock(AiDiagnostic::class)
            ->shouldReceive('analyze')
            ->once()
            ->with(IndexComparison::DEMO)
            ->andReturn('Original V1 report.');

        $result = app(DiagnosticService::class)
            ->analyze(IndexComparison::DEMO, true);

        $this->assertSame(
            'Original V1 report.',
            $result['ai_report']
        );
    }
}
