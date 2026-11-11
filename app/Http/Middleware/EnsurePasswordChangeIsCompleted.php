<?php

namespace App\Http\Middleware;

use App\Filament\Pages\CambiarPassword;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChangeIsCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (! $usuario?->must_change_password) {
            return $next($request);
        }

        $rutaPermitida = $request->routeIs(CambiarPassword::getRouteName())
            || $request->routeIs('filament.admin.auth.logout');

        if (! $rutaPermitida && $request->hasHeader('X-Livewire')) {
            $rutaPermitida = str_contains(
                (string) $request->headers->get('referer'),
                CambiarPassword::getUrl(),
            );
        }

        if ($rutaPermitida) {
            return $next($request);
        }

        return redirect()->to(CambiarPassword::getUrl());
    }
}
