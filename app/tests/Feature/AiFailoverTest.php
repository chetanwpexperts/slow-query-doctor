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
