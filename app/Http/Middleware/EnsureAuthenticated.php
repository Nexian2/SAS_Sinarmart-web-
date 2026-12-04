<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Auth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            session(['_intended' => $request->getRequestUri()]);
            session()->push('_flash_messages', [
                'type' => 'warning',
                'message' => 'Login dulu untuk melanjutkan',
            ]);

            return redirect('/login');
        }

        return $next($request);
    }
}
