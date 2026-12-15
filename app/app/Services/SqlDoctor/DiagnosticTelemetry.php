<?php

declare(strict_types=1);

namespace App\Services\SqlDoctor;

final class DiagnosticTelemetry
{
    public static function tags(array $result): array
    {
        $allowedReasons = [
            'ai_disabled',
            'invalid_report',
            'instruction_leak',
            'unsafe_ai_report',
            'provider_overloaded',
            'provider_connection_failed',
            'provider_rate_limited',
            'provider_credits_exhausted',
            'provider_configuration_error',
            'ai_unavailable',
        ];

        $success = ($result['ai_generated'] ?? false) === true
            && ($result['fallback_reason'] ?? null) === null;

        $reason = $result['fallback_reason'] ?? null;

        return [
            'doctor.outcome' => $success
                ? 'ai_success'
                : 'deterministic_fallback',

            'doctor.fallback_reason' => $success
                ? 'none'
                : (in_array($reason, $allowedReasons, true)
                    ? $reason
                    : 'unknown'),
        ];
    }

    public static function record(array $result): array
    {
        try {
            $tags = self::tags($result);

            $span = \Sentry\SentrySdk::getCurrentHub()->getSpan();

            if ($span !== null) {
                $span->setTags(
                    array_merge($span->getTags(), $tags)
                );

                $transaction = $span->getTransaction();

                if ($transaction !== null && $transaction !== $span) {
                    $transaction->setTags(
                        array_merge($transaction->getTags(), $tags)
                    );
                }
            }
        } catch (\Throwable) {
            // Telemetry must never interrupt diagnostic recovery.
        }

        return $result;
    }
}
