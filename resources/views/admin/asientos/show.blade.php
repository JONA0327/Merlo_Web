<x-admin-layout :active="'guias'" :title="'Apartar asientos — '.$trip->from.' → '.$trip->to">
    <div class="mb-6 flex flex-col gap-2 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <a href="{{ route('admin.guias.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#8C1D2B] hover:text-[#6F1622]">
                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17.5 10a.75.75 0 01-.75.75H5.56l3.22 3.22a.75.75 0 11-1.06 1.06l-4.5-4.5a.75.75 0 010-1.06l4.5-4.5a.75.75 0 111.06 1.06L5.56 9.25h11.19A.75.75 0 0117.5 10z" clip-rule="evenodd"/></svg>
                Volver a Guías
            </a>
            <h2 class="mt-2 font-[Poppins] text-2xl font-bold text-[#2B1113]">{{ $trip->from }} → {{ $trip->to }}</h2>
            <p class="mt-1 text-sm text-[#2B1113]/60">
                {{ $trip->day ? $trip->day->format('d/m/Y') : 'Sin fecha' }} ·
                {{ $trip->departure_time_formatted ?? 'Sin horario' }} ·
                {{ $trip->formatted_price }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-[#2B1113]/60">
            @unless ($trip->hasEnded())
                <form method="POST" action="{{ route('admin.guias.trip-bus', $guide) }}" class="inline-flex items-center gap-1.5" onsubmit="return confirm('¿Cambiar la plantilla de este viaje? Los apartados se pasan al asiento con la misma etiqueta.')">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="travel_date" value="{{ $trip->day->toDateString() }}">
                    <select name="bus_unit_id" aria-label="Plantilla" class="rounded-full border border-black/10 bg-white px-3 py-1.5 text-xs font-semibold text-[#2B1113] outline-none focus:ring-2 focus:ring-[#8C1D2B]/20">
                        @foreach ($busUnits as $unit)
                            <option value="{{ $unit->id }}" @selected($unit->id === $trip->bus_unit_id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-full bg-[#8C1D2B] px-3 py-1.5 text-white hover:opacity-90 transition-opacity">Cambiar plantilla</button>
                </form>
            @endunless
            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-amber-800">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-600"></span>
                {{ $pendingCount }} pendiente{{ $pendingCount === 1 ? '' : 's' }}
            </span>
            <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-2.5 py-1 text-blue-800">
                <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                {{ $sentCount }} enviado{{ $sentCount === 1 ? '' : 's' }}
            </span>
            <a href="{{ route('admin.guias.manifest', [$guide, 'fecha' => $trip->day->toDateString()]) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-full bg-[#2B1113]/5 px-3 py-1.5 text-[#2B1113] hover:bg-[#2B1113]/10 transition-colors">
                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 2.75C5 1.784 5.784 1 6.75 1h6.5c.966 0 1.75.784 1.75 1.75v3.552c.377.046.752.097 1.126.153A2.212 2.212 0 0118 8.653v4.097A2.25 2.25 0 0115.75 15h-.241l.305 1.984A1.75 1.75 0 0113.84 19H6.16a1.75 1.75 0 01-1.973-2.016L4.491 15H4.25A2.25 2.25 0 012 12.75V8.653c0-1.082.775-2.034 1.874-2.198.374-.056.75-.107 1.126-.153V2.75zm8.5 3.397V2.75a.25.25 0 00-.25-.25h-6.5a.25.25 0 00-.25.25v3.397c1.126-.1 2.264-.148 3.5-.148s2.374.049 3.5.148zm-7 9.853l.414-2.691c1.364-.1 2.73-.15 4.086-.15 1.356 0 2.722.05 4.086.15l.414 2.691a.25.25 0 01-.247.287H6.747a.25.25 0 01-.247-.287z" clip-rule="evenodd"/></svg>
                Imprimir lista
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if (isset($otherTrips) && $otherTrips->isNotEmpty())
        <div class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <p class="font-bold">⚠ Hay otro viaje de esta ruta el mismo día con apartados que no aparecen en esta lista:</p>
            @foreach ($otherTrips as $other)
                <details class="mt-2">
                    <summary class="cursor-pointer font-medium">Unidad {{ $other->busUnit?->name ?? '—' }} · {{ $other->seatReservations->count() }} asiento(s){{ $other->trashed() ? ' · viaje eliminado' : '' }}</summary>
                    <ul class="mt-1 space-y-0.5 pl-4 text-xs">
                        @foreach ($other->seatReservations->sortBy(fn ($r) => (int) $r->seat?->label) as $r)
                            <li>Asiento {{ $r->seat?->label ?? '—' }} · {{ $r->customer_display_name }} · {{ $r->trip_type_label }}</li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
        </div>
    @endif

    {{-- ===================== Corte del viaje ===================== --}}
    @php $money = fn ($v) => '$'.number_format($v, 2); @endphp
    <details class="mb-6 rounded-3xl bg-white p-5 ring-1 ring-black/5 shadow-sm">
        <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2">
            <h3 class="font-[Poppins] text-base font-bold text-[#2B1113]">Corte del viaje · {{ $trip->day?->format('d/m/Y') }}</h3>
            @if ($corteSaved?->sent_at)
                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold text-emerald-700">Enviado a Control {{ $corteSaved->sent_at->format('d/m/Y H:i') }}</span>
            @endif
            <span class="ml-auto text-sm font-bold text-[#8C1D2B]">{{ $money($corte['sold_amount'] + $corte['external_amount']) }} <span class="text-xs font-semibold text-[#2B1113]/50">· ver detalle ▾</span></span>
        </summary>
        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm md:grid-cols-4">
            @foreach ([
                ['Asientos vendidos (con apartados)', ($corte['sold_seats'] + $corte['external_seats']).' ('.($corte['sold_seats'] - $corte['apartado_seats']).' pagados, '.$corte['apartado_seats'].' apartados'.($corte['external_seats'] ? ', '.$corte['external_seats'].' sin apartar en guía' : '').')'],
                ['Total vendido', $money($corte['sold_amount'] + $corte['external_amount'])],
                ['Abonos ya recibidos', $money($corte['abonos_amount'])],
                ['Vendido sin apartar en guía', $corte['external_seats'].' asientos · '.$money($corte['external_amount'])],
            ] as [$label, $value])
                <div class="rounded-2xl bg-[#FFFBF6] p-3">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">{{ $label }}</dt>
                    <dd class="mt-1 text-lg font-bold text-[#2B1113]">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <p class="mt-3 text-xs text-[#2B1113]/50">Incluye los asientos apartados, al precio de su categoría en este viaje. Los abonos ya están dentro del total.</p>

        <a href="{{ route('admin.viajes.corte.show', $trip) }}" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-[#8C1D2B] px-5 py-2.5 text-sm font-bold text-white hover:opacity-90 transition-opacity">
            Corte del viaje
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z" clip-rule="evenodd"/></svg>
        </a>
        <span class="mt-4 ml-2 text-xs text-[#2B1113]/50">Gastos del día, efectivo y envío a Control.</span>
    </details>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12 xl:items-start">
        {{-- ===================== Plano de asientos ===================== --}}
        <div class="xl:col-span-7 rounded-3xl bg-white p-6 ring-1 ring-black/5 shadow-sm">
            <details class="group mb-3">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-xs font-bold text-[#2B1113]/70">
                    <span class="flex flex-wrap items-center gap-3">
                        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#15803D] bg-white"></span> Disponible</span>
                        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#A16207] bg-[#FACC15]"></span> Apartado</span>
                        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#1D4ED8] bg-[#3B82F6]"></span> Enviado</span>
                        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#991B1B] bg-[#EF4444]"></span> Vendido</span>
                    </span>
                    <span class="rounded-full bg-black/5 px-2.5 py-1 group-open:bg-[#8C1D2B]/10 group-open:text-[#8C1D2B]">Leyenda completa</span>
                </summary>
                <div class="mt-3 grid grid-cols-1 gap-x-6 gap-y-1.5 rounded-xl bg-[#FFFBF6] p-3 text-[11px] font-semibold text-[#2B1113]/65 sm:grid-cols-2">
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#15803D] bg-white"></span> Disponible</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-[#16A34A] bg-white"></span> Seleccionado</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#A16207] bg-[#FACC15]"></span> Apartado (pendiente)</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#1D4ED8] bg-[#3B82F6]"></span> Boleto enviado</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#991B1B] bg-[#EF4444]"></span> Vendido</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#C2410C] bg-[#FB923C]"></span> Tiene viaje de regreso (no disponible en redondo/especial)</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-[#6B21A8] bg-[#A855F7]"></span> Predeterminado (de planta)</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-[#EAB308] bg-white"></span> Disponible pero ya tiene regreso apartado</span>
                <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-[#2563EB] bg-white"></span> Disponible para regreso, ya tiene ida apartada</span>
            </div>
            </details>

            <div id="admin-seat-canvas" class="overflow-auto rounded-2xl border border-black/10 bg-[#FFFBF6]" style="min-height:520px;"></div>
        </div>

        {{-- ===================== Panel derecho: apartado + lista ===================== --}}
        <div class="xl:col-span-5 space-y-6 xl:sticky xl:top-4">
            @if ($trip->hasEnded())
                <div class="rounded-3xl bg-white p-6 ring-1 ring-black/5 shadow-sm">
                    <h3 class="font-[Poppins] text-base font-bold text-[#2B1113]">Viaje cerrado</h3>
                    <p class="mt-1 text-xs text-[#2B1113]/60">La fecha de este viaje ya pasó. Puedes seguir viendo los apartados de abajo, pero ya no se pueden crear nuevos apartados, enviar boletos ni editar la disponibilidad de asientos.</p>
                </div>
            @else
            {{-- Form para crear apartado --}}
            <form method="POST" action="{{ route('admin.guias.reservations.store', $guide) }}" id="apartado-form" class="rounded-3xl bg-white p-5 ring-1 ring-black/5 shadow-sm">
                @csrf
                <input type="hidden" name="travel_date" value="{{ $trip->day->toDateString() }}">

                @php
                    $tripTypeLabels = \App\Models\TripTicketPrice::tripTypes();
                    $zones = $trip->busUnit->seats->pluck('zone')->filter()->unique()->sort()->values();
                @endphp

                <h3 class="font-[Poppins] text-base font-bold text-[#2B1113]">Apartar para un cliente</h3>
                <p class="mt-1 text-xs text-[#2B1113]/60">Selecciona uno o varios asientos en el plano y captura los datos del cliente. Al guardar, el boleto se envía <strong>automáticamente por WhatsApp</strong>.</p>

                <div class="mt-4">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#8C1D2B]"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#8C1D2B] text-[10px] text-white">1</span> Asientos</p>
                    <div class="mt-2"><div id="apartado-selected-summary" class="rounded-xl bg-[#FFFBF6] p-3 text-xs text-[#2B1113]/60">
                    Clic en el plano para seleccionar asientos.
                </div>


                    <div id="apartado-hidden-inputs"></div></div>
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

                <div class="mt-5 space-y-3 border-t border-black/5 pt-4">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#8C1D2B]"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#8C1D2B] text-[10px] text-white">2</span> Cliente</p>
                    <label class="block">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Nombre del cliente</span>
                        <input type="text" id="admin-apartado-customer-name" name="customer_name" value="{{ old('customer_name') }}" required maxlength="120" placeholder="Ej. María Hernández" list="agenda-clientes-list" autocomplete="off" class="mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                        <datalist id="agenda-clientes-list">
                            @foreach ($customers as $c)
                                <option value="{{ $c->name }}">{{ $c->phone }}</option>
                            @endforeach
                        </datalist>
                        <p class="mt-1 text-[10px] text-[#2B1113]/40">Elige un nombre de la <a href="{{ route('admin.agenda.index') }}" target="_blank" class="underline">agenda</a> para autollenar teléfono/correo, o escribe uno nuevo.</p>
                        @error('customer_name') <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p> @enderror
                    </label>
                    <label class="block">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">WhatsApp del cliente</span>
                        <input type="tel" inputmode="numeric" id="admin-apartado-customer-phone" name="customer_phone" value="{{ old('customer_phone') }}" required maxlength="12" placeholder="444 123 4567" class="phone-mx-input mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                        <p class="mt-1 text-[10px] text-[#2B1113]/40">A 10 dígitos se le agrega automáticamente el 52 de México. Al guardar el apartado, el boleto se envía automáticamente por WhatsApp a este número.</p>
                        @error('customer_phone') <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p> @enderror
                    </label>
                </div>

                <div class="mt-5 space-y-3 border-t border-black/5 pt-4">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#8C1D2B]"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#8C1D2B] text-[10px] text-white">3</span> Boleto y pago</p>
                    <label class="block">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Categoría</span>
                    <select name="trip_type" id="admin-trip-type-select" class="mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2.5 text-sm font-bold text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                        @foreach ($tripTypeLabels as $type => $label)
                            @php $price = $trip->priceFor($type); @endphp
                            <option value="{{ $type }}" data-adult="{{ $price?->price ?? 0 }}" data-child="{{ $price?->child_price ?? $price?->price ?? 0 }}" {{ $type === old('trip_type', \App\Models\TripTicketPrice::TYPE_ROUND_TRIP) ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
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
                    <div id="admin-regreso-date" class="mt-3 hidden rounded-xl bg-red-50 p-3 ring-1 ring-red-200">
                    <label class="block">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-red-900/70">Fecha de regreso</span>
                        <input type="date" name="regreso_date" value="{{ old('regreso_date', $trip->return_date?->toDateString()) }}" min="{{ now()->toDateString() }}" class="mt-1 w-full rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-bold text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                    </label>
                    <p class="mt-1 text-[10px] text-red-900/60">
                        @if ($trip->return_date)
                            Este viaje regresa el {{ $trip->return_date->format('d/m/Y') }}. Si el pasajero regresa otro día, se agenda en la guía de esa fecha y se vincula solo cuando se abra el viaje.
                        @else
                            Si el pasajero regresa otro día, se agenda en la guía de esa fecha y se vincula solo cuando se abra el viaje.
                        @endif
                    </p>
                    @error('regreso_date') <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p> @enderror
                    <p id="admin-regreso-taken-note" class="mt-2 hidden text-[11px] font-semibold"></p>
                </div>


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
                            {{-- Not submitted directly (no name) — it's a quick default
                                 that fills in the per-seat selects below, which is what
                                 actually submits as payment_method[seat_id]. Lets a
                                 2+ seat apartado split across methods, e.g. one seat
                                 cash and another transfer. --}}
                            <select id="admin-payment-method-select" class="mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2.5 text-sm font-bold text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                                {{-- Default: "Por definir" until it is known how they pay. --}}
                                <option value="transfer">Transferencia</option>
                                <option value="cash">Efectivo</option>
                                <option value="tbd" selected>Por definir</option>
                            </select>
                            @error('payment_method') <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p> @enderror
                        </label>
                    </div>
                    <p id="admin-payment-hint" class="text-[10px] text-[#2B1113]/40"></p>


                    <label id="admin-abono-field" class="block {{ old('paid', '0') === '1' ? 'hidden' : '' }}">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Abono (opcional)</span>
                        <input type="number" name="abono" min="0" step="0.01" value="{{ old('abono') }}" placeholder="Ej. 500 — solo se le cobrará lo que reste" class="mt-1 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                    </label>
                </div>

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
                        <span class="text-xs font-semibold text-violet-900">Asiento(s) predeterminado(s) — se apartan solos cada {{ $trip->day !== null ? $weekdayFullNames[$trip->day->dayOfWeek] : 'día' }} de esta ruta a partir de ahora</span>
                    </label>
                    </div>
                </details>

                <button type="submit" id="apartado-submit" disabled class="mt-5 w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#8C1D2B] px-5 py-3 text-sm font-bold text-white shadow-sm shadow-[#8C1D2B]/20 hover:bg-[#6F1622] transition-colors disabled:cursor-not-allowed disabled:opacity-40">
                    Apartar y enviar por WhatsApp
                </button>
            </form>
            @endif
        </div>
    </div>

    {{-- ===================== Lista de apartados (abajo del mapa, ancho completo) ===================== --}}
    <div class="mt-6 rounded-3xl bg-white p-6 ring-1 ring-black/5 shadow-sm">
        <h3 class="font-[Poppins] text-base font-bold text-[#2B1113]">Apartados</h3>

        @include('admin.partials.reservation-filters', ['filters' => $filters])

        @if ($reservations->isEmpty())
            <p class="mt-3 text-xs text-[#2B1113]/50">{{ collect($filters)->filter(fn ($v) => filled($v))->isNotEmpty() ? 'Ningún apartado coincide con los filtros.' : 'Aún no hay apartados para este viaje.' }}</p>
        @else
            @php $reservationsByCustomer = $reservations->getCollection()->groupBy(fn ($r) => $r->customer_display_name.'|'.$r->customer_phone); @endphp
            <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($reservationsByCustomer as $customerReservations)
                    <li class="rounded-2xl border border-black/5 bg-white p-4 ring-1 ring-black/5">
                        <p class="font-[Poppins] text-sm font-bold text-[#2B1113]">{{ $customerReservations->first()->customer_display_name }}</p>
                        <p class="mt-0.5 text-[11px] text-[#2B1113]/60 break-all">{{ $customerReservations->first()->customer_display_email ?: '—' }}</p>

                        <ul class="mt-3 space-y-3">
                        @foreach ($customerReservations as $reservation)
                            @php
                                $allSeats = collect([$reservation->seat?->label])->merge($reservation->groupSeats->pluck('seat.label'))->filter();
                                $reservation->setRelation('landingRoute', $trip);
                                $standingAssignment = str_starts_with((string) $reservation->notes, 'Asiento de planta')
                                    ? $standingBySeat->get($reservation->bus_unit_seat_id)
                                    : null;
                                $returnMismatch = \App\Models\SeatReservation::hasInconsistentReturnSchedule(collect([$reservation])->merge($reservation->groupSeats));
                            @endphp
                            <li class="rounded-xl border border-black/5 bg-[#FFFBF6] p-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                    @foreach ($allSeats as $seatLabel)
                                        <span class="rounded-md bg-white px-2 py-0.5 text-[11px] font-bold text-[#2B1113] ring-1 ring-black/10">{{ $seatLabel }}</span>
                                    @endforeach
                                    <span class="rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $reservation->trip_type_badge_class }}">{{ $reservation->trip_type_label }} · {{ $reservation->passenger_type_label }}</span>
                                    <span class="rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $reservation->isPending() ? 'bg-amber-200 text-amber-900' : ($reservation->isSent() ? 'bg-blue-200 text-blue-900' : 'bg-slate-200 text-slate-700') }}">
                                        {{ $reservation->status }}
                                    </span>
                                </div>
                                @if ($allSeats->count() > 1)
                                    <p class="mt-1.5 text-[10px] font-semibold text-[#2B1113]/50">{{ $allSeats->count() }} asientos · se envían juntos en una sola imagen</p>
                                @endif
                                @if ($reservation->ticket_sent_at)
                                    <p class="mt-1.5 text-[10px] font-semibold text-[#2B1113]/50">Enviado {{ $reservation->ticket_sent_at->diffForHumans() }}</p>
                                @endif
                                @if ($reservation->notes)
                                    <p class="mt-1.5 text-[11px] italic text-[#2B1113]/60">{{ $reservation->notes }}</p>
                                @endif
                                @if ($returnMismatch)
                                    <p class="mt-1.5 rounded-md bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-800 ring-1 ring-amber-200">⚠ Regreso agendado solo en algunos asientos — revisa cuáles faltan abajo.</p>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-col items-end gap-1.5">
                                @if (! $reservation->ticket_sent_at && ! $trip->hasEnded())
                                    <form method="POST" action="{{ route('admin.guias.reservations.send', [$guide, $reservation]) }}" class="inline" data-confirm="¿Enviar {{ $allSeats->count() > 1 ? 'los boletos' : 'el boleto' }} a {{ $reservation->customer_display_name }}?">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-blue-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-blue-700 transition-colors">
                                            <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/><path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/></svg>
                                            Enviar boleto{{ $allSeats->count() > 1 ? 's' : '' }}
                                        </button>
                                    </form>
                                @endif
                                @if ($standingAssignment && ! $trip->hasEnded())
                                    <form method="POST" action="{{ route('admin.guias.release-standing', [$guide, $standingAssignment, 'fecha' => $trip->day->toDateString()]) }}" class="inline" data-confirm="¿Este pasajero no viaja hoy? El asiento queda libre solo para este viaje — seguirá apartándose solo en los demás.">
                                        @csrf
                                        <button type="submit" class="text-[10px] font-semibold text-violet-700 hover:text-violet-900">No viaja hoy — liberar</button>
                                    </form>
                                @endif
                                @unless ($trip->hasEnded())
                                    <form method="POST" action="{{ route('admin.guias.reservations.destroy', [$guide, $reservation]) }}" class="inline" data-confirm-delete="Vas a BORRAR este apartado{{ $allSeats->count() > 1 ? ' ('.$allSeats->count().' asientos)' : '' }}. {{ $allSeats->count() > 1 ? 'Los asientos volverán' : 'El asiento volverá' }} a estar disponible{{ $allSeats->count() > 1 ? 's' : '' }}.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-[10px] font-semibold text-red-600 hover:text-red-700">Borrar</button>
                                    </form>
                                @endunless
                            </div>
                        </div>

                        @foreach (collect([$reservation])->merge($reservation->groupSeats) as $member)
                            @php $member->setRelation('landingRoute', $trip); @endphp
                            @if ($member->hasSeatMismatch())
                                @php
                                    $takenForLeg = $takenSeatIdsByLeg->get($member->leg, collect());
                                    $freeSeats = $currentBusSeats->reject(fn ($s) => $takenForLeg->contains($s->id));
                                @endphp
                                <div class="mt-3 rounded-lg bg-amber-50 p-2 ring-1 ring-amber-200">
                                    <p class="text-[10px] font-bold text-amber-800">⚠ El asiento {{ $member->seat?->label ?? '—' }} no corresponde al autobús de este viaje (la guía estaba en otra plantilla) — elige uno disponible:</p>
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
                        @endforeach

                        {{-- Editar / reprogramar / quitar: por boleto (asiento), nunca en general --}}
                        <ul class="mt-3 space-y-2">
                            @foreach (collect([$reservation])->merge($reservation->groupSeats) as $member)
                                @php $member->setRelation('landingRoute', $trip); @endphp
                                <li class="rounded-lg bg-white p-2 ring-1 ring-black/5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-md bg-[#FFFBF6] px-2 py-0.5 text-[11px] font-bold text-[#2B1113] ring-1 ring-black/10">{{ $member->seat?->label ?? '—' }}</span>
                                        <span class="rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $member->trip_type_badge_class }}">{{ $member->trip_type_label }} · {{ $member->passenger_type_label }}</span>
                                        <span class="rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $member->isPaymentCompleted() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $member->payment_method_label }} · {{ $member->isPaymentCompleted() ? 'pagado' : 'pendiente' }}</span>
                                        <span class="ml-auto flex flex-wrap items-center gap-2">
                                            @if (! $member->isFullyCheckedIn() && ! $trip->hasEnded())
                                                <button type="button" class="admin-edit-category-toggle text-[10px] font-semibold text-[#8C1D2B] hover:text-[#6F1622]" data-target="edit-category-{{ $member->id }}">Editar</button>
                                            @endif
                                            @if ($member->canAdminRescheduleReturn())
                                                <button type="button" class="admin-edit-category-toggle text-[10px] font-semibold text-[#8C1D2B] hover:text-[#6F1622]" data-target="reschedule-return-{{ $member->id }}">Reprogramar regreso</button>
                                            @endif
                                            @if ($allSeats->count() > 1 && ! $member->isFullyCheckedIn() && ! $trip->hasEnded())
                                                <form method="POST" action="{{ route('admin.guias.reservations.remove-seat', [$guide, $member]) }}" class="inline" data-confirm="¿Quitar el asiento {{ $member->seat?->label }} de este apartado?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-[10px] font-semibold text-red-600 hover:text-red-700">Quitar</button>
                                                </form>
                                            @endif
                                        </span>
                                    </div>

                                    @if (! $member->isFullyCheckedIn() && ! $trip->hasEnded())
                                        <div id="edit-category-{{ $member->id }}" class="admin-edit-category-panel mt-2 hidden rounded-xl bg-[#FFFBF6] p-3 ring-1 ring-black/10">
                                            <form method="POST" action="{{ route('admin.guias.reservations.update-category', [$guide, $member]) }}" class="space-y-2">
                                                @csrf
                                                @method('PUT')
                                                <div class="grid grid-cols-3 gap-2">
                                                    <label class="block">
                                                        <span class="text-[9px] font-bold uppercase tracking-wider text-[#2B1113]/60">Categoría</span>
                                                        <select name="trip_type" class="mt-1 w-full rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                                                            @foreach (\App\Models\TripTicketPrice::tripTypes() as $type => $label)
                                                                <option value="{{ $type }}" {{ $member->trip_type === $type ? 'selected' : '' }}>{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                        <select name="especial_mode" title="Si es especial: de ida, redondo o de regreso" class="mt-1 w-full rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113]">
                                                            @foreach ([\App\Models\SeatReservation::ESPECIAL_ROUND_TRIP => 'Esp. redondo', \App\Models\SeatReservation::ESPECIAL_ONE_WAY => 'Esp. solo ida', \App\Models\SeatReservation::ESPECIAL_RETURN => 'Esp. solo regreso'] as $mode => $modeLabel)
                                                                <option value="{{ $mode }}" {{ ($member->especialMode() ?? 'round_trip') === $mode ? 'selected' : '' }}>{{ $modeLabel }}</option>
                                                            @endforeach
                                                        </select>
                                                    </label>
                                                    <label class="block">
                                                        <span class="text-[9px] font-bold uppercase tracking-wider text-[#2B1113]/60">Pago</span>
                                                        <select name="payment_method" class="mt-1 w-full rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                                                            <option value="transfer" {{ $member->payment_method === 'transfer' ? 'selected' : '' }}>Transfer</option>
                                                            <option value="cash" {{ $member->payment_method === 'cash' ? 'selected' : '' }}>Efectivo</option>
                                                            <option value="tbd" {{ $member->payment_method === 'tbd' ? 'selected' : '' }}>Por definir</option>
                                                            @if ($member->payment_method === 'card')
                                                                <option value="card" selected>Tarjeta</option>
                                                            @endif
                                                        </select>
                                                    </label>
                                                    <label class="block">
                                                        <span class="text-[9px] font-bold uppercase tracking-wider text-[#2B1113]/60">Estado</span>
                                                        <select name="payment_status" class="mt-1 w-full rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                                                            <option value="pending" {{ $member->payment_status !== 'completed' ? 'selected' : '' }}>Pendiente</option>
                                                            <option value="completed" {{ $member->payment_status === 'completed' ? 'selected' : '' }}>Pagado</option>
                                                        </select>
                                                    </label>
                                                </div>
                                                @if ($member->isRegreso())
                                                    <label class="block">
                                                        <span class="text-[9px] font-bold uppercase tracking-wider text-[#2B1113]/60">Fecha de regreso</span>
                                                        <input type="date" name="regreso_date" value="{{ $trip->return_date?->toDateString() }}" min="{{ now()->toDateString() }}" class="mt-1 w-full rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                                                        <span class="mt-0.5 block text-[10px] text-[#2B1113]/40">Si cambias el día, el asiento sale de este viaje y se agenda en la guía de esa fecha.</span>
                                                    </label>
                                                @endif
                                                <p class="text-[10px] text-[#2B1113]/40">Solo cambia el asiento {{ $member->seat?->label }}.</p>
                                                <button type="submit" class="w-full rounded-lg bg-[#8C1D2B] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#6F1622] transition-colors">Guardar cambios</button>
                                            </form>

                                            @php
                                                $takenForMove = $takenSeatIdsByLeg->get($member->leg, collect());
                                                $moveSeats = $currentBusSeats->reject(fn ($s) => $takenForMove->contains($s->id) || $s->id === $member->bus_unit_seat_id);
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
                                        </div>
                                    @endif

                                    @if ($member->canAdminRescheduleReturn())
                                        <div id="reschedule-return-{{ $member->id }}" class="admin-edit-category-panel mt-2 hidden rounded-xl bg-[#FFFBF6] p-3 ring-1 ring-black/10">
                                            @php $returnOptions = $member->returnRescheduleOptions(); @endphp
                                            <p class="text-[9px] font-bold uppercase tracking-wider text-[#2B1113]/60">¿El asiento {{ $member->seat?->label }} no regresa el mismo día?</p>
                                            <p class="mt-1 text-[10px] text-[#2B1113]/40">Elige la fecha real de regreso que diga el cliente. Es una sola vez: se genera un boleto nuevo (asiento sujeto a disponibilidad) y no se puede volver a cambiar.</p>

                                            @if ($returnOptions->isNotEmpty())
                                                <form method="POST" action="{{ route('admin.checkin.reschedule-return', $member) }}" class="mt-2 flex flex-col gap-2 sm:flex-row" data-confirm="¿Confirmar la nueva fecha de regreso? Esta acción no se puede deshacer.">
                                                    @csrf
                                                    <select name="landing_route_id" required class="flex-1 rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113]">
                                                        <option value="">Selecciona la fecha de regreso…</option>
                                                        @foreach ($returnOptions as $option)
                                                            <option value="{{ $option->id }}">{{ $option->day?->toSpanishLongDate() }} &middot; {{ $option->available_seats }} disponibles</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="shrink-0 rounded-lg bg-[#8C1D2B] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#6F1622] transition-colors">Reprogramar</button>
                                                </form>
                                            @endif

                                            <form method="POST" action="{{ route('admin.checkin.reschedule-return', $member) }}" class="mt-2 flex flex-col gap-2 sm:flex-row" data-confirm="¿Agendar esta fecha de regreso? Esta acción no se puede deshacer.">
                                                @csrf
                                                <input type="date" name="travel_date" min="{{ now()->toDateString() }}" required class="flex-1 rounded-lg border border-black/10 bg-white px-2 py-1.5 text-xs font-bold text-[#2B1113]">
                                                <button type="submit" class="shrink-0 rounded-lg bg-[#2B1113]/5 px-3 py-1.5 text-xs font-bold text-[#2B1113] hover:bg-[#2B1113]/10 transition-colors">Agendar (sin viaje aún)</button>
                                            </form>
                                            <p class="mt-1 text-[10px] text-[#2B1113]/40">Si esa fecha no está en la lista, agéndala aquí — el asiento se asigna solo en cuanto el viaje se abra.</p>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                            </li>
                        @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4">{{ $reservations->links() }}</div>
        @endif
    </div>

    <script>
        // Agenda de clientes: pick a name already on file and autofill
        // the phone instead of retyping it (the datalist option's
        // visible text is the phone; the value is the name).
        (function () {
            const customers = @json($customers->map(fn ($c) => ['name' => $c->name, 'phone' => $c->phone])->values());
            const nameInput = document.getElementById('admin-apartado-customer-name');
            const phoneInput = document.getElementById('admin-apartado-customer-phone');
            if (!nameInput || !phoneInput) return;

            nameInput.addEventListener('input', () => {
                const match = customers.find((c) => c.name === nameInput.value);
                if (match) {
                    phoneInput.value = match.phone;
                }
            });
        })();

        document.querySelectorAll('.admin-edit-category-toggle').forEach((btn) => {
            btn.addEventListener('click', () => {
                const panel = document.getElementById(btn.getAttribute('data-target'));
                if (panel) panel.classList.toggle('hidden');
            });
        });

        (function () {
            const paidSelect = document.getElementById('admin-paid-select');
            const methodSelect = document.getElementById('admin-payment-method-select');
            const hint = document.getElementById('admin-payment-hint');
            const abonoField = document.getElementById('admin-abono-field');
            if (!paidSelect || !methodSelect || !hint) return;

            function updateHint() {
                const paid = paidSelect.value === '1';
                abonoField?.classList.toggle('hidden', paid);
                if (paid) {
                    hint.textContent = 'Se manda el boleto con QR por WhatsApp de inmediato.';
                    return;
                }
                if (methodSelect.value === 'transfer') {
                    hint.textContent = 'Se crea como pendiente con una referencia de transferencia; valídala después en Pagos para mandar el boleto con QR.';
                } else {
                    hint.textContent = 'Se crea como pendiente y solo se manda un aviso de reservación; confirma el pago después en Pagos para imprimir/mandar el boleto con QR.';
                }
            }

            paidSelect.addEventListener('change', updateHint);
            methodSelect.addEventListener('change', updateHint);
            updateHint();
        })();
    </script>

    <script>
        window.__ADMIN_SEAT_PICKER__ = {
            tripId: {{ $trip->id }},
            tripEnded: {{ $trip->hasEnded() ? 'true' : 'false' }},
            unitName: {!! json_encode($trip->busUnit->name) !!},
            canvasWidth: {{ $trip->busUnit->canvas_width }},
            canvasHeight: {{ $trip->busUnit->canvas_height }},
            hasUpperDeck: {{ $trip->busUnit->has_upper_deck ? 'true' : 'false' }},
            seats: {!! json_encode($trip->busUnit->seats->map(fn ($s) => [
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
            // Map of seat_id → status (pending | sent | null when free).
            // The admin can still pick "free" seats only — pending/sent
            // show as already taken. Outbound leg only — see
            // SeatReservation::pickerAvailability().
            seatStatuses: {!! json_encode($seatStatuses) !!},
            returnLegSeatIds: {!! json_encode($returnLegSeatIds) !!},
            // Whoever most recently claimed the seat — lets the picker
            // paint a "regreso" claim red (matching the manifest's color
            // scheme) instead of the generic pending/sent colors.
            seatTripTypes: {!! json_encode($seatTripTypes) !!},
            // The set of seats already taken by a real client purchase
            // (separate from admin apartados). Empty unless the customer
            // flow has been used in this environment.
            takenIds: {!! json_encode($takenIds) !!},
            releasedSeatIds: {!! json_encode($releasedSeatIds) !!},
            idaOnlySeatIds: {!! json_encode($idaOnlySeatIds) !!},
            tripReturnDate: @json($trip->return_date?->toDateString()),
            seatIsStanding: {!! json_encode($standingSeatIds->mapWithKeys(fn ($id) => [$id => true])) !!},
            // "Regreso otro día": which seats already have a regreso on that date.
            regresoTakenUrl: @json(route('admin.guias.regreso-taken', $guide)),
            tripDate: @json($trip->day?->toDateString()),
            // Who holds each seat (hover tooltip on the map).
            seatHolders: {!! json_encode($seatHolders, JSON_UNESCAPED_UNICODE) !!},
        };
    </script>
    @vite(['resources/js/admin-seat-picker.js'])
</x-admin-layout>
