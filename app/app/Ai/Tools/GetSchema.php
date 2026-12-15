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

final class GetSchema implements Tool
{
    public function description(): Stringable|string
    {
        return 'Inspect database columns and indexes.';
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
        return app(QueryInspector::class)
            ->schema([(string) $request['table']]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'table' => $schema->string()->required(),
        ];
    }
}
