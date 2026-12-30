<x-admin-layout :active="'guias'" :title="'Guías'">
    <div class="mb-8 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="font-[Poppins] text-2xl font-bold text-[#2B1113]">Guías</h2>
            <p class="mt-1 text-sm text-[#2B1113]/60">Todo en un solo lugar: crea la guía, publícala en la web si quieres venderla y aparta asientos por fecha.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.guias.historico') }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#2B1113] ring-1 ring-black/10 hover:bg-black/5 transition-colors">
                Ver histórico
            </a>
            <a href="{{ route('admin.guias.create') }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#8C1D2B] px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-[#8C1D2B]/20 hover:bg-[#6F1622] transition-colors">
                Nueva guía
            </a>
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
        $weekdayLabels = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        $dotColors = ['manual' => 'bg-blue-600', 'orange' => 'bg-orange-500', 'blue' => 'bg-sky-500', 'green' => 'bg-emerald-500', 'purple' => 'bg-purple-500', 'pink' => 'bg-pink-500', 'red' => 'bg-red-500'];
        $selected = $days->first(fn ($d) => $d['date']->isToday()) ?? $days->first();
        $todayTabs = $days->first(fn ($d) => $d['date']->isToday())['tabs'] ?? collect();
        $pendingTotal = $guides->sum('pending_count');
        $publishedCount = $activeTrips->count();
    @endphp

    {{-- ===================== Resumen ===================== --}}
    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Salen hoy', $todayTabs->count(), 'text-[#8C1D2B]'],
            ['Apartados pendientes', $pendingTotal, 'text-amber-600'],
            ['Publicadas en la web', $publishedCount, 'text-emerald-600'],
            ['Guías internas', $activeInternal->count(), 'text-blue-600'],
        ] as [$label, $value, $color])
            <div class="rounded-2xl bg-white px-5 py-4 ring-1 ring-black/5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wide text-[#2B1113]/50">{{ $label }}</p>
                <p class="mt-1 font-[Poppins] text-3xl font-extrabold {{ $color }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div x-data="{ view: 'agenda', day: '{{ $selected['date']->toDateString() }}', q: '', kind: 'all' }">
        {{-- ===================== Pestañas ===================== --}}
        <div class="mb-5 inline-flex rounded-2xl bg-[#2B1113]/5 p-1">
            <button type="button" @click="view = 'agenda'" :class="view === 'agenda' ? 'bg-white text-[#8C1D2B] shadow-sm' : 'text-[#2B1113]/60 hover:text-[#2B1113]'" class="rounded-xl px-5 py-2 text-sm font-bold transition-colors">Agenda</button>
            <button type="button" @click="view = 'activas'" :class="view === 'activas' ? 'bg-white text-[#8C1D2B] shadow-sm' : 'text-[#2B1113]/60 hover:text-[#2B1113]'" class="rounded-xl px-5 py-2 text-sm font-bold transition-colors">
                Guías activas <span class="ml-1 rounded-full bg-[#8C1D2B]/10 px-2 py-0.5 text-[11px] text-[#8C1D2B]">{{ $activeTrips->count() + $activeInternal->count() }}</span>
            </button>
        </div>

        {{-- ===================== AGENDA: elige un día, ve sus guías ===================== --}}
        <section x-show="view === 'agenda'" class="rounded-3xl bg-white p-5 ring-1 ring-black/5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('admin.guias.index', ['inicio' => $weekStart->copy()->subWeek()->toDateString()]) }}" class="text-sm font-semibold text-[#8C1D2B] hover:text-[#6F1622]">&larr; Anterior</a>
                <p class="font-[Poppins] text-sm font-bold text-[#2B1113]">{{ $weekStart->format('d/m/Y') }} – {{ $weekStart->copy()->addDays(6)->format('d/m/Y') }}</p>
                <a href="{{ route('admin.guias.index', ['inicio' => $weekStart->copy()->addWeek()->toDateString()]) }}" class="text-sm font-semibold text-[#8C1D2B] hover:text-[#6F1622]">Siguiente &rarr;</a>
            </div>

            <div class="mt-4 grid grid-cols-7 gap-1.5 sm:gap-2">
                @foreach ($days as $d)
                    <button type="button" @click="day = '{{ $d['date']->toDateString() }}'"
                        :class="day === '{{ $d['date']->toDateString() }}' ? 'bg-[#8C1D2B] text-white shadow-md shadow-[#8C1D2B]/25' : 'bg-[#FFFBF6] text-[#2B1113] ring-1 ring-black/5 hover:ring-[#8C1D2B]/40'"
                        class="flex flex-col items-center rounded-2xl px-1 py-2.5 transition-all {{ $d['isPast'] ? 'opacity-60' : '' }}">
                        <span class="text-[10px] font-bold uppercase tracking-wide opacity-70">{{ $weekdayLabels[$d['date']->dayOfWeek] }}</span>
                        <span class="font-[Poppins] text-lg font-extrabold leading-tight">{{ $d['date']->format('d') }}</span>
                        <span class="mt-0.5 text-[10px] font-semibold {{ $d['date']->isToday() ? 'underline decoration-[#F5B301] decoration-2 underline-offset-2' : 'opacity-70' }}">{{ $d['date']->isToday() ? 'Hoy' : ($d['tabs']->count().' guía'.($d['tabs']->count() === 1 ? '' : 's')) }}</span>
                    </button>
                @endforeach
            </div>

            @foreach ($days as $d)
                <div x-show="day === '{{ $d['date']->toDateString() }}'" x-cloak class="mt-5">
                    <div class="mb-3 flex items-center gap-2">
                        <h3 class="font-[Poppins] text-base font-bold text-[#2B1113]">{{ $weekdayLabels[$d['date']->dayOfWeek] }} {{ $d['date']->format('d/m/Y') }}</h3>
                        @if ($d['isPast'])
                            <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-slate-600">Cerrado · solo consulta</span>
                        @elseif ($d['date']->isToday())
                            <span class="rounded-full bg-[#F5B301]/25 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#6B4E00]">Hoy</span>
                        @endif
                    </div>

                    @if ($d['tabs']->isEmpty())
                        <div class="rounded-2xl border border-dashed border-black/10 bg-[#FFFBF6] px-4 py-8 text-center text-sm text-[#2B1113]/55">
                            No hay guías programadas este día.
                            <a href="{{ route('admin.guias.create') }}" class="font-bold text-[#8C1D2B] hover:underline">Crear una guía</a>
                        </div>
                    @else
                        <div class="space-y-2">
                            @foreach ($d['tabs'] as $tab)
                                <a href="{{ route('admin.guias.show', $tab['guide']) }}?fecha={{ $d['date']->toDateString() }}" class="group flex items-center gap-3 rounded-2xl border border-black/5 bg-[#FFFBF6] px-4 py-3 transition-all hover:border-[#8C1D2B]/30 hover:bg-white hover:shadow-md">
                                    <span class="h-10 w-1.5 shrink-0 rounded-full {{ $dotColors[$tab['color'] ?? ''] ?? 'bg-[#8C1D2B]/30' }}"></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-[Poppins] text-sm font-bold text-[#2B1113]">{{ $tab['label'] }}</p>
                                        <p class="truncate text-xs text-[#2B1113]/55">
                                            {{ empty($tab['manual']) ? 'Publicada' : 'Interna' }}@if ($tab['guide']->busUnit) · {{ $tab['guide']->busUnit->name }}@endif
                                        </p>
                                    </div>
                                    @if ($tab['pending_count'] > 0)
                                        <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-bold text-amber-800">{{ $tab['pending_count'] }} apartado{{ $tab['pending_count'] === 1 ? '' : 's' }}</span>
                                    @endif
                                    <span class="shrink-0 rounded-xl bg-[#8C1D2B] px-4 py-2 text-xs font-bold text-white transition-colors group-hover:bg-[#6F1622]">{{ $d['isPast'] ? 'Consultar' : 'Abrir' }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </section>

        {{-- ===================== GUÍAS ACTIVAS: buscar, filtrar y administrar ===================== --}}
        <section x-show="view === 'activas'" x-cloak class="rounded-3xl bg-white p-5 ring-1 ring-black/5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <input type="search" x-model="q" placeholder="Buscar ruta, unidad…" class="w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-4 py-2.5 text-sm sm:max-w-xs">
                <div class="inline-flex rounded-xl bg-[#2B1113]/5 p-1 text-xs font-bold">
                    @foreach (['all' => 'Todas', 'pub' => 'Publicadas', 'int' => 'Internas'] as $k => $label)
                        <button type="button" @click="kind = '{{ $k }}'" :class="kind === '{{ $k }}' ? 'bg-white text-[#8C1D2B] shadow-sm' : 'text-[#2B1113]/60'" class="rounded-lg px-3 py-1.5 transition-colors">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            @if ($activeTrips->isEmpty() && $activeInternal->isEmpty())
                <div class="mt-5 rounded-2xl border border-dashed border-black/10 bg-[#FFFBF6] px-4 py-8 text-center text-sm text-[#2B1113]/60">
                    Aún no hay guías activas. Crea la primera con "Nueva guía".
                </div>
            @else
                <div class="mt-5 divide-y divide-black/5 overflow-hidden rounded-2xl ring-1 ring-black/5">
                    @foreach ($activeTrips as $trip)
                        @php $g = $trip->guide; @endphp
                        <div x-show="(kind === 'all' || kind === 'pub') && $el.dataset.s.includes(q.toLowerCase())" data-s="{{ \Illuminate\Support\Str::lower($trip->from.' '.$trip->to.' '.($trip->busUnit?->name)) }}" class="flex flex-col gap-3 bg-white px-4 py-3.5 lg:flex-row lg:items-center">
                            <span class="hidden h-10 w-1.5 shrink-0 rounded-full lg:block {{ $dotColors[$trip->color ?? ''] ?? 'bg-[#8C1D2B]/30' }}"></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-[Poppins] text-sm font-bold text-[#2B1113]">{{ $trip->from }} → {{ $trip->to }}</p>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $trip->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $trip->is_active ? 'Publicada' : 'Oculta' }}</span>
                                    @if ($trip->featured)<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-700">★ Destacada</span>@endif
                                    @if ($g && $g->pending_count)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800 ring-1 ring-amber-200">{{ $g->pending_count }} apartado{{ $g->pending_count === 1 ? '' : 's' }}</span>@endif
                                </div>
                                <p class="mt-0.5 text-xs text-[#2B1113]/60">
                                    {{ $trip->isRecurring() ? 'Recurrente: '.$trip->recurringWeekdaysLabel() : ($trip->day?->format('d/m/Y') ?? 'Sin fecha') }} · {{ $trip->departure_time_formatted ?? '—' }}@if ($trip->busUnit) · {{ $trip->busUnit->name }}@endif
                                    · Ida <strong class="text-[#8C1D2B]">{{ $trip->formattedPriceFor(\App\Models\TripTicketPrice::TYPE_ONE_WAY) ?? '—' }}</strong>
                                    · Redondo <strong class="text-[#8C1D2B]">{{ $trip->formattedPriceFor(\App\Models\TripTicketPrice::TYPE_ROUND_TRIP) ?? '—' }}</strong>
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                                @if ($g)
                                    <a href="{{ route('admin.guias.show', [$g, 'fecha' => ($trip->day ?? $g->nextRunningDate())->toDateString()]) }}" class="rounded-xl bg-[#8C1D2B] px-4 py-2 text-xs font-bold text-white hover:bg-[#6F1622]">Abrir</a>
                                @endif
                                <details class="relative">
                                    <summary class="cursor-pointer list-none rounded-xl px-3 py-2 text-xs font-bold text-[#2B1113]/70 ring-1 ring-black/10 hover:bg-black/5">Más ▾</summary>
                                    <div class="absolute right-0 z-20 mt-1 w-44 space-y-0.5 rounded-xl bg-white p-1.5 text-sm shadow-xl ring-1 ring-black/10">
                                        <a href="{{ route('admin.viajes.edit', $trip) }}" class="block rounded-lg px-3 py-2 font-semibold text-[#2B1113] hover:bg-black/5">Editar</a>
                                        <a href="{{ route('admin.precios.index') }}" class="block rounded-lg px-3 py-2 font-semibold text-[#2B1113] hover:bg-black/5">Precios</a>
                                        <form method="POST" action="{{ route('admin.viajes.toggle-featured', $trip) }}">@csrf @method('PATCH')
                                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left font-semibold text-[#2B1113] hover:bg-black/5">{{ $trip->featured ? 'Quitar destaque' : 'Destacar' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.viajes.destroy', $trip) }}" onsubmit="return confirm('¿Eliminar esta guía publicada? Dejará de venderse en la web.')">@csrf @method('DELETE')
                                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left font-semibold text-red-600 hover:bg-red-50">Eliminar</button>
                                        </form>
                                    </div>
                                </details>
                            </div>
                        </div>
                    @endforeach

                    @foreach ($activeInternal as $g)
                        <div x-show="(kind === 'all' || kind === 'int') && $el.dataset.s.includes(q.toLowerCase())" data-s="{{ \Illuminate\Support\Str::lower($g->from.' '.$g->to.' '.($g->busUnit?->name)) }}" class="flex flex-col gap-3 bg-white px-4 py-3.5 lg:flex-row lg:items-center">
                            <span class="hidden h-10 w-1.5 shrink-0 rounded-full bg-blue-600 lg:block"></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-[Poppins] text-sm font-bold text-[#2B1113]">{{ $g->from }} → {{ $g->to }}</p>
                                    <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-blue-700">Interna</span>
                                    @if ($g->pending_count)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800 ring-1 ring-amber-200">{{ $g->pending_count }} apartado{{ $g->pending_count === 1 ? '' : 's' }}</span>@endif
                                </div>
                                <p class="mt-0.5 text-xs text-[#2B1113]/60">{{ $g->isRecurring() ? 'Recurrente: '.$g->weekdaysLabel() : $g->date_from->format('d/m/Y').($g->date_to->ne($g->date_from) ? ' – '.$g->date_to->format('d/m/Y') : '') }}@if ($g->busUnit) · {{ $g->busUnit->name }}@endif</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                                <a href="{{ route('admin.guias.show', [$g, 'fecha' => $g->nextRunningDate()->toDateString()]) }}" class="rounded-xl bg-[#8C1D2B] px-4 py-2 text-xs font-bold text-white hover:bg-[#6F1622]">Abrir</a>
                                <details class="relative">
                                    <summary class="cursor-pointer list-none rounded-xl px-3 py-2 text-xs font-bold text-[#2B1113]/70 ring-1 ring-black/10 hover:bg-black/5">Más ▾</summary>
                                    <div class="absolute right-0 z-20 mt-1 w-44 space-y-0.5 rounded-xl bg-white p-1.5 text-sm shadow-xl ring-1 ring-black/10">
                                        <a href="{{ route('admin.guias.edit', $g) }}" class="block rounded-lg px-3 py-2 font-semibold text-[#2B1113] hover:bg-black/5">Editar</a>
                                        <form method="POST" action="{{ route('admin.guias.destroy', $g) }}" data-confirm="¿Eliminar esta guía? Se cancelarán {{ $g->pending_count }} apartado(s) pendiente(s) que aún no se hayan vinculado.">@csrf @method('DELETE')
                                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left font-semibold text-red-600 hover:bg-red-50">Eliminar</button>
                                        </form>
                                    </div>
                                </details>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-admin-layout>
