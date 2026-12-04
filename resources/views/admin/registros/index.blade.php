<x-admin-layout :active="'registros'" :title="'Registros'">
    @foreach (['success' => 'border-emerald-200 bg-emerald-50 text-emerald-700', 'error' => 'border-red-200 bg-red-50 text-red-700'] as $key => $classes)
        @if (session($key))
            <div class="mb-6 rounded-2xl border px-4 py-3 text-sm font-medium {{ $classes }}">{{ session($key) }}</div>
        @endif
    @endforeach

    <div class="mb-6 rounded-3xl bg-white p-6 ring-1 ring-black/5 shadow-sm">
        <h3 class="font-[Poppins] text-base font-bold text-[#2B1113]">Advertencias ({{ $warnings->count() + $stranded->count() }})</h3>
        <p class="mt-1 text-xs text-[#2B1113]/60">Apartados que cambiaron o desaparecieron sin que alguien lo pidiera, o que no pasaron al viaje abierto.</p>

        @foreach ($stranded as $item)
            <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <p class="font-bold">{{ $item['trip']->from }} → {{ $item['trip']->to }} · {{ $item['trip']->day->format('d/m/Y') }}: el viaje ya está abierto y estos siguen solo en la guía</p>
                <p>{{ $item['rows']->map(fn ($r) => $r['cliente'].' (asiento '.$r['asiento'].', '.$r['tramo'].')')->implode(', ') }}</p>
                <form method="POST" action="{{ route('admin.registros.sync', $item['trip']) }}" class="mt-2">
                    @csrf
                    <button type="submit" class="rounded-xl bg-[#8C1D2B] px-4 py-2 text-xs font-bold text-white">Pasarlos al viaje</button>
                </form>
            </div>
        @endforeach

        @foreach ($warnings as $m)
            <div class="mt-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                @include('admin.registros.movimiento', ['m' => $m])
            </div>
        @endforeach

        @if ($warnings->isEmpty() && $stranded->isEmpty())
            <p class="mt-3 text-sm font-semibold text-emerald-700">Sin advertencias.</p>
        @endif
    </div>

    <div class="rounded-3xl bg-white p-6 ring-1 ring-black/5 shadow-sm">
        <form method="GET" action="{{ route('admin.registros.index') }}" class="flex flex-wrap items-end gap-3">
            <label class="block">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Día del viaje</span>
                <input type="date" name="fecha" value="{{ $fecha }}" class="mt-1 rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2 text-sm text-[#2B1113]">
            </label>
            <button type="submit" class="rounded-xl bg-[#2B1113]/5 px-4 py-2 text-xs font-bold text-[#2B1113]">Ver día</button>
        </form>

        @forelse ($byGuide as $guia => $movements)
            <h3 class="mt-6 font-[Poppins] text-base font-bold text-[#2B1113]">{{ $guia }} · {{ \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') }}</h3>
            @foreach ($movements as $m)
                <div class="mt-2 rounded-2xl border border-black/10 px-4 py-3 text-sm text-[#2B1113]">
                    @include('admin.registros.movimiento', ['m' => $m])
                </div>
            @endforeach
        @empty
            <p class="mt-4 text-sm text-[#2B1113]/60">No hay movimientos registrados para este día.</p>
        @endforelse
    </div>
</x-admin-layout>
