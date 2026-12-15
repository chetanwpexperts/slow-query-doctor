<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class DoctorSecurityHeaders
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $response = $next($request);

        $headers = [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'no-referrer',
            'Permissions-Policy' =>
                'camera=(), microphone=(), geolocation=()',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Content-Security-Policy' =>
                "default-src 'self'; "
                . "script-src 'self'; "
                . "style-src 'self'; connect-src 'self'; "
                . "img-src 'self' data:; "
                . "object-src 'none'; "
                . "frame-ancestors 'none'; "
                . "base-uri 'self'; "
                . "form-action 'self'",
        ];

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }
}
