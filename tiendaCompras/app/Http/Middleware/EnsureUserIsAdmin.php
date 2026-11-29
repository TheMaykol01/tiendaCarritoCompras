<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Restrict admin-only screens to administrator accounts.
     */
    public function handle(Request $peticion, Closure $siguiente): Response
    {
        if (! $peticion->user()?->is_admin) {
            abort(403, 'Solo los administradores pueden entrar a esta sección.');
        }

        return $siguiente($peticion);
    }
}
