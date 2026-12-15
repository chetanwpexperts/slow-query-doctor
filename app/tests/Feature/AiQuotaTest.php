<?php

namespace Tests\Feature;

use App\Services\SqlDoctor\AiQuota;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class AiQuotaTest extends TestCase
{
    public function test_client_hourly_limit(): void
    {
        config(['cache.default' => 'array']);

        $quota = app(AiQuota::class);
        $callback = fn () => ['success' => true];

        for ($i = 0; $i < 3; $i++) {
            $this->assertNotNull(
                $quota->run('192.0.2.1', $callback)
            );
        }

        $this->assertNull(
            $quota->run('192.0.2.1', $callback)
        );
    }

    public function test_global_daily_limit(): void
    {
        config(['cache.default' => 'array']);

        $key = 'sqldoctor:ai:daily:'
            . now('UTC')->format('Y-m-d');

        RateLimiter::clear($key);

        for ($i = 0; $i < 50; $i++) {
            RateLimiter::hit($key, 86400);
        }

        $this->assertNull(
            app(AiQuota::class)->run(
                '192.0.2.2',
                fn () => ['success' => true]
            )
        );
    }

    public function test_concurrent_request_is_blocked(): void
    {
        config(['cache.default' => 'array']);

        $lock = Cache::lock(
            'sqldoctor:ai:global-lock', 900
        );

        $this->assertTrue($lock->get());

        try {
            $this->assertNull(
                app(AiQuota::class)->run(
                    '192.0.2.3',
                    fn () => ['success' => true]
                )
            );
        } finally {
            $lock->release();
        }
    }
}
