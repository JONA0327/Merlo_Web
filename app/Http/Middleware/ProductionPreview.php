<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductionPreview
{
    public function handle(Request $request, Closure $next)
    {
        if (! app()->environment('local') || ! config('database.preview_production')
            || ! $request->routeIs('admin.guias.*', 'admin.precios.*')) {
            return $next($request);
        }

        abort_unless(in_array($request->ip(), ['127.0.0.1', '::1'], true)
            && $request->user()?->isSuperAdmin(), 403);

        abort_unless($request->isMethod('GET') && $request->routeIs(
            'admin.guias.index', 'admin.guias.show', 'admin.guias.historico',
            'admin.guias.regreso-taken', 'admin.guias.availability', 'admin.precios.index'
        ), 403, 'Consulta de producción en modo de solo lectura.');

        $original = DB::getDefaultConnection();
        try {
            try {
                DB::connection('prod_readonly')->statement('SET SESSION TRANSACTION READ ONLY');
            } catch (\Throwable) {
                abort(503, 'No se pudo conectar a producción. Comprueba el túnel SSH de Merlo.');
            }
            DB::setDefaultConnection('prod_readonly');
            $request->attributes->set('productionPreview', true);

            return $next($request)->header('Cache-Control', 'private, no-store');
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('prod_readonly');
        }
    }
}
