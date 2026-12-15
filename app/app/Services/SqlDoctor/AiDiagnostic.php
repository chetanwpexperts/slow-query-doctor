<?php

declare(strict_types=1);

namespace App\Services\SqlDoctor;

use App\Ai\Agents\SlowQueryDoctor;

class AiDiagnostic
{
    public function analyze(string $sql): string
    {
        if (!config('ai.providers.gemini.key')) {
            throw new \LogicException('Gemini is not configured.');
        }

        $agent = new SlowQueryDoctor();

        return (string) $agent->prompt(
            "Analyze this SQL using diagnostic tools. "
            . "Preserve the original query exactly. "
            . "Report only verified evidence.\n"
            . $sql,
            provider: config('sqldoctor.provider'),
            model: config('sqldoctor.model'),
            timeout: config('sqldoctor.timeout')
        );
    }
}
