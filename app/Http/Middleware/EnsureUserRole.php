<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
            }
            return redirect()->guest(route('login'))->with('error', 'Silakan masuk untuk mengakses halaman ini.');
        }

        $user = Auth::user();

        if (!empty($roles) && !in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Anda tidak memiliki hak akses ke halaman ini.'], 403);
            }

            // Redirect pengguna ke beranda masing-masing role jika salah akses
            return match ($user->role) {
                User::ROLE_ADMIN => redirect()->route('admin.dashboard')->with('error', 'Anda tidak memiliki akses ke area tersebut.'),
                User::ROLE_PETUGAS => redirect()->route('petugas.dashboard')->with('error', 'Anda tidak memiliki akses ke area tersebut.'),
                default => redirect()->route('beranda')->with('error', 'Anda tidak memiliki akses ke area tersebut.'),
            };
        }

        return $next($request);
    }
}
