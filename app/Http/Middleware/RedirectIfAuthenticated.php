<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Auth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RedirectIfAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            return redirect(Auth::homePath());
        }

        return $next($request);
    }
}
