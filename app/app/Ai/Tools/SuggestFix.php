<?php

namespace App\Ai\Tools;

use App\Services\SqlDoctor\QueryInspector;
use App\Services\SqlDoctor\IndexComparison;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Throwable;

final class SuggestFix implements Tool
{
    public function description(): Stringable|string
    {
        return 'Compare original and rewritten SQL using MySQL EXPLAIN. '
            . 'For the supported demonstration query, also return '
            . 'verified invisible-index comparison evidence. '
            . 'Never executes DDL or modifies database records.';
    }

    public function handle(Request $request): Stringable|string
    {
        try {
            $original = (string) $request['original'];
            $rewritten = (string) $request['rewritten'];

            $comparison = app(QueryInspector::class)
                ->compare($original, $rewritten);

            $normalize = static fn (string $sql): string =>
                preg_replace('/\s+/', ' ', trim($sql));

            $demoQuery = "SELECT * FROM orders WHERE customer_id = 100 "
                . "AND status = 'completed' ORDER BY order_date DESC";

            $result = [
                'rewrite_comparison' => $comparison,
                'semantic_equivalence_proven' => false,
                'index_verification' => [
                    'status' => 'not_verified',
                ],
                'actual_execution_time_measured' => false,
                'database_modified' => false,
            ];

            if ($normalize($original) === $normalize($demoQuery)) {
                $result['index_verification'] =
                    app(IndexComparison::class)->compare();
            }

            return json_encode(
                $result,
                JSON_THROW_ON_ERROR
            );

        } catch (Throwable $e) {
            return json_encode([
                'status' => 'error',
                'message' => 'Unable to verify optimization.',
                'database_modified' => false,
            ]);
        }
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'original' => $schema->string()
                ->description('Original SELECT query')
                ->required(),

            'rewritten' => $schema->string()
                ->description('Proposed SELECT query, or original if unchanged')
                ->required(),
        ];
    }
}
