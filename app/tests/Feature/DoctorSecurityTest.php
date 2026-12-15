<?php

namespace Tests\Feature;

use Tests\TestCase;

final class DoctorSecurityTest extends TestCase
{
    public function test_security_headers(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_invalid_sql_is_not_flashed(): void
    {
        $this->from('/')->post('/analyze', [
            'sql' => 'DELETE FROM orders',
        ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('sql')
            ->assertSessionMissing('_old_input.sql');
    }

    public function test_oversized_sql_is_not_flashed(): void
    {
        $this->from('/')->post('/analyze', [
            'sql' => str_repeat('A', 4001),
        ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('sql')
            ->assertSessionMissing('_old_input.sql');
    }
}
