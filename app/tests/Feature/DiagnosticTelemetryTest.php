<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\SqlDoctor\DiagnosticTelemetry;
use App\Services\SqlDoctor\DiagnosticService;
use App\Services\SqlDoctor\AiDiagnostic;
use App\Services\SqlDoctor\IndexComparison;
use Sentry\SentrySdk;
use Sentry\Tracing\TransactionContext;
use Tests\TestCase;

final class DiagnosticTelemetryTest extends TestCase
{
    public function test_success_classification(): void
    {
        $this->assertSame([
            'doctor.outcome' => 'ai_success',
            'doctor.fallback_reason' => 'none',
        ], DiagnosticTelemetry::tags([
            'ai_generated' => true,
            'fallback_reason' => null,
        ]));
    }

    public function test_known_failure_classification(): void
    {
        $this->assertSame([
            'doctor.outcome' => 'deterministic_fallback',
            'doctor.fallback_reason' => 'provider_rate_limited',
        ], DiagnosticTelemetry::tags([
            'ai_generated' => false,
            'fallback_reason' => 'provider_rate_limited',
        ]));
    }

    public function test_unknown_content_is_not_exposed(): void
    {
        $tags = DiagnosticTelemetry::tags([
            'ai_generated' => false,
            'fallback_reason' => 'private exception content',
            'query' => 'private SQL',
            'ai_report' => 'private AI output',
        ]);

        $this->assertSame([
            'doctor.outcome' => 'deterministic_fallback',
            'doctor.fallback_reason' => 'unknown',
        ], $tags);
    }

    public function test_actual_service_records_fallback_tags(): void
    {
        config(['sqldoctor.agent_mode' => 'v2']);

        $this->mock(AiDiagnostic::class)
            ->shouldReceive('analyze')
            ->once()
            ->andReturn('DROP TABLE orders;');

        $hub = SentrySdk::getCurrentHub();
        $previous = $hub->getSpan();

        $context = new TransactionContext();
        $context->setName('test.diagnostic.outcome');
        $context->setOp('test');

        $transaction = \Sentry\startTransaction($context);
        $transaction->setTags(['agent_mode' => 'v2']);

        $hub->setSpan($transaction);

        try {
            $result = app(DiagnosticService::class)
                ->analyze(IndexComparison::DEMO, true);

            $tags = $transaction->getTags();

            $this->assertFalse($result['ai_generated']);

            $this->assertSame(
                'deterministic_fallback',
                $tags['doctor.outcome']
            );

            $this->assertSame(
                'unsafe_ai_report',
                $tags['doctor.fallback_reason']
            );

            $this->assertSame('v2', $tags['agent_mode']);

            $this->assertSame(
                'verified_index_used',
                $result['index_verification']['verification_status']
            );
        } finally {
            $hub->setSpan($previous);
        }
    }
}
