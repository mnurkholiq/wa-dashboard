<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya menerima request langsung dari mesin yang sama (Node.js engine).
 * Request lewat Cloudflare Tunnel juga datang dari 127.0.0.1, tetapi selalu
 * membawa header proxy, sehingga tetap ditolak.
 */
class LocalOnlyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $isLoopback = in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true);
        $viaProxy = $request->headers->has('CF-Connecting-IP')
            || $request->headers->has('CF-Ray')
            || $request->headers->has('X-Forwarded-For');

        if (!$isLoopback || $viaProxy) {
            return response()->json(['status' => false, 'message' => 'Akses ditolak.'], 403);
        }

        return $next($request);
    }
}
