<x-admin-layout :active="'guias'" :title="'Guía — '.$guide->from.' → '.$guide->to">
    <div class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <a href="{{ route('admin.guias.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#8C1D2B] hover:text-[#6F1622]">
                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17.5 10a.75.75 0 01-.75.75H5.56l3.22 3.22a.75.75 0 11-1.06 1.06l-4.5-4.5a.75.75 0 010-1.06l4.5-4.5a.75.75 0 111.06 1.06L5.56 9.25h11.19A.75.75 0 0117.5 10z" clip-rule="evenodd"/></svg>
                Volver a Guías
            </a>
            <h2 class="mt-2 font-[Poppins] text-2xl font-bold text-[#2B1113]">{{ $guide->from }} → {{ $guide->to }}</h2>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs font-semibold">
                <span class="rounded-full {{ $guide->isManual() ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700' }} px-2.5 py-1 font-bold uppercase tracking-wide">{{ $guide->isManual() ? 'Interna' : 'Publicada' }}</span>
                <span class="rounded-full bg-black/5 px-2.5 py-1 text-[#2B1113]/70">Unidad {{ $dateUnit->name }}@if ($dateUnit->id !== $guide->bus_unit_id) (solo el {{ $date->format('d/m') }})@endif</span>
                <span class="rounded-full bg-black/5 px-2.5 py-1 text-[#2B1113]/70">{{ $guide->date_from->format('d/m/Y') }} – {{ $guide->date_to->format('d/m/Y') }}</span>
                @if ($guide->isRecurring())
                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-blue-700">Recurrente: {{ $guide->weekdaysLabel() }}</span>
                @endif
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.guias.manifest', [$guide, 'fecha' => $date->toDateString()]) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#2B1113] ring-1 ring-black/10 hover:bg-black/5 transition-colors">Imprimir lista</a>
            <details class="relative">
                <summary class="cursor-pointer list-none rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#2B1113]/70 ring-1 ring-black/10 hover:bg-black/5">Más ▾</summary>
                <div class="absolute right-0 z-20 mt-1 w-48 space-y-0.5 rounded-xl bg-white p-1.5 text-sm shadow-xl ring-1 ring-black/10">
                    <a href="{{ route('admin.guias.edit', $guide) }}" class="block rounded-lg px-3 py-2 font-semibold text-[#2B1113] hover:bg-black/5">Editar guía</a>
                    @if ($guide->isManual())
                        <form method="POST" action="{{ route('admin.guias.destroy', $guide) }}" data-confirm="¿Eliminar esta guía? Se cancelarán sus apartados pendientes que aún no se hayan vinculado a un viaje real.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left font-semibold text-red-600 hover:bg-red-50">Eliminar guía</button>
                        </form>
                    @endif
                </div>
            </details>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('warning'))
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
            {{ session('warning') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @php
        $stepDate = function (int $dir) use ($guide, $date) {
            $d = $date->copy();
            for ($i = 0; $i < 14; $i++) {
                $d->addDays($dir);
                if ($d->lt($guide->date_from) || $d->gt($guide->date_to)) { return null; }
                if ($guide->runsOn($d)) { return $d->copy(); }
            }
            return null;
        };
        $prevDate = $stepDate(-1);
        $nextDate = $stepDate(1);
        $isPastDate = $date->lt(\Illuminate\Support\Carbon::today());
    @endphp
    <div class="mb-5 rounded-2xl bg-white px-4 py-3 ring-1 ring-black/5 shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('admin.guias.show', $guide) }}" class="flex items-center gap-1.5">
                @if ($prevDate)
                    <a href="{{ route('admin.guias.show', [$guide, 'fecha' => $prevDate->toDateString()]) }}" class="flex h-9 w-9 items-center justify-center rounded-xl bg-black/5 text-[#2B1113] hover:bg-black/10" aria-label="Día anterior">&lsaquo;</a>
                @endif
                <input type="date" name="fecha" value="{{ $date->format('Y-m-d') }}" min="{{ $guide->date_from->format('Y-m-d') }}" max="{{ $guide->date_to->format('Y-m-d') }}" onchange="this.form.submit()" aria-label="Fecha a apartar" class="rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2 text-sm font-semibold text-[#2B1113]">
                @if ($nextDate)
                    <a href="{{ route('admin.guias.show', [$guide, 'fecha' => $nextDate->toDateString()]) }}" class="flex h-9 w-9 items-center justify-center rounded-xl bg-black/5 text-[#2B1113] hover:bg-black/10" aria-label="Día siguiente">&rsaquo;</a>
                @endif
                <noscript><button type="submit" class="rounded-xl bg-black/5 px-3 py-2 text-xs font-bold">Ver</button></noscript>
            </form>
            <p class="text-sm font-semibold text-[#2B1113]/70">{{ ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'][$date->dayOfWeek] }} {{ $date->format('d/m/Y') }}</p>
            @if ($isPastDate)
                <span class="rounded-full bg-slate-200 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-700">Fecha pasada · solo lectura</span>
            @endif
            @unless ($isPastDate)
                <details class="ml-auto">
                    <summary class="cursor-pointer list-none rounded-xl px-3 py-2 text-xs font-bold text-[#2B1113]/70 ring-1 ring-black/10 hover:bg-black/5">Cambiar plantilla de esta fecha ▾</summary>
                    <div class="absolute right-6 z-20 mt-1 w-[min(92vw,32rem)] rounded-2xl bg-white p-4 shadow-xl ring-1 ring-black/10">
                        <form method="POST" action="{{ route('admin.guias.date-bus', $guide) }}" class="flex flex-wrap items-end gap-3" onsubmit="return confirm('¿Cambiar la plantilla solo del {{ $date->format('d/m/Y') }}? Los apartados de ese día se pasan al asiento con la misma etiqueta.')">
                @csrf
                @method('PUT')
                <input type="hidden" name="travel_date" value="{{ $date->format('Y-m-d') }}">
                <label class="block">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Plantilla de esta fecha</span>
                    <select name="bus_unit_id" class="mt-1 rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                        @foreach ($busUnits as $unit)
                            <option value="{{ $unit->id }}" @selected($unit->id === $dateUnit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="rounded-xl bg-[#8C1D2B] px-4 py-2 text-xs font-bold text-white hover:opacity-90 transition-opacity">Cambiar plantilla</button>
            </form>
                    </div>
                </details>
            @endunless
        </div>
        @php
            $openTrip = \App\Models\LandingRoute::where('from', $guide->from)->where('to', $guide->to)->whereDate('day', $date->toDateString())->first();
        @endphp
        @if ($openTrip && $hasPendingForDate && ! $date->lt(\Illuminate\Support\Carbon::today()))
            <form method="POST" action="{{ route('admin.guias.sync', $guide) }}" class="mt-3 flex flex-wrap items-center gap-3">
                @csrf
                <input type="hidden" name="travel_date" value="{{ $date->format('Y-m-d') }}">
                <span class="text-xs text-[#2B1113]/60">Ya hay un viaje abierto para esta fecha.</span>
                <button type="submit" class="rounded-xl bg-[#8C1D2B] px-4 py-2 text-xs font-bold text-white hover:opacity-90 transition-opacity">Sincronizar apartados con el viaje</button>
            </form>
        @endif
        @if ($openTrip && ! $hasPendingForDate && $syncedForDate->isNotEmpty())
            <p class="mt-3 text-xs font-semibold text-emerald-700">✓ Apartados ya sincronizados con el viaje de esta fecha.</p>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12 xl:items-start">
        {{-- ===================== Plano de asientos ===================== --}}
        <div class="xl:col-span-7 rounded-3xl bg-white p-6 ring-1 ring-black/5 shadow-sm">
            <details class="group mb-3">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-xs font-bold text-[#2B1113]/70">
                    <span class="flex items-center gap-3">
                        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#15803D] bg-white"></span> Disponible</span>
                        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#A16207] bg-[#FACC15]"></span> Apartado</span>
                        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#6B21A8] bg-[#A855F7]"></span> De planta</span>
                    </span>
                    <span class="rounded-full bg-black/5 px-2.5 py-1 group-open:bg-[#8C1D2B]/10 group-open:text-[#8C1D2B]">Leyenda completa</span>
                </summary>
                <div class="mt-3 grid grid-cols-1 gap-x-6 gap-y-1.5 rounded-xl bg-[#FFFBF6] p-3 text-[11px] font-semibold text-[#2B1113]/65 sm:grid-cols-2">
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#15803D] bg-white"></span> Disponible</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-[#16A34A] bg-white"></span> Seleccionado</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#A16207] bg-[#FACC15]"></span> Apartado en guía (para esta fecha)</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#991B1B] bg-[#EF4444]"></span> Regreso agendado (del mismo viaje)</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#6B21A8] bg-[#A855F7]"></span> Predeterminado (de planta)</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-[#EAB308] bg-white"></span> Disponible pero ya tiene regreso apartado</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-[#2563EB] bg-white"></span> Disponible para regreso, ya tiene ida apartada</span>
            </div>
            </details>

            <div id="admin-seat-canvas" class="overflow-auto rounded-2xl border border-black/10 bg-[#FFFBF6]" style="min-height:520px;"></div>
        </div>

        {{-- ===================== Panel derecho: apartado + lista ===================== --}}
        <div class="xl:col-span-5 space-y-6 xl:sticky xl:top-4">
            @if ($date->lt(\Illuminate\Support\Carbon::today()))
                <div class="rounded-3xl bg-white p-6 ring-1 ring-black/5 shadow-sm">
                    <h3 class="font-[Poppins] text-base font-bold text-[#2B1113]">Fecha pasada</h3>
                    <p class="mt-1 text-xs text-[#2B1113]/60">Elige una fecha dentro del rango de la guía que no haya pasado para poder apartar asientos.</p>
                </div>
            @else
            <form method="POST" action="{{ route('admin.guias.reservations.store', $guide) }}" id="apartado-form" class="rounded-3xl bg-white p-5 ring-1 ring-black/5 shadow-sm">
                @csrf
                <input type="hidden" name="travel_date" value="{{ $date->format('Y-m-d') }}">

                @php
                    $tripTypeLabels = \App\Models\TripTicketPrice::tripTypes();
                    $zones = $dateUnit->seats->pluck('zone')->filter()->unique()->sort()->values();
                @endphp

                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-[Poppins] text-base font-bold text-[#2B1113]">Apartar para el {{ $date->format('d/m/Y') }}</h3>
                </div>

                {{-- 1 · Asientos --}}
                <div class="mt-4">
                    <p class="mb-2 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#8C1D2B]"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#8C1D2B] text-[10px] text-white">1</span> Asientos</p>
                    <div id="apartado-selected-summary" class="rounded-xl bg-[#FFFBF6] p-3 text-xs text-[#2B1113]/60">
                    Clic en el plano para seleccionar asientos.
                </div>


                    <div id="apartado-hidden-inputs"></div>
                    <div id="admin-zone-picker" class="mt-3 hidden">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Zonas disponibles</span>
                    <p class="mt-0.5 text-[10px] text-[#2B1113]/40">Clic en una zona para seleccionar sus asientos en el plano.</p>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        @foreach ($zones as $zone)
                            <button type="button" data-zone="{{ $zone }}" class="admin-zone-chip rounded-full bg-white px-3 py-1.5 text-xs font-bold text-[#8C1D2B] ring-1 ring-[#8C1D2B]/30 hover:bg-[#8C1D2B]/10 transition-colors">{{ $zone }}</button>
                        @endforeach
                        @if ($zones->isEmpty())
                            <span class="text-[11px] text-[#2B1113]/40">No hay zonas definidas en el editor de esta unidad.</span>
                        @endif
                    </div>
                </div>


                </div>

                {{-- 2 · Cliente --}}
                <div class="mt-5 space-y-3 border-t border-black/5 pt-4">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#8C1D2B]"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#8C1D2B] text-[10px] text-white">2</span> Cliente</p>
                    <label class="block">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Nombre del cliente</span>
                        <input type="text" name="customer_name" value="{{ old('customer_name') }}" required maxlength="120" placeholder="Ej. María Hernández" class="mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                        @error('customer_name') <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p> @enderror
                    </label>
                    <label class="block">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">WhatsApp del cliente</span>
                        <input type="tel" inputmode="numeric" name="customer_phone" value="{{ old('customer_phone') }}" required maxlength="12" placeholder="444 123 4567" class="phone-mx-input mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                        <p class="mt-1 text-[10px] text-[#2B1113]/40">El boleto se envía por WhatsApp hasta que el viaje se abra y este apartado se vincule.</p>
                        @error('customer_phone') <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p> @enderror
                    </label>
                </div>

                {{-- 3 · Boleto y pago --}}
                <div class="mt-5 space-y-3 border-t border-black/5 pt-4">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#8C1D2B]"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#8C1D2B] text-[10px] text-white">3</span> Boleto y pago</p>
                    <label class="block">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Categoría</span>
                    <select name="trip_type" id="admin-trip-type-select" class="mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2.5 text-sm font-bold text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                        @foreach ($tripTypeLabels as $type => $label)
                            @php $estimatedPrice = \App\Models\TripTicketPrice::estimateUnitPrice($guide->from, $guide->to, $dateUnit->id, $type, 1);
                                $childPrice = \App\Models\TripTicketPrice::estimateUnitPrice($guide->from, $guide->to, $dateUnit->id, $type, 1, 'child');
                            @endphp
                            <option value="{{ $type }}" data-adult="{{ $estimatedPrice }}" data-child="{{ $childPrice }}" {{ $type === old('trip_type', \App\Models\TripTicketPrice::TYPE_ROUND_TRIP) ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[10px] text-[#2B1113]/40">El precio exacto se confirma cuando se abra el viaje real para esta fecha.</p>
                </label>

                <label id="admin-especial-mode" class="hidden block">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">El especial es de</span>
                    <select name="especial_mode" class="mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2.5 text-sm font-bold text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                        @foreach ([
                            \App\Models\SeatReservation::ESPECIAL_ROUND_TRIP => 'Redondo',
                            \App\Models\SeatReservation::ESPECIAL_ONE_WAY => 'Solo ida',
                            \App\Models\SeatReservation::ESPECIAL_RETURN => 'Solo regreso',
                        ] as $mode => $modeLabel)
                            <option value="{{ $mode }}">{{ $modeLabel }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[10px] text-[#2B1113]/40">Se cobra igual (mancuerna); solo cambia qué tramos cubre y su color.</p>
                </label>
                <script>
                    (function () {
                        const type = document.getElementById('admin-trip-type-select');
                        const wrap = document.getElementById('admin-especial-mode');
                        const sync = () => wrap.classList.toggle('hidden', type.value !== 'especial');
                        type.addEventListener('change', sync);
                        sync();
                    })();
                </script>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="block">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">¿Pagado?</span>
                            <select name="paid" id="admin-paid-select" required class="mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2.5 text-sm font-bold text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                                {{-- Default: NO pagado — it is switched to "Sí" only once they paid. --}}
                                <option value="1" {{ old('paid', '0') === '1' ? 'selected' : '' }}>Sí, ya está pagado</option>
                                <option value="0" {{ old('paid', '0') === '0' ? 'selected' : '' }}>No, pagará después</option>
                            </select>
                            @error('paid') <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p> @enderror
                        </label>

                        <label class="block">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Método de pago (todos)</span>
                            {{-- Not submitted directly — quick default that fills the
                                 per-seat selects (payment_method[seat_id]), same shared
                                 mechanism Apartar asientos uses. --}}
                            <select id="admin-payment-method-select" class="mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2.5 text-sm font-bold text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                                {{-- Default: "Por definir" until it is known how they pay. --}}
                                <option value="transfer">Transferencia</option>
                                <option value="cash">Efectivo</option>
                                <option value="tbd" selected>Por definir</option>
                            </select>
                            @error('payment_method') <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p> @enderror
                        </label>
                    </div>


                    <label class="block">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Abono (opcional)</span>
                        <input type="number" name="abono" min="0" step="0.01" value="{{ old('abono') }}" placeholder="Ej. 500 — solo se le cobrará lo que reste" class="mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                    </label>
                </div>

                {{-- 4 · Extras (plegado) --}}
                <details class="mt-5 rounded-2xl border border-black/5 bg-[#FFFBF6] px-4 py-3" @if (old('notes')) open @endif>
                    <summary class="cursor-pointer text-xs font-bold uppercase tracking-wider text-[#2B1113]/70">Extras: notas y asiento predeterminado</summary>
                    <div class="mt-3 space-y-3">
                        <label class="block">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Notas (opcional)</span>
                        <textarea name="notes" rows="2" maxlength="1000" placeholder="Ej. Pagará en efectivo al abordar" class="mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">{{ old('notes') }}</textarea>
                    </label>
                        <label class="flex items-center gap-2 rounded-xl bg-violet-50 p-3 ring-1 ring-violet-200">
                        <input type="checkbox" name="mark_as_standing" value="1" class="h-4 w-4 rounded border-violet-300 text-violet-700 focus:ring-violet-500">
                        @php $weekdayFullNames = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']; @endphp
                        <span class="text-xs font-semibold text-violet-900">Asiento(s) predeterminado(s) — se apartan solos cada {{ $weekdayFullNames[$date->dayOfWeek] }} de esta ruta a partir de ahora</span>
                    </label>
                    </div>
                </details>

                <button type="submit" id="apartado-submit" disabled class="mt-5 w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#8C1D2B] px-5 py-3 text-sm font-bold text-white shadow-sm shadow-[#8C1D2B]/20 hover:bg-[#6F1622] transition-colors disabled:cursor-not-allowed disabled:opacity-40">
                    Apartar en la guía
                </button>
            </form>
            @endif
        </div>
    </div>

    {{-- ===================== Lista de apartados de la guía (todas las fechas) ===================== --}}
    <div class="mt-6">
        {{-- Lista de apartados --}}
        <div class="rounded-3xl bg-white p-6 ring-1 ring-black/5 shadow-sm">
        <div class="flex items-center gap-2">
            <h3 class="font-[Poppins] text-base font-bold text-[#2B1113]">Apartados pendientes en esta guía</h3>
            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">{{ $rootsByCustomer->flatten(1)->count() }}</span>
        </div>

        @include('admin.partials.reservation-filters', ['filters' => $filters, 'keep' => ['fecha' => request('fecha')]])

        @if ($rootsByCustomer->isEmpty())
            <div class="mt-5 rounded-2xl border border-dashed border-black/10 bg-[#FFFBF6] px-4 py-8 text-center text-sm text-[#2B1113]/55">{{ collect($filters)->filter(fn ($v) => filled($v))->isNotEmpty() ? 'Ningún apartado coincide con los filtros.' : 'Aún no hay apartados pendientes en esta guía.' }}</div>
        @else
            <div class="mt-5 overflow-hidden rounded-2xl ring-1 ring-black/5">
                <table class="min-w-full text-sm">
                    <thead class="bg-[#FFFBF6] text-left">
                        <tr>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Asientos</th>
                            <th class="hidden px-4 py-3 md:table-cell">Tipo</th>
                            <th class="px-4 py-3">Pago</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    @php
                        // Un renglón por cliente y fecha: sus asientos van juntos aunque se hayan apartado por separado.
                        $rows = $rootsByCustomer
                            ->flatMap(fn ($rs, $name) => $rs->map(fn ($r) => [$name, $r]))
                            ->groupBy(fn ($x) => $x[0].'|'.$x[1]->travel_date?->toDateString().'|'.$x[1]->customer_phone)
                            ->map(fn ($g) => ['name' => $g->first()[0], 'roots' => $g->pluck(1)]);
                        $methodLabels = ['transfer' => 'Transferencia', 'cash' => 'Efectivo', 'tbd' => 'Por definir', 'card' => 'Tarjeta'];
                    @endphp
                    @foreach ($rows as $row)
                        @php
                            $customerName = $row['name'];
                            $reservation = $row['roots']->first();
                            $memberRoot = [];
                            foreach ($row['roots'] as $r) {
                                foreach (collect([$r])->merge($r->groupSeats) as $m) { $memberRoot[$m->id] = $r; }
                            }
                            $members = collect($memberRoot)->keys()->map(fn ($id) => collect([$reservation])->merge($reservation->groupSeats)->concat($row['roots']->skip(1)->flatMap(fn ($r) => collect([$r])->merge($r->groupSeats)))->firstWhere('id', $id))->filter()->sortBy(fn ($m) => $m->seat?->label, SORT_NATURAL)->values();
                            $allSeats = $members->map(fn ($m) => $m->seat?->label)->filter();
                            $seatMismatch = $members->contains(fn ($m) => $m->hasSeatMismatch());
                            $paidCount = $members->where('payment_status', 'completed')->count();
                            $payLabel = $paidCount === $members->count() ? 'Pagado' : ($paidCount === 0 ? 'Pendiente' : 'Parcial');
                            $payClass = $payLabel === 'Pagado' ? 'bg-emerald-100 text-emerald-700' : ($payLabel === 'Pendiente' ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800');
                            $methods = $members->pluck('payment_method')->unique()->map(fn ($m) => $methodLabels[$m] ?? '—')->implode(', ');
                            $types = $members->map(fn ($m) => ['label' => $m->trip_type_label, 'class' => $m->trip_type_badge_class])->unique('label');
                            $rowNote = $row['roots']->pluck('notes')->first(fn ($n) => $n && ! str_starts_with((string) $n, 'group:'));
                            $returnMismatch = $row['roots']->contains(fn ($root) =>
                                \App\Models\SeatReservation::hasInconsistentReturnSchedule(
                                    collect([$root])->merge($root->groupSeats)
                                )
                            );
                            $firstSel = ($members->first(fn ($m) => $m->hasSeatMismatch()) ?? $members->first())->id;
                        @endphp
                            <tbody x-data="{ open: {{ $seatMismatch ? 'true' : 'false' }}, sel: {{ $firstSel }} }" class="border-t border-black/5 {{ $seatMismatch ? 'bg-amber-50/60' : 'bg-white' }}">
                                <tr class="align-middle">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#8C1D2B]/10 text-xs font-bold text-[#8C1D2B]">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($customerName, 0, 1)) }}</span>
                                            <div class="min-w-0">
                                                <p class="truncate font-[Poppins] text-sm font-bold text-[#2B1113]">{{ $customerName }}</p>
                                                @if ($reservation->customer_phone)<p class="text-xs text-[#2B1113]/50">{{ $reservation->customer_phone }}</p>@endif
                                                @if ($returnMismatch)
                                                    <p class="mt-1.5 rounded-md bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-800 ring-1 ring-amber-200">⚠ Regreso agendado solo en algunos asientos — revisa cuáles faltan abajo.</p>
                                                @endif
                                                @if ($rowNote)
                                                    <p class="max-w-[16rem] truncate text-[11px] italic text-[#2B1113]/55" title="{{ $rowNote }}">{{ $rowNote }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs font-semibold text-[#2B1113]/70">{{ $reservation->travel_date?->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($members as $m)
                                                <button type="button" @click="open = true; sel = {{ $m->id }}" title="Editar el asiento {{ $m->seat?->label }}" :class="open && sel === {{ $m->id }} ? 'bg-[#8C1D2B] text-white ring-[#8C1D2B]' : 'bg-[#FFFBF6] text-[#2B1113] ring-black/10 hover:ring-[#8C1D2B]/50'" class="rounded-md px-2 py-0.5 text-[11px] font-bold ring-1 transition-colors">{{ $m->seat?->label ?? '—' }} · {{ $m->passenger_type_label }}</button>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="hidden px-4 py-3 md:table-cell"><div class="flex flex-wrap gap-1">@foreach ($types as $t)<span class="rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $t['class'] }}">{{ $t['label'] }}</span>@endforeach</div></td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $payClass }}">{{ $payLabel }}@if ($payLabel === 'Parcial') {{ $paidCount }}/{{ $members->count() }}@endif</span>
                                        <p class="mt-0.5 text-[11px] text-[#2B1113]/50">{{ $methods ?: '—' }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <button type="button" @click="open = !open" class="rounded-lg px-3 py-1.5 text-xs font-bold text-[#8C1D2B] ring-1 ring-[#8C1D2B]/30 hover:bg-[#8C1D2B]/5" x-text="open ? 'Cerrar' : 'Editar'">Editar</button>
                                        {{-- Borra el apartado completo de este cliente en esta fecha (todos sus asientos). --}}
                                        <form method="POST" action="{{ route('admin.guias.reservations.destroy-many', $guide) }}" class="inline" data-confirm-delete="Vas a BORRAR el apartado de {{ $customerName }} del {{ $reservation->travel_date?->format('d/m/Y') }}{{ $members->count() > 1 ? ' ('.$members->count().' asientos: '.$allSeats->implode(', ').')' : '' }}.">
                                            @csrf
                                            @method('DELETE')
                                            @foreach ($row['roots'] as $rootToDelete)
                                                <input type="hidden" name="ids[]" value="{{ $rootToDelete->id }}">
                                            @endforeach
                                            <button type="submit" class="ml-1 rounded-lg px-3 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50">Borrar</button>
                                        </form>
                                    </td>
                                </tr>
                                <tr x-show="open" x-cloak>
                                    <td colspan="6" class="bg-[#FFFBF6] px-4 py-4">
                                        @if ($members->count() > 1)
                                            <div class="mb-3 flex flex-wrap items-center gap-2">
                                                <span class="text-xs font-bold uppercase tracking-wide text-[#2B1113]/60">Editar el asiento:</span>
                                                @foreach ($members as $m)
                                                    <button type="button" @click="sel = {{ $m->id }}" :class="sel === {{ $m->id }} ? 'bg-[#8C1D2B] text-white' : 'bg-white text-[#2B1113] ring-1 ring-black/10 hover:ring-[#8C1D2B]/40'" class="rounded-lg px-3 py-1.5 text-xs font-bold transition-colors">{{ $m->seat?->label ?? '—' }} · {{ $m->passenger_type_label }}@if ($m->hasSeatMismatch()) ⚠@endif</button>
                                                @endforeach
                                            </div>
                                        @endif
                                        <div class="max-w-2xl">
                                            @foreach ($members as $member)
                                        <div x-show="sel === {{ $member->id }}" class="space-y-2">
                                        <div class="rounded-xl bg-white p-3 ring-1 ring-black/10">
                                            <p class="text-xs font-bold uppercase tracking-wide text-[#8C1D2B]">Asiento {{ $member->seat?->label ?? '—' }}</p>
                                            <form method="POST" action="{{ route('admin.guias.reservations.update-staged', [$guide, $member]) }}" class="mt-2 space-y-2">
                                                @csrf
                                                @method('PUT')
                                                <div class="grid grid-cols-3 gap-2">
                                                    <select name="trip_type" class="rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113]">
                                                        @foreach (\App\Models\TripTicketPrice::tripTypes() as $type => $label)
                                                            <option value="{{ $type }}" {{ $member->trip_type === $type ? 'selected' : '' }}>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="especial_mode" title="Si es especial: de ida, redondo o de regreso" class="rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113]">
                                                        @foreach ([\App\Models\SeatReservation::ESPECIAL_ROUND_TRIP => 'Esp. redondo', \App\Models\SeatReservation::ESPECIAL_ONE_WAY => 'Esp. solo ida', \App\Models\SeatReservation::ESPECIAL_RETURN => 'Esp. solo regreso'] as $mode => $modeLabel)
                                                            <option value="{{ $mode }}" {{ ($member->especialMode() ?? 'round_trip') === $mode ? 'selected' : '' }}>{{ $modeLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="payment_method" class="rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113]">
                                                        <option value="transfer" {{ $member->payment_method === 'transfer' ? 'selected' : '' }}>Transfer</option>
                                                        <option value="cash" {{ $member->payment_method === 'cash' ? 'selected' : '' }}>Efectivo</option>
                                                        <option value="tbd" {{ $member->payment_method === 'tbd' ? 'selected' : '' }}>Por definir</option>
                                                        @if ($member->payment_method === 'card')
                                                            <option value="card" selected>Tarjeta</option>
                                                        @endif
                                                    </select>
                                                    <select name="payment_status" class="rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113]">
                                                        <option value="pending" {{ $member->payment_status !== 'completed' ? 'selected' : '' }}>Pendiente</option>
                                                        <option value="completed" {{ $member->payment_status === 'completed' ? 'selected' : '' }}>Pagado</option>
                                                    </select>
                                                </div>
                                                <p class="text-[10px] text-[#2B1113]/40">Solo cambia este asiento. Al guardar se envía el aviso de ese asiento por WhatsApp.</p>
                                                <button type="submit" class="w-full rounded-lg bg-[#8C1D2B] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#6F1622] transition-colors">Guardar cambios</button>
                                            </form>

                                            @php
                                                $memberUnitId = $guide->busUnitIdFor($member->travel_date);
                                                $unitSeatsCache[$memberUnitId] ??= \App\Models\BusUnitSeat::where('bus_unit_id', $memberUnitId)->bookable()->get()->sortBy('label', SORT_NATURAL)->values();
                                                $takenForMove = $takenSeatIdsByDateLeg->get($member->travel_date->toDateString().'|'.$member->leg, collect());
                                                $moveSeats = $unitSeatsCache[$memberUnitId]->reject(fn ($s) => $takenForMove->contains($s->id) || $s->id === $member->bus_unit_seat_id);
                                            @endphp
                                            <form method="POST" action="{{ route('admin.guias.reservations.reassign-seat', [$guide, $member]) }}" class="mt-2 space-y-1.5 border-t border-black/5 pt-2" data-confirm="¿Cambiar el asiento {{ $member->seat?->label }} por otro?">
                                                @csrf
                                                <span class="text-[9px] font-bold uppercase tracking-wider text-[#2B1113]/60">Cambiar de asiento</span>
                                                <div class="flex gap-1.5">
                                                    <select name="bus_unit_seat_id" required class="flex-1 rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113]">
                                                        <option value="">Ahora: {{ $member->seat?->label ?? '—' }} — elige otro…</option>
                                                        @foreach ($moveSeats as $seatOption)
                                                            <option value="{{ $seatOption->id }}">{{ $seatOption->label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="shrink-0 rounded-lg bg-[#2B1113] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#2B1113]/80 transition-colors">Reasignar</button>
                                                </div>
                                                <p class="text-[10px] text-[#2B1113]/40">No se envía WhatsApp por este cambio.</p>
                                            </form>

                                            @php
                                                $memberRootRes = $memberRoot[$member->id];
                                                $rootSize = 1 + $memberRootRes->groupSeats->count();
                                            @endphp
                                            <form method="POST" action="{{ $rootSize > 1 ? route('admin.guias.reservations.remove-seat', [$guide, $member]) : route('admin.guias.reservations.destroy', [$guide, $memberRootRes]) }}" class="mt-3 border-t border-black/5 pt-2" @if ($rootSize > 1) data-confirm="¿Quitar el asiento {{ $member->seat?->label }} de este apartado?" @else data-confirm-delete="Vas a BORRAR el asiento {{ $member->seat?->label }} de la guía." @endif>
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-bold text-red-600 hover:text-red-700">Quitar este asiento</button>
                                            </form>
                                        </div>
                                        @if ($member->hasSeatMismatch())
                                            @php
                                                $takenForSlot = $takenSeatIdsByDateLeg->get($member->travel_date->toDateString().'|'.$member->leg, collect());
                                                $freeSeats = $currentBusSeats->reject(fn ($s) => $takenForSlot->contains($s->id));
                                            @endphp
                                            <div class="mt-2 rounded-lg bg-amber-50 p-2 ring-1 ring-amber-200">
                                                <p class="text-[10px] font-bold text-amber-800">⚠ El asiento {{ $member->seat?->label ?? '—' }} no existe en el autobús actual de la guía — elige uno disponible:</p>
                                                <form method="POST" action="{{ route('admin.guias.reservations.reassign-seat', [$guide, $member]) }}" class="mt-1.5 flex gap-1.5">
                                                    @csrf
                                                    <select name="bus_unit_seat_id" required class="flex-1 rounded-lg border border-amber-300 bg-white px-2 py-1 text-[11px] font-bold text-[#2B1113]">
                                                        <option value="">Selecciona un asiento…</option>
                                                        @foreach ($freeSeats as $seatOption)
                                                            <option value="{{ $seatOption->id }}">{{ $seatOption->label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="shrink-0 rounded-lg bg-amber-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-amber-700 transition-colors">Reasignar</button>
                                                </form>
                                            </div>
                                        @endif
                                        </div>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                    @endforeach
                </table>
            </div>
        @endif

        @if ($syncedForDate->isNotEmpty())
            <h3 class="mt-8 font-[Poppins] text-base font-bold text-[#2B1113]">Sincronizados con el viaje ({{ $date->format('d/m/Y') }})</h3>
            <ul class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                @foreach ($syncedForDate->groupBy('customer_name') as $customerName => $items)
                    <li class="rounded-xl bg-emerald-50 p-3 ring-1 ring-emerald-200">
                        <p class="text-sm font-bold text-[#2B1113]">{{ $customerName }}</p>
                        <div class="mt-1 flex flex-wrap gap-1.5">
                            @foreach ($items as $item)
                                <span class="rounded-md bg-white px-2 py-0.5 text-[11px] font-bold text-[#2B1113] ring-1 ring-black/10">{{ $item->seat?->label }}</span>
                            @endforeach
                        </div>
                        <p class="mt-1 text-[10px] font-bold uppercase tracking-wide text-emerald-700">Sincronizado</p>
                    </li>
                @endforeach
            </ul>
        @endif
        </div>
    </div>

    <script>
        window.__ADMIN_SEAT_PICKER__ = {
            tripEnded: {{ $date->lt(\Illuminate\Support\Carbon::today()) ? 'true' : 'false' }},
            canvasWidth: {{ $dateUnit->canvas_width }},
            canvasHeight: {{ $dateUnit->canvas_height }},
            hasUpperDeck: {{ $dateUnit->has_upper_deck ? 'true' : 'false' }},
            seats: {!! json_encode($dateUnit->seats->map(fn ($s) => [
                'id' => $s->id,
                'label' => $s->label,
                'kind' => $s->kind,
                'type' => $s->type,
                'deck' => $s->deck,
                'shape' => $s->shape,
                'width' => $s->width,
                'height' => $s->height,
                'corner_radius' => $s->corner_radius,
                'border_width' => $s->border_width,
                'color' => $s->color,
                'allowed_trip_type' => $s->allowed_trip_type,
                'zone' => $s->zone,
                'pos_x' => $s->pos_x,
                'pos_y' => $s->pos_y,
            ])) !!},
            // Outbound (ida/redondo/especial) legs only — a return leg
            // staged via SeatReservation::createReturnLegTicket() lives on
            // this SAME guide (not a reversed one — see TripGuide::
            // linkTrip()) but is reported separately below as
            // returnLegSeatIds, same split showOpenTrip() does for a real
            // trip, so it blocks a new "regreso" on that seat without also
            // blocking ida/redondo/especial — they're different passengers
            // on different runs of the same seat+date.
            seatStatuses: {!! json_encode($seatStatuses) !!},
            // Already-synced apartados (now on the real trip) still occupy their
            // seat on this date — painted as taken so they stay visible.
            takenIds: {!! json_encode($syncedForDate->pluck('bus_unit_seat_id')->unique()->values()) !!},
            returnLegSeatIds: {!! json_encode($returnLegSeatIdsForDate) !!},
            // Seats whose only outbound booking that date is a plain "ida"
            // (no return of its own yet) — free to sell as a same-day
            // "regreso" to a different passenger; see isReleasedForRegreso()
            // in admin-seat-picker.js.
            idaOnlySeatIds: {!! json_encode($idaOnlySeatIdsForDate) !!},
            seatIsStanding: {!! json_encode($standingSeatIds->mapWithKeys(fn ($id) => [$id => true])) !!},
            // Who holds each seat (hover tooltip on the map).
            seatHolders: {!! json_encode($seatHolders, JSON_UNESCAPED_UNICODE) !!},
        };
    </script>
    @vite(['resources/js/admin-seat-picker.js'])
</x-admin-layout>
