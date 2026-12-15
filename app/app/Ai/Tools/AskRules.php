<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Services\SqlDoctor\QueryInspector;
use App\Services\SqlDoctor\SqlRules;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Throwable;

final class AskRules implements Tool
{
    public function description(): Stringable|string
    {
        return 'Evaluate deterministic SQL optimization rules.';
    }

    public function handle(Request $request): Stringable|string
    {
        try {
            return json_encode(
                $this->execute($request),
                JSON_THROW_ON_ERROR
            );
        } catch (Throwable $e) {
            return json_encode([
                'error' => 'Diagnostic request rejected or failed.'
            ], JSON_THROW_ON_ERROR);
        }
    }

    private function execute(Request $request): array
    {
        $sql = (string) $request['sql'];
        $plan = app(QueryInspector::class)->explain($sql);
        return app(SqlRules::class)->evaluate($sql, $plan);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'sql' => $schema->string()->required(),
        ];
    }
}
