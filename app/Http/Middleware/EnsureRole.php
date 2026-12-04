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
            View::render('errors.403', ['title' => 'Akses Ditolak'], 'app', 403);
        }

        return $next($request);
    }
}
