@php
    $describe = fn (?array $s) => $s === null ? null
        : \Illuminate\Support\Carbon::parse($s['fecha'])->format('d/m').' · asiento '.$s['asiento'].' · '.$s['tramo'].' · '.$s['cliente']
            .' · '.(\App\Models\TripTicketPrice::tripTypes()[$s['tipo']] ?? $s['tipo']).' · '.($s['en_viaje'] ? 'en viaje' : 'solo en guía')
            .' · $'.number_format($s['precio'], 2);
    $names = ['alta' => 'Alta', 'cambio' => 'Cambio', 'movimiento' => 'Movimiento', 'cancelacion' => 'Cancelación'];
@endphp
<p class="font-bold">{{ $names[$m->accion] ?? $m->accion }} · {{ ($m->antes ?? $m->despues)['cliente'] }} · {{ $m->guia }}</p>
@if ($m->antes)
    <p>Registrado: {{ $describe($m->antes) }}</p>
@endif
<p>{{ $m->despues ? 'Quedó: '.$describe($m->despues) : 'Quedó: ya no existe' }}</p>
<p class="text-xs opacity-70">{{ \Illuminate\Support\Carbon::parse($m->creado_at)->format('d/m/Y H:i') }} · {{ $m->usuario ?? 'Sistema' }} · {{ $m->origen }}</p>
@if ($m->resuelto_at)
    <p class="text-xs font-semibold">{{ ucfirst($m->resolucion) }} por {{ $m->resuelto_por }}</p>
@elseif ($m->antes)
    <div class="mt-2 flex flex-wrap gap-2">
        <form method="POST" action="{{ route('admin.registros.restore', $m->id) }}" data-confirm="¿Restaurar este apartado a como estaba registrado?">
            @csrf
            <button type="submit" class="rounded-xl bg-[#8C1D2B] px-4 py-2 text-xs font-bold text-white">Restaurar</button>
        </form>
        @if ($m->conflicto)
            <form method="POST" action="{{ route('admin.registros.accept', $m->id) }}">
                @csrf
                <button type="submit" class="rounded-xl bg-[#2B1113]/5 px-4 py-2 text-xs font-bold text-[#2B1113]">Dejar como está</button>
            </form>
        @endif
    </div>
@endif
