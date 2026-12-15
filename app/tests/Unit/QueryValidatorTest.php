<?php

namespace Tests\Unit;

use App\Services\SqlDoctor\QueryValidator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QueryValidatorTest extends TestCase
{
    #[DataProvider('allowedQueries')]
    public function test_allowed_queries(string $sql): void
    {
        $this->assertNotEmpty(
            (new QueryValidator())->validate($sql)
        );
    }

    public static function allowedQueries(): array
    {
        return [
            ['SELECT * FROM orders'],
            ['SELECT id, status FROM orders'],
            ["SELECT * FROM orders WHERE status = 'completed'"],
            ['SELECT COUNT(*) FROM customers'],
            ['SELECT SUM(total_amount) FROM orders'],
            ['SELECT category, AVG(price) FROM products GROUP BY category'],
            ['SELECT * FROM products ORDER BY price DESC LIMIT 100'],
            ['SELECT * FROM orders WHERE customer_id = 100 AND status = \'completed\' ORDER BY order_date DESC'],
            ['SELECT * FROM customers WHERE city IS NOT NULL'],
            ['SELECT * FROM products;'],
            ['select id from orders limit 10'],
        ];
    }

    #[DataProvider('blockedQueries')]
    public function test_blocked_queries(string $sql): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        (new QueryValidator())->validate($sql);
    }

    public static function blockedQueries(): array
    {
        return [
            [''],
            ['DELETE FROM orders'],
            ['DROP TABLE orders'],
            ['SELECT * FROM users'],
            ['SELECT * FROM agent_conversations'],
            ['SELECT * FROM mysql.user'],
            ['SELECT * FROM information_schema.tables'],
            ['SELECT * FROM sqldoctor.orders'],
            ['SELECT SLEEP(10) FROM orders'],
            ['SELECT BENCHMARK(1000000, 1) FROM orders'],
            ["SELECT LOAD_FILE('/etc/passwd') FROM orders"],
            ["SELECT GET_LOCK('test', 10) FROM orders"],
            ['SELECT @@version FROM orders'],
            ['SELECT * FROM orders; SELECT * FROM customers'],
            ['SELECT * FROM orders -- comment'],
            ['SELECT /* comment */ * FROM orders'],
            ['SELECT * FROM orders UNION SELECT * FROM customers'],
            ['SELECT * FROM orders WHERE id IN (SELECT id FROM customers)'],
            ['SELECT * FROM orders FOR UPDATE'],
            ["SELECT * FROM orders INTO OUTFILE '/tmp/test'"],
            ['SELECT * FROM orders LIMIT 9999'],
            ['SELECT * FROM orders JOIN customers ON orders.customer_id = customers.id'],
            ['SELECT * FROM orders WHERE id = custom_function()'],
            ['SELECT * FROM orders WHERE id = 1 OR 1 = 1'],
            ['SELECT * FROM orders;;'],
            ['SELECT * FROM `orders`'],
        ];
    }
}
