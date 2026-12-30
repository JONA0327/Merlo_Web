<x-admin-layout active="planta" title="De planta">
    <div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="font-[Poppins] text-2xl font-bold text-[#2B1113]">Asientos de planta</h2>
            <p class="mt-1 max-w-3xl text-sm text-[#2B1113]/60">Asientos fijos para clientes recurrentes: se asignan solos cada vez que se abre un viaje de esa ruta, en los días que elijas y con la misma unidad. Quedan pendientes de pago como cualquier apartado.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>
    @endif

    @php
        $totalSeats = $groups->sum(fn ($g) => count($g->seats));
        $activeGroups = $groups->where('is_active', true)->count();
    @endphp
    <div class="mb-6 grid grid-cols-3 gap-3">
        @foreach ([['Clientes de planta', $groups->count(), 'text-[#8C1D2B]'], ['Asientos fijos', $totalSeats, 'text-blue-600'], ['Activos', $activeGroups, 'text-emerald-600']] as [$l, $v, $c])
            <div class="rounded-2xl bg-white px-5 py-4 ring-1 ring-black/5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wide text-[#2B1113]/50">{{ $l }}</p>
                <p class="mt-1 font-[Poppins] text-3xl font-extrabold {{ $c }}">{{ $v }}</p>
            </div>
        @endforeach
    </div>

    <div x-data="{ add: {{ ($errors->any() || $groups->isEmpty()) ? 'true' : 'false' }}, q: '' }">
        {{-- ===================== Agregar ===================== --}}
        <div class="mb-6 rounded-3xl bg-white ring-1 ring-black/5 shadow-sm">
            <button type="button" @click="add = !add" class="flex w-full items-center justify-between gap-3 p-5 text-left">
                <span class="font-[Poppins] text-base font-bold text-[#2B1113]">Agregar asiento de planta</span>
                <span class="rounded-xl px-4 py-2 text-xs font-bold" :class="add ? 'bg-black/5 text-[#2B1113]/70' : 'bg-[#8C1D2B] text-white'" x-text="add ? 'Cerrar' : '+ Nuevo'">+ Nuevo</span>
            </button>

            <form x-show="add" x-cloak method="POST" action="{{ route('admin.planta.store') }}" class="space-y-5 border-t border-black/5 p-5 pt-5">
                @csrf

                <div>
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#8C1D2B]"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#8C1D2B] text-[10px] text-white">1</span> Ruta y asiento</p>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <x-input-label for="planta-from" value="Origen" />
                        <select id="planta-from" name="from" required class="mt-1.5 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2.5 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                            <option value="" disabled {{ old('from') ? '' : 'selected' }}>Origen…</option>
                            @foreach ($destinations as $dest)
                                <option value="{{ $dest->name }}" {{ old('from') === $dest->name ? 'selected' : '' }}>{{ $dest->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('from')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="planta-to" value="Destino" />
                        <select id="planta-to" name="to" required class="mt-1.5 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2.5 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                            <option value="" disabled {{ old('to') ? '' : 'selected' }}>Destino…</option>
                            @foreach ($destinations as $dest)
                                <option value="{{ $dest->name }}" {{ old('to') === $dest->name ? 'selected' : '' }}>{{ $dest->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('to')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="planta-bus-unit" value="Unidad" />
                        <select id="planta-bus-unit" name="bus_unit_id" required class="mt-1.5 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2.5 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                            <option value="" disabled selected>Selecciona la unidad…</option>
                            @foreach ($busUnits as $unit)
                                <option value="{{ $unit->id }}" {{ (string) old('bus_unit_id') === (string) $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('bus_unit_id')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="planta-seat" value="Asiento" />
                        <select id="planta-seat" name="bus_unit_seat_id" required class="mt-1.5 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2.5 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                            <option value="" selected>Elige primero la unidad…</option>
                        </select>
                        <x-input-error :messages="$errors->get('bus_unit_seat_id')" class="mt-1" />
                    </div>
                    </div>
                </div>

                <div class="border-t border-black/5 pt-5">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#8C1D2B]"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#8C1D2B] text-[10px] text-white">2</span> Cliente</p>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <x-input-label for="planta-name" value="Nombre del cliente" />
                            <x-text-input id="planta-name" name="customer_name" type="text" required class="block mt-1.5 w-full" value="{{ old('customer_name') }}" placeholder="Ej. María Hernández" />
                            <x-input-error :messages="$errors->get('customer_name')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="planta-phone" value="Teléfono" />
                            <x-text-input id="planta-phone" name="customer_phone" type="text" required class="block mt-1.5 w-full" value="{{ old('customer_phone') }}" placeholder="444 123 4567" />
                            <x-input-error :messages="$errors->get('customer_phone')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="planta-email" value="Correo (opcional)" />
                            <x-text-input id="planta-email" name="customer_email" type="email" class="block mt-1.5 w-full" value="{{ old('customer_email') }}" />
                            <x-input-error :messages="$errors->get('customer_email')" class="mt-1" />
                        </div>
                    </div>
                </div>

                <div class="border-t border-black/5 pt-5">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#8C1D2B]"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#8C1D2B] text-[10px] text-white">3</span> Cuándo y categoría</p><p class="mt-0.5 text-xs text-[#2B1113]/55">Sin marcar ningún día, se asigna todos los días que corra la ruta.</p>
                    <div class="mt-3 grid grid-cols-1 gap-3 lg:grid-cols-[1fr_2fr]">
                    <div>
                        <x-input-label for="planta-trip-type" value="Categoría" />
                        <select id="planta-trip-type" name="trip_type" required class="mt-1.5 w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2.5 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                            @foreach ($tripTypeLabels as $type => $label)
                                <option value="{{ $type }}" {{ old('trip_type', 'one_way') === $type ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('trip_type')" class="mt-1" />
                    </div>
                        <div>
                            <x-input-label value="Días de la semana (opcional)" />
                            <div class="mt-1.5 flex flex-wrap gap-2">
                                @foreach (['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'] as $i => $label)
                                    <label class="flex cursor-pointer items-center gap-1.5 rounded-xl border border-black/10 bg-[#FFFBF6] px-3 py-2 text-sm font-semibold text-[#2B1113] has-[:checked]:border-[#8C1D2B] has-[:checked]:bg-[#8C1D2B]/5">
                                        <input type="checkbox" name="weekdays[]" value="{{ $i }}" class="h-4 w-4 rounded text-[#8C1D2B] focus:ring-[#8C1D2B]" {{ in_array($i, old('weekdays', [])) ? 'checked' : '' }}>
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('weekdays')" class="mt-1" />
                        </div>
                    </div>
                    <div class="mt-3">
                        <x-input-label for="planta-notes" value="Notas (opcional)" />
                        <x-text-input id="planta-notes" name="notes" type="text" class="block mt-1.5 w-full" value="{{ old('notes') }}" placeholder="Ej. Empleado de la empresa X" />
                    </div>
                </div>

                <div class="flex justify-end border-t border-black/5 pt-5">
                    <x-primary-button type="submit" class="justify-center px-8">Agregar asiento de planta</x-primary-button>
                </div>
            </form>
        </div>

        {{-- ===================== Lista ===================== --}}
        <div class="rounded-3xl bg-white p-5 ring-1 ring-black/5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h3 class="font-[Poppins] text-base font-bold text-[#2B1113]">Clientes de planta</h3>
                <input type="search" x-model="q" placeholder="Buscar cliente, teléfono o ruta…" class="w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-4 py-2.5 text-sm sm:max-w-xs">
            </div>

            @if ($groups->isEmpty())
                <div class="mt-5 rounded-2xl border border-dashed border-black/10 bg-[#FFFBF6] px-4 py-10 text-center text-sm text-[#2B1113]/60">Aún no hay asientos de planta configurados. Agrega el primero arriba.</div>
            @else
                <div class="mt-5 space-y-3">
                    @foreach ($groups as $i => $g)
                        <div x-show="$el.dataset.s.includes(q.toLowerCase())" data-s="{{ \Illuminate\Support\Str::lower($g->customer_name.' '.$g->customer_phone.' '.$g->from.' '.$g->to) }}" class="rounded-2xl border border-black/5 bg-[#FFFBF6] p-4">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-center">
                                <div class="flex min-w-0 items-center gap-3 lg:w-64">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#8C1D2B]/10 text-sm font-bold text-[#8C1D2B]">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($g->customer_name, 0, 1)) }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-[Poppins] text-sm font-bold text-[#2B1113]">{{ $g->customer_name }}</p>
                                        <p class="text-xs text-[#2B1113]/55">{{ $g->customer_phone }}</p>
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p class="font-[Poppins] text-sm font-bold text-[#2B1113]">{{ $g->from }} &rarr; {{ $g->to }}</p>
                                    <p class="mt-0.5 text-xs text-[#2B1113]/60">Unidad {{ $g->busUnit->name ?? '—' }} · {{ $tripTypeLabels[$g->trip_type] ?? $g->trip_type }}</p>
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach ($g->seats as $seat)
                                            <span class="rounded-lg bg-white px-2 py-1 text-[11px] font-bold text-[#2B1113] ring-1 ring-black/10" title="{{ $seat['weekdays'] }}">Asiento {{ $seat['label'] }} <span class="font-semibold text-[#8C1D2B]">· {{ $seat['weekdays'] }}</span></span>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 lg:flex-col lg:items-end">
                                    @if ($g->is_active)
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-700">Activo</span>
                                    @else
                                        <span class="rounded-full bg-slate-200 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-600">Pausado</span>
                                    @endif
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" class="planta-edit-toggle rounded-lg bg-white px-3 py-1.5 text-xs font-bold text-[#8C1D2B] ring-1 ring-[#8C1D2B]/30 hover:bg-[#8C1D2B]/5" data-target="planta-edit-{{ $i }}">Editar</button>
                                        <form method="POST" action="{{ route('admin.planta.destroy-many') }}" data-confirm-delete="Vas a BORRAR {{ $g->ids->count() > 1 ? $g->ids->count().' asientos de planta' : 'este asiento de planta' }}. Ya no se asignará{{ $g->ids->count() > 1 ? 'n' : '' }} solo en los próximos viajes.">
                                            @csrf
                                            @method('DELETE')
                                            @foreach ($g->ids as $id)
                                                <input type="hidden" name="ids[]" value="{{ $id }}">
                                            @endforeach
                                            <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50">Borrar</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div id="planta-edit-{{ $i }}" class="mt-4 hidden border-t border-black/5 pt-4">
                                <form method="POST" action="{{ route('admin.planta.update-many') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                                    @csrf
                                    @method('PUT')
                                    @foreach ($g->ids as $id)
                                        <input type="hidden" name="ids[]" value="{{ $id }}">
                                    @endforeach
                                    <div>
                                        <label class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Nombre</label>
                                        <x-text-input name="customer_name" type="text" required class="mt-1 block w-full" value="{{ $g->customer_name }}" />
                                    </div>
                                    <div>
                                        <label class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Teléfono</label>
                                        <x-text-input name="customer_phone" type="text" required class="mt-1 block w-full" value="{{ $g->customer_phone }}" />
                                    </div>
                                    <div>
                                        <label class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Correo</label>
                                        <x-text-input name="customer_email" type="email" class="mt-1 block w-full" value="{{ $g->customer_email }}" />
                                    </div>
                                    <div>
                                        <label class="text-[11px] font-bold uppercase tracking-wider text-[#2B1113]/60">Categoría</label>
                                        <select name="trip_type" class="mt-1 w-full rounded-xl border border-black/10 bg-white px-3 py-2.5 text-sm font-bold text-[#2B1113]">
                                            @foreach ($tripTypeLabels as $type => $label)
                                                <option value="{{ $type }}" {{ $g->trip_type === $type ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <label class="flex items-center gap-2 text-sm font-semibold text-[#2B1113]">
                                        <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded text-[#8C1D2B] focus:ring-[#8C1D2B]" {{ $g->is_active ? 'checked' : '' }}>
                                        Activo (se asigna en los próximos viajes)
                                    </label>
                                    <div class="sm:col-span-2 lg:col-span-4">
                                        <label class="flex items-center gap-1.5 text-xs font-semibold text-[#2B1113]">
                                            <input type="checkbox" name="update_weekdays" value="1" class="planta-update-weekdays-toggle h-3.5 w-3.5 rounded text-[#8C1D2B] focus:ring-[#8C1D2B]" data-target="planta-weekdays-{{ $i }}">
                                            Cambiar los días de TODOS los asientos de este cliente (si no lo marcas, cada asiento conserva los suyos)
                                        </label>
                                        <div id="planta-weekdays-{{ $i }}" class="mt-2 hidden flex-wrap gap-1.5">
                                            @foreach (['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'] as $wi => $wlabel)
                                                <label class="flex cursor-pointer items-center gap-1 rounded-lg border border-black/10 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#2B1113] has-[:checked]:border-[#8C1D2B] has-[:checked]:bg-[#8C1D2B]/5">
                                                    <input type="checkbox" name="weekdays[]" value="{{ $wi }}" class="h-3.5 w-3.5 rounded text-[#8C1D2B] focus:ring-[#8C1D2B]">
                                                    {{ $wlabel }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
                                        <x-primary-button type="submit" class="justify-center">Guardar cambios</x-primary-button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <script>
        const PLANTA_SEATS_BY_UNIT = {!! json_encode($busUnits->mapWithKeys(fn ($unit) => [
            $unit->id => $unit->seats->filter(fn ($s) => $s->kind === 'seat' && $s->type !== 'disabled')->sortBy('label', SORT_NATURAL)->values()->map(fn ($s) => ['id' => $s->id, 'label' => $s->label]),
        ])) !!};

        const plantaBusUnitSelect = document.getElementById('planta-bus-unit');
        const plantaSeatSelect = document.getElementById('planta-seat');

        function refreshPlantaSeats() {
            const seats = PLANTA_SEATS_BY_UNIT[plantaBusUnitSelect.value] || [];
            plantaSeatSelect.innerHTML = seats.length
                ? seats.map((s) => `<option value="${s.id}">${s.label}</option>`).join('')
                : '<option value="" selected>Sin asientos disponibles</option>';
        }

        plantaBusUnitSelect?.addEventListener('change', refreshPlantaSeats);
        if (plantaBusUnitSelect?.value) refreshPlantaSeats();

        document.querySelectorAll('.planta-edit-toggle').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById(btn.getAttribute('data-target'))?.classList.toggle('hidden');
            });
        });

        document.querySelectorAll('.planta-update-weekdays-toggle').forEach((checkbox) => {
            checkbox.addEventListener('change', () => {
                document.getElementById(checkbox.getAttribute('data-target'))?.classList.toggle('hidden', ! checkbox.checked);
            });
        });
    </script>
</x-admin-layout>
