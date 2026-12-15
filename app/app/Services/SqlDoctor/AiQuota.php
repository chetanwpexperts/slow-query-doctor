<?php

declare(strict_types=1);

namespace App\Services\SqlDoctor;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

final class AiQuota
{
    public function run(string $ip, callable $callback): ?array
    {
        $lock = Cache::lock('sqldoctor:ai:global-lock', 900);

        if (!$lock->get()) {
            return null;
        }

        try {
            $clientKey = 'sqldoctor:ai:client:'
                . hash('sha256', $ip);

            $globalKey = 'sqldoctor:ai:daily:'
                . now('UTC')->format('Y-m-d');

            if (
                RateLimiter::tooManyAttempts($clientKey, 3)
                || RateLimiter::tooManyAttempts($globalKey, 50)
            ) {
                return null;
            }

            RateLimiter::hit($clientKey, 3600);
            RateLimiter::hit($globalKey, 86400);

            return $callback();

        } finally {
            $lock->release();
        }
    }
}
