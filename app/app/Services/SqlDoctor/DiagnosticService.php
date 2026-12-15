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
                self::captureReportIssue('Invalid AI report', ['fallback_reason' => 'invalid_report']);

                return DiagnosticTelemetry::record($result);
            }

            if (!AiReportSafety::accepts($report)) {
                $result['fallback_reason'] = 'unsafe_ai_report';
                return DiagnosticTelemetry::record($result);
            }

            $checked = InstructionLeakGuard::clean($report);
            if ($checked['leaked']) {
                $report = $checked['report'];
                // Removing a line can join previously separated SQL keywords.
                $fallback = !AiReportSafety::accepts($report);
                $tags = ['instruction_leak' => $fallback ? 'fallback' : 'stripped'];
                if ($fallback) {
                    $result['fallback_reason'] = 'instruction_leak';
                    $tags['fallback_reason'] = 'instruction_leak';
                }

                self::captureReportIssue('AI report contained internal instructions', $tags);

                if ($fallback) {
                    return DiagnosticTelemetry::record($result);
                }
            }

            $result['mode'] = 'ai_assisted';
            $result['ai_generated'] = true;
            $result['ai_report'] =
                config('sqldoctor.agent_mode') === 'v2'
                    ? VerifiedReport::append($report, $result)
                    : $report;

        } catch (\Throwable $e) {
            $reason = match (true) {
                $e instanceof ProviderOverloadedException => 'provider_overloaded',
                $e instanceof ProviderConnectionException,
                $e instanceof ConnectionException => 'provider_connection_failed',
                $e instanceof RateLimitedException => 'provider_rate_limited',
                $e instanceof InsufficientCreditsException => 'provider_credits_exhausted',
                $e instanceof InvalidApiKeyException => 'provider_configuration_error',
                default => 'ai_unavailable',
            };
            $result['fallback_reason'] = $reason;

            try {
                \Sentry\configureScope(fn ($scope) => $scope->setTag('fallback_reason', $reason));
                \Sentry\captureException($e);
            } catch (\Throwable) {
                // Telemetry must never interrupt deterministic recovery.
            }
        }

        return DiagnosticTelemetry::record($result);
    }

    private static function captureReportIssue(string $message, array $tags): void
    {
        try {
            \Sentry\configureScope(static function ($scope) use ($tags) {
                foreach ($tags as $key => $value) {
                    $scope->setTag($key, $value);
                }
            });
            \Sentry\captureMessage($message);
        } catch (\Throwable) {
            // Telemetry must never interrupt deterministic recovery.
        }
    }
}
