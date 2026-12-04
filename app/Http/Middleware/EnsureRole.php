<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Auth;
use App\Core\View;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        if ($roles !== [] && !Auth::hasRole(...$roles)) {
            $labels = array_map(static fn (string $role): string => role_label($role), $roles);
            $allowed = count($labels) > 1
                ? implode(', ', array_slice($labels, 0, -1)) . ' atau ' . end($labels)
                : ($labels[0] ?? 'pengguna berwenang');

            View::render('errors.403', [
                'title'   => 'Akses Ditolak',
                'message' => 'Akun ' . role_label(Auth::role()) . ' tidak memiliki akses ke modul ini. '
                    . 'Modul ini hanya dapat diakses oleh ' . $allowed . '.',
            ], 'app', 403);
        }

        return $next($request);
    }
}
