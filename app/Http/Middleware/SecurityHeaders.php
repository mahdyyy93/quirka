<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    /**
     * Same-origin by default. Livewire and Alpine need inline and eval scripts, and the layouts load
     * their fonts from Bunny Fonts; images may come from any https host (Printlet previews).
     * While the Vite dev server runs (public/hot) its origin is allowed too.
     */
    protected function contentSecurityPolicy(): string
    {
        $vite = $this->viteDevOrigins();

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'".$vite['http'],
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net".$vite['http'],
            "font-src 'self' https://fonts.bunny.net data:",
            "img-src 'self' data: blob: https:",
            "connect-src 'self'".$vite['http'].$vite['ws'],
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];

        return implode('; ', $directives);
    }

    /**
     * @return array{http: string, ws: string}
     */
    protected function viteDevOrigins(): array
    {
        $hot = public_path('hot');

        if (! is_file($hot)) {
            return ['http' => '', 'ws' => ''];
        }

        $origin = trim((string) file_get_contents($hot));
        $host = parse_url($origin, PHP_URL_HOST);
        $port = parse_url($origin, PHP_URL_PORT);

        if (! is_string($host) || $host === '') {
            return ['http' => '', 'ws' => ''];
        }

        $authority = $host.($port ? ":{$port}" : '');
        $hosts = array_unique([$authority, "localhost:{$port}", "127.0.0.1:{$port}", "[::1]:{$port}"]);

        return [
            'http' => ' '.implode(' ', array_map(fn (string $h) => "http://{$h}", $hosts)),
            'ws' => ' '.implode(' ', array_map(fn (string $h) => "ws://{$h}", $hosts)),
        ];
    }
}
