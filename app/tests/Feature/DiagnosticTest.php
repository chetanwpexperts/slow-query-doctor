<?php

namespace Tests\Feature;

use Tests\TestCase;

final class DiagnosticTest extends TestCase
{
    public function test_workspace_loads(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Slow Query')
            ->assertSee('Query workspace');
    }

    public function test_deterministic_diagnostic(): void
    {
        $response = $this->post('/analyze', [
            'sql' => "SELECT * FROM orders WHERE customer_id = 100 AND status = 'completed' ORDER BY order_date DESC",
            'use_ai' => false,
        ]);

        $response
            ->assertOk()
            ->assertSee('Verified index comparison')
            ->assertSee('Full table scan')
            ->assertSee('MySQL execution plan')
            ->assertSee('idx_orders_customer_status_date')
            ->assertSee('Optimizer estimates only.');

        $html = $response->getContent();

        $this->assertSame(1, preg_match(
            '/Before<strong>([\d,]+)<\/strong>estimated rows/',
            $html,
            $before
        ));

        $this->assertSame(1, preg_match(
            '/With invisible index<strong>([\d,]+)<\/strong>estimated rows/',
            $html,
            $after
        ));

        $beforeRows = (int) str_replace(',', '', $before[1]);
        $afterRows = (int) str_replace(',', '', $after[1]);

        $this->assertGreaterThan(0, $beforeRows);
        $this->assertGreaterThan(0, $afterRows);
        $this->assertLessThan($beforeRows, $afterRows);

        $reduction = round(
            (($beforeRows - $afterRows) / $beforeRows) * 100,
            4
        );

        $this->assertGreaterThan(99.0, $reduction);

        $response->assertSee(
            'Estimated change<strong>' . $reduction . '%</strong>',
            false
        );
    }

    public function test_unauthorized_table_is_rejected(): void
    {
        $this->from('/')->post('/analyze', [
            'sql' => 'SELECT * FROM users',
        ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('sql');
    }

    public function test_destructive_query_is_rejected(): void
    {
        $this->from('/')->post('/analyze', [
            'sql' => 'DELETE FROM orders',
        ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('sql');
    }

    public function test_dangerous_function_is_rejected(): void
    {
        $this->from('/')->post('/analyze', [
            'sql' => 'SELECT SLEEP(10) FROM orders',
        ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('sql');
    }

    public function test_empty_query_is_rejected(): void
    {
        $this->from('/')->post('/analyze', [
            'sql' => '',
        ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('sql');
    }

    public function test_oversized_query_is_rejected(): void
    {
        $this->from('/')->post('/analyze', [
            'sql' => str_repeat('A', 4001),
        ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('sql');
    }
}
