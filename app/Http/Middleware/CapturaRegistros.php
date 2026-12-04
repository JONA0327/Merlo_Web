<?php

namespace App\Http\Middleware;

use App\Services\RegistroService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/** Anota en Registros lo que cambió la petición, después de responder. */
class CapturaRegistros
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        // Las consultas GET solo importan en el panel (abrir una guía puede sincronizar).
        if ($request->isMethodSafe() && ! $request->is('admin/*')) {
            return;
        }

        try {
            app(RegistroService::class)->capture(
                ! $request->isMethodSafe(),
                $request->user()?->name ?? 'Cliente',
                $request->route()?->getName() ?? $request->path(),
            );
        } catch (\Throwable $e) {
            // La bitácora nunca debe afectar a la venta.
            Log::warning('Registros: no se pudo capturar — '.$e->getMessage());
        }
    }
}
