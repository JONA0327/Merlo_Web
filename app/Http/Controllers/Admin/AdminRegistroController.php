<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingRoute;
use App\Services\RegistroService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use RuntimeException;

class AdminRegistroController extends Controller
{
    public function index(Request $request, RegistroService $registros): View
    {
        $data = $request->validate(['fecha' => ['nullable', 'date']]);
        $fecha = Carbon::parse($data['fecha'] ?? today())->toDateString();

        return view('admin.registros.index', [
            'fecha' => $fecha,
            'warnings' => $registros->warnings(),
            'stranded' => $registros->stranded(),
            'byGuide' => $registros->history($fecha)->groupBy('guia'),
        ]);
    }

    public function restore(int $movement, Request $request, RegistroService $registros): RedirectResponse
    {
        try {
            $registros->restore($movement, $request->user()->name);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Apartado restaurado.');
    }

    public function accept(int $movement, Request $request, RegistroService $registros): RedirectResponse
    {
        $registros->resolve($movement, 'aceptado', $request->user()->name);

        return back()->with('success', 'Se dejó el cambio como está.');
    }

    public function sync(LandingRoute $landingRoute, RegistroService $registros): RedirectResponse
    {
        $result = $registros->sync($landingRoute);

        $message = "Apartados pasados al viaje: {$result['linked']}.";
        if ($result['unmatched'] !== []) {
            $message .= ' Revisar asientos: '.implode(', ', $result['unmatched']).'.';
        }

        return back()->with('success', $message);
    }
}
