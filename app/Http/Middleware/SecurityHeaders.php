<?php

namespace App\Http\Middleware;

use Closure;

class SecurityHeaders
{
    /**
     * Attach standard HTTP security headers to all responses.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        if (method_exists($response, 'header')) {
            $response->header('X-Frame-Options', 'SAMEORIGIN')
                ->header('X-Content-Type-Options', 'nosniff')
                ->header('X-XSS-Protection', '1; mode=block')
                ->header('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->header('Permissions-Policy', 'geolocation=(), microphone=(), camera=()')
                ->header(
                    'Content-Security-Policy',
                    "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self' ws: wss:; frame-src 'self' https://www.youtube.com https://player.vimeo.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'"
                );

            if ($request->isSecure()) {
                $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            }
        }

        return $response;
    }
}
