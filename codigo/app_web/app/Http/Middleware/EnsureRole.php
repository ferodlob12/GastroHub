<?php
// app_web/app/Http/Middleware/EnsureRole.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    // Comprueba que existe sesion iniciada y que el rol del usuario tiene permiso
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = session('gh_user');

        if (!$user) {
            return redirect()->route('login')
                ->withErrors(['auth' => 'Debes iniciar sesión para acceder a GastroHub.']);
        }

        if (!in_array($user['role'], $roles, true)) {
            abort(403, 'No tienes permisos para entrar en esta pantalla.');
        }

        return $next($request);
    }
}
