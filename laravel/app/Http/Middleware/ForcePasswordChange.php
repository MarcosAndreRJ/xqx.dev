<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    /**
     * Usuários com must_change_password só podem acessar a troca de senha e o logout.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password && ! $request->routeIs('admin.password.*', 'admin.logout')) {
            return redirect()
                ->route('admin.password.edit')
                ->with('error', 'Você precisa trocar sua senha antes de continuar.');
        }

        return $next($request);
    }
}
