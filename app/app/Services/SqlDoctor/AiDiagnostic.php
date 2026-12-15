<?php

declare(strict_types=1);

namespace App\Services\SqlDoctor;

use App\Ai\Agents\SlowQueryDoctor;
use App\Ai\Agents\SlowQueryDoctorV2;
use Laravel\Ai\Contracts\Agent;

class AiDiagnostic
{
    public function mode(): string
    {
        return config('sqldoctor.agent_mode') === 'v2'
            ? 'v2'
            : 'v1';
    }

    public function agent(): Agent
    {
        return $this->mode() === 'v2'
            ? new SlowQueryDoctorV2()
            : new SlowQueryDoctor();
    }

    public function buildPrompt(string $sql, ?array $evidence = null): string
    {
        $prompt = "Analyze this SQL using diagnostic tools. "
            . "Preserve the original query exactly. "
            . "Report only verified evidence.\n"
            . $sql;

        if ($this->mode() === 'v2') {
            $evidence ??= app(DiagnosticFallback::class)
                ->analyze($sql);

            $prompt .= "\n\nDETERMINISTIC EVIDENCE JSON:\n"
                . json_encode(
                    $evidence,
                    JSON_THROW_ON_ERROR
                    | JSON_UNESCAPED_SLASHES
                    | JSON_UNESCAPED_UNICODE
                );
        }

        return $prompt;
    }

    public function analyze(string $sql, ?array $evidence = null): string
    {
        if (!config('ai.providers.gemini.key')) {
            throw new \LogicException('Gemini is not configured.');
        }

        $mode = $this->mode();

        \Sentry\configureScope(
            static function (\Sentry\State\Scope $scope) use ($mode): void {
                $scope->setTag('agent_mode', $mode);
            }
        );

        $span = \Sentry\SentrySdk::getCurrentHub()->getSpan();

        if ($span !== null) {
            $span->setTags(['agent_mode' => $mode]);
        }

        return (string) $this->agent()->prompt(
            $this->buildPrompt($sql, $evidence),
            provider: config('sqldoctor.provider'),
            model: config('sqldoctor.model'),
            timeout: config('sqldoctor.timeout')
        );
    }
}
