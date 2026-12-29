<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ActiveAccountMiddleware
{
    // Mengeluarkan akun yang diblokir saat sesi loginnya masih berjalan
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user->isActive()) {
            return $next($request);
        }

        $message = $user->inactiveMessage();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['status' => false, 'message' => $message], 403);
        }

        return redirect('/login')->withErrors(['email' => $message]);
    }
}
