<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (! $usuario) {
            return $next($request);
        }

        if (! $usuario->is_active) {
            return $this->cerrarSesion($request);
        }

        $versionEnSesion = $request->session()->get('auth_session_version');

        if ($versionEnSesion === null) {
            $request->session()->put('auth_session_version', $usuario->session_version);
        } elseif ((int) $versionEnSesion !== $usuario->session_version) {
            return $this->cerrarSesion($request);
        }

        return $next($request);
    }

    private function cerrarSesion(Request $request): Response
    {
        Filament::auth()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(Filament::getLoginUrl());
    }
}
