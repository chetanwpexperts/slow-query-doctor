<?php

declare(strict_types=1);

namespace App\Services\SqlDoctor;

use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Illuminate\Http\Client\ConnectionException;

final class DiagnosticService
{
    public function analyze(
        string $sql,
        bool $useAi = true
    ): array {
        $sql = app(QueryValidator::class)->validate($sql);

        $result = app(DiagnosticFallback::class)->analyze($sql);

        $result['ai_report'] = null;
        $result['fallback_reason'] = null;

        if (!$useAi) {
            $result['fallback_reason'] = 'ai_disabled';

            return DiagnosticTelemetry::record($result);
        }

        try {
            $diagnostic = app(AiDiagnostic::class);

            $report = config('sqldoctor.agent_mode') === 'v2'
                ? $diagnostic->analyze($sql, $result)
                : $diagnostic->analyze($sql);

            if (trim($report) === '' || !mb_check_encoding($report, 'UTF-8')) {
                $result['fallback_reason'] = 'invalid_report';

                return DiagnosticTelemetry::record($result);
            }

            if (!AiReportSafety::accepts($report)) {
                $result['fallback_reason'] = 'unsafe_ai_report';
                return DiagnosticTelemetry::record($result);
            }

            $result['mode'] = 'ai_assisted';
            $result['ai_generated'] = true;
            $result['ai_report'] =
                config('sqldoctor.agent_mode') === 'v2'
                    ? VerifiedReport::append($report, $result)
                    : $report;

        } catch (ProviderOverloadedException $e) {
            $result['fallback_reason'] = 'provider_overloaded';

        } catch (ProviderConnectionException|ConnectionException $e) {
            $result['fallback_reason'] = 'provider_connection_failed';

        } catch (RateLimitedException $e) {
            $result['fallback_reason'] = 'provider_rate_limited';

        } catch (InsufficientCreditsException $e) {
            $result['fallback_reason'] = 'provider_credits_exhausted';

        } catch (InvalidApiKeyException $e) {
            $result['fallback_reason'] = 'provider_configuration_error';
        } catch (\Throwable) {
            // Keep the independent plan available even for unexpected SDK failures.
            $result['fallback_reason'] = 'ai_unavailable';
        }

        return DiagnosticTelemetry::record($result);
    }
}
