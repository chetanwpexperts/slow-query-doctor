<?php

namespace Tests\Feature;

use App\Ai\Tools\GetSchemaCompact;
use Laravel\Ai\Contracts\Tool;
use Tests\TestCase;

final class GetSchemaCompactTest extends TestCase
{
    public function test_compact_schema_contains_only_required_metadata(): void
    {
        $tool = new GetSchemaCompact();

        $this->assertInstanceOf(Tool::class, $tool);

        $result = $tool->inspect('orders');

        $this->assertSame(
            ['table', 'columns', 'indexes'],
            array_keys($result)
        );

        $this->assertSame('orders', $result['table']);
        $this->assertNotEmpty($result['columns']);

        foreach ($result['columns'] as $column) {
            $this->assertSame(
                ['name', 'type', 'nullable'],
                array_keys($column)
            );

            $this->assertIsBool($column['nullable']);
        }

        $this->assertSame(
            ['id'],
            $result['indexes']['PRIMARY']
        );

        $this->assertSame(
            ['customer_id', 'status', 'order_date'],
            $result['indexes']['idx_orders_customer_status_date']
        );
    }

    public function test_unapproved_table_is_rejected(): void
    {
        $this->expectException(
            \InvalidArgumentException::class
        );

        (new GetSchemaCompact())->inspect('users');
    }

    public function test_malicious_table_identifier_is_rejected(): void
    {
        $this->expectException(
            \InvalidArgumentException::class
        );

        (new GetSchemaCompact())->inspect(
            'orders`; DROP TABLE orders; --'
        );
    }
}
