<?php

namespace Tests\Feature;

use App\Services\SqlDoctor\AiDiagnostic;
use App\Services\SqlDoctor\DiagnosticService;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Illuminate\Http\Client\ConnectionException;
use PHPUnit\Framework\Attributes\DataProvider;
use Sentry\ClientInterface;
use Sentry\Event;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\Scope;
use Tests\TestCase;

final class AiFailoverTest extends TestCase
{
    private const SQL =
        "SELECT * FROM orders WHERE customer_id = 100 "
        . "AND status = 'completed' ORDER BY order_date DESC";

    #[DataProvider('providerFailures')]
    public function test_provider_failure_preserves_evidence(
        string $exception,
        string $reason
    ): void {
        $this->mock(AiDiagnostic::class)
            ->shouldReceive('analyze')
            ->once()
            ->with(self::SQL)
            ->andThrow(
                $exception === InvalidApiKeyException::class
                    ? new InvalidApiKeyException(
                        'gemini',
                        new \Illuminate\Http\Client\Response(
                            new \GuzzleHttp\Psr7\Response(
                                401,
                                [],
                                '{"error":"Simulated invalid API key"}'
                            )
                        )
                    )
                    : new $exception('Simulated failure')
            );

        $result = app(DiagnosticService::class)
            ->analyze(self::SQL, true);

        $this->assertSame('success', $result['status']);
        $this->assertSame('deterministic', $result['mode']);
        $this->assertFalse($result['ai_generated']);
        $this->assertNull($result['ai_report']);
        $this->assertSame($reason, $result['fallback_reason']);

        $this->assertSame(
            'verified_index_used',
            $result['index_verification']['verification_status']
        );

        $this->assertFalse($result['database_modified']);
    }

    public static function providerFailures(): array
    {
        return [
            [ProviderOverloadedException::class, 'provider_overloaded'],
            [ProviderConnectionException::class, 'provider_connection_failed'],
            [ConnectionException::class, 'provider_connection_failed'],
            [RateLimitedException::class, 'provider_rate_limited'],
            [InsufficientCreditsException::class, 'provider_credits_exhausted'],
            [InvalidApiKeyException::class, 'provider_configuration_error'],
        ];
    }

    public function test_sentry_captures_the_provider_exception_with_its_fallback_reason(): void
    {
        $failure = new ProviderOverloadedException('Simulated overload');
        $this->mock(AiDiagnostic::class)->shouldReceive('analyze')->once()->andThrow($failure);

        $captured = [];
        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->once())->method('captureException')
            ->willReturnCallback(function ($exception, Scope $scope) use (&$captured) {
                $captured = [$exception, clone $scope];
                return null;
            });

        $previous = SentrySdk::getCurrentHub();
        SentrySdk::setCurrentHub(new Hub($client));
        try {
            $result = app(DiagnosticService::class)->analyze(self::SQL, true);
        } finally {
            SentrySdk::setCurrentHub($previous);
        }

        $this->assertSame($failure, $captured[0]);
        $event = $captured[1]->applyToEvent(Event::createEvent());
        $this->assertSame('provider_overloaded', $event->getTags()['fallback_reason']);
        $this->assertSame('deterministic', $result['mode']);
    }

    public static function reportIssues(): array
    {
        return [
            'stripped' => ["MANDATORY EVIDENCE RULES\nFull table scan on orders.", 'stripped', null],
            'fallback' => ['FINAL OUTPUT CONTRACT', 'fallback', 'instruction_leak'],
            'unsafe after stripping' => ["DROP\nDIAGNOSTIC WORKFLOW\nTABLE orders", 'fallback', 'instruction_leak'],
            'empty' => [' ', null, 'invalid_report'],
            'bad encoding' => ["\xff", null, 'invalid_report'],
        ];
    }

    #[DataProvider('reportIssues')]
    public function test_report_issues_send_only_fixed_messages_and_tags(
        string $report,
        ?string $leak,
        ?string $reason
    ): void {
        config(['sqldoctor.agent_mode' => 'v2']);
        $this->mock(AiDiagnostic::class)->shouldReceive('analyze')->once()->andReturn($report);

        $captured = [];
        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->once())->method('captureMessage')
            ->willReturnCallback(function ($message, $level, Scope $scope) use (&$captured) {
                $captured = [$message, clone $scope];
                return null;
            });

        $previous = SentrySdk::getCurrentHub();
        SentrySdk::setCurrentHub(new Hub($client));
        try {
            $result = app(DiagnosticService::class)->analyze(self::SQL, true);
        } finally {
            SentrySdk::setCurrentHub($previous);
        }

        $this->assertSame($leak ? 'AI report contained internal instructions' : 'Invalid AI report', $captured[0]);
        $tags = $captured[1]->applyToEvent(Event::createEvent())->getTags();
        $this->assertSame($leak, $tags['instruction_leak'] ?? null);
        $this->assertSame($reason, $tags['fallback_reason'] ?? null);
        $this->assertSame($reason, $result['fallback_reason']);

        if ($reason === null) {
            $this->assertStringStartsWith("Full table scan on orders.\n\n---", $result['ai_report']);
            $this->assertStringContainsString('Authoritative verification', $result['ai_report']);
        } else {
            $this->assertSame('deterministic', $result['mode']);
            $this->assertNull($result['ai_report']);
        }
    }

    public function test_successful_ai_response(): void
    {
        $this->mock(AiDiagnostic::class)
            ->shouldReceive('analyze')
            ->once()
            ->with(self::SQL)
            ->andReturn('Simulated AI optimization report.');

        $result = app(DiagnosticService::class)
            ->analyze(self::SQL, true);

        $this->assertSame('ai_assisted', $result['mode']);
        $this->assertTrue($result['ai_generated']);
        $this->assertNotEmpty($result['ai_report']);
        $this->assertNull($result['fallback_reason']);
    }
}
