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
        $this->post('/analyze', [
            'sql' => "SELECT * FROM orders WHERE customer_id = 100 AND status = 'completed' ORDER BY order_date DESC",
            'use_ai' => false,
        ])
            ->assertOk()
            ->assertSee('Verified index comparison')
            ->assertSee('99.998%')
            ->assertSee('Full table scan')
            ->assertSee('MySQL execution plan');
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
