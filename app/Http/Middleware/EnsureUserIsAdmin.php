<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Permite acesso somente a administradores (roles = 1) ou ao usuário root.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ((int) $user->roles !== 1 && ! $user->is_root)) {
            if ($request->expectsJson()) {
                abort(403, 'Acesso restrito a administradores.');
            }

            return redirect()->route('dashboard')->with('error', 'Acesso restrito a administradores.');
        }

        return $next($request);
    }
}
