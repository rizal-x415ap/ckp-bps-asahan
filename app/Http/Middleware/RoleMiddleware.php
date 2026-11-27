<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login')->with('warning', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        }

        $user = auth()->user();

        // Admin has universal access
        if ($user->role === 'admin') {
            return $next($request);
        }

        if (!empty($roles) && !in_array($user->role, $roles)) {
            abort(403, 'Maaf, Anda tidak memiliki hak akses untuk membuka halaman ini.');
        }

        return $next($request);
    }
}
