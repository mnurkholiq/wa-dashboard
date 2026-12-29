<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-API-KEY') ?? $request->bearerToken();

        if (empty($apiKey)) {
            return response()->json([
                'status' => false,
                'message' => 'Akses ditolak. Header X-API-KEY atau Bearer Token wajib disertakan.'
            ], 401);
        }

        $user = User::where('api_key', $apiKey)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'API Key tidak valid.'
            ], 401);
        }

        if (!$user->isActive()) {
            return response()->json([
                'status' => false,
                'message' => $user->inactiveMessage()
            ], 403);
        }

        // Simpan data user yang terautentikasi ke dalam request tanpa memakai session
        $request->attributes->set('auth_user', $user);

        return $next($request);
    }
}