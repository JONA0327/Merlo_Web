<x-admin-layout :active="'guias'" :title="'Nueva guía'">
    <div class="mb-8 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="font-[Poppins] text-2xl font-bold text-[#2B1113]">Nueva guía</h2>
            <p class="mt-1 text-sm text-[#2B1113]/60">Un solo lugar para crear viajes: define ruta, unidad y fechas, y decide si la guía se publica en la web para venta al público.</p>
        </div>
        <a href="{{ route('admin.guias.index') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700">Volver</a>
    </div>

    @if (session('error'))
        <div class="mb-6 max-w-xl rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>
    @endif

    <section class="max-w-xl rounded-3xl bg-white p-6 ring-1 ring-black/5 shadow-sm">
        <form method="POST" action="{{ route('admin.guias.store') }}" enctype="multipart/form-data" class="space-y-4"
              x-data="{
                  mode: '{{ old('schedule_mode', 'date') === 'weekday' ? 'weekday' : 'date' }}',
                  publish: {{ old('publish', '1') ? 'true' : 'false' }},
                  to: @js(old('to', '')),
                  legends: @js(array_keys($recurringLegends)),
                  get inherited() { return this.mode === 'date' && this.legends.includes(this.to); },
              }">
            @csrf

            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-[#8C1D2B]/20 bg-[#8C1D2B]/5 p-4">
                <input type="checkbox" name="publish" value="1" x-model="publish" class="mt-0.5 h-5 w-5 rounded text-[#8C1D2B] focus:ring-[#8C1D2B]">
                <span>
                    <span class="block text-sm font-bold text-[#2B1113]">Publicar en la web</span>
                    <span class="block text-xs text-[#2B1113]/60">La guía queda activa y los clientes pueden comprar sus boletos en el sitio. Si la apagas, es una guía interna solo para apartar asientos.</span>
                </span>
            </label>

            <div>
                <label for="from" class="mb-1.5 block text-sm font-semibold text-[#2B1113]">Origen</label>
                <select id="from" name="from" required class="w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-4 py-3 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                    <option value="" disabled {{ old('from') ? '' : 'selected' }}>Selecciona el origen</option>
                    @foreach ($destinations as $dest)
                        <option value="{{ $dest->name }}" {{ old('from') === $dest->name ? 'selected' : '' }}>{{ $dest->name }}</option>
                    @endforeach
                </select>
                @error('from') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="to" class="mb-1.5 block text-sm font-semibold text-[#2B1113]">Destino</label>
                <select id="to" name="to" required x-model="to" class="w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-4 py-3 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                    <option value="" disabled {{ old('to') ? '' : 'selected' }}>Selecciona el destino</option>
                    @foreach ($destinations as $dest)
                        <option value="{{ $dest->name }}" {{ old('to') === $dest->name ? 'selected' : '' }}>{{ $dest->name }}</option>
                    @endforeach
                </select>
                @error('to') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="bus_unit_id" class="mb-1.5 block text-sm font-semibold text-[#2B1113]">Plantilla (unidad / mapa de asientos)</label>
                <select id="bus_unit_id" name="bus_unit_id" class="w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-4 py-3 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none" required>
                    <option value="">Selecciona una unidad</option>
                    @foreach ($busUnits as $unit)
                        <option value="{{ $unit->id }}" {{ old('bus_unit_id') == $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-[#2B1113]/50">Cuando se abra el viaje real, debe usar esta misma unidad para que los asientos se vinculen automáticamente.</p>
                @error('bus_unit_id') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
            </div>

            {{-- Fechas específicas o recurrente (todos los Lun, Mié…) --}}
            <div>
                <span class="mb-1.5 block text-sm font-semibold text-[#2B1113]">¿Cuándo?</span>
                <div class="grid grid-cols-2 gap-2 rounded-xl bg-[#2B1113]/5 p-1">
                    <label class="cursor-pointer rounded-lg px-3 py-2 text-center text-sm font-bold transition-colors" :class="mode === 'date' ? 'bg-white text-[#8C1D2B] shadow-sm' : 'text-[#2B1113]/60'">
                        <input type="radio" name="schedule_mode" value="date" x-model="mode" class="sr-only"> Fecha(s)
                    </label>
                    <label class="cursor-pointer rounded-lg px-3 py-2 text-center text-sm font-bold transition-colors" :class="mode === 'weekday' ? 'bg-white text-[#8C1D2B] shadow-sm' : 'text-[#2B1113]/60'">
                        <input type="radio" name="schedule_mode" value="weekday" x-model="mode" class="sr-only"> Recurrente
                    </label>
                </div>
            </div>

            <div x-show="mode === 'weekday'" x-cloak>
                <span class="mb-1.5 block text-sm font-semibold text-[#2B1113]">Días de la semana</span>
                <div class="flex flex-wrap gap-2">
                    @foreach (['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'] as $i => $dayName)
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-[#FFFBF6] px-3 py-2 text-sm font-semibold text-[#2B1113] ring-1 ring-black/10">
                            <input type="checkbox" name="recurring_weekdays[]" value="{{ $i }}" class="h-4 w-4 rounded text-[#8C1D2B] focus:ring-[#8C1D2B]" {{ in_array($i, old('recurring_weekdays', [])) ? 'checked' : '' }}>
                            {{ $dayName }}
                        </label>
                    @endforeach
                </div>
                <p class="mt-1.5 text-xs text-[#2B1113]/50">Solo aparece (y se puede apartar) esos días de la semana.</p>
                @error('recurring_weekdays') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="date_from" class="mb-1.5 block text-sm font-semibold text-[#2B1113]"><span x-text="publish ? 'Día del viaje' : 'Desde'"></span></label>
                    <input id="date_from" name="date_from" type="date" value="{{ old('date_from') }}" class="w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-4 py-3 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none" :required="mode !== 'weekday'">
                    @error('date_from') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    @error('day') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
                <div x-show="!publish">
                    <label for="date_to" class="mb-1.5 block text-sm font-semibold text-[#2B1113]">Hasta <span class="font-normal text-[#2B1113]/40">(opcional)</span></label>
                    <input id="date_to" name="date_to" type="date" value="{{ old('date_to') }}" :disabled="publish" class="w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-4 py-3 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                    @error('date_to') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
                <div x-show="publish && mode === 'date'" x-cloak>
                    <label for="return_date" class="mb-1.5 block text-sm font-semibold text-[#2B1113]">Fecha de regreso <span class="font-normal text-[#2B1113]/40">(opcional)</span></label>
                    <input id="return_date" name="return_date" type="date" value="{{ old('return_date') }}" :disabled="!publish || mode !== 'date'" class="w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-4 py-3 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                    @error('return_date') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="-mt-2 text-xs text-[#2B1113]/50" x-show="mode === 'date' && !publish">Si solo eliges "Desde", la guía es de ese mismo día.</p>
            <p class="-mt-2 text-xs text-[#2B1113]/50" x-show="mode === 'weekday' && !publish" x-cloak>Sin "Desde" empieza hoy; sin "Hasta" se mantiene corriendo semana tras semana.</p>
            <p class="-mt-2 text-xs text-[#2B1113]/50" x-show="publish" x-cloak>Una guía publicada es de un solo día (o recurrente por días de la semana); para varios días crea una recurrente.</p>

            {{-- ===== Datos de publicación (antes "Agregar viaje") ===== --}}
            <div x-show="publish" x-cloak class="space-y-4 rounded-2xl border border-black/5 bg-[#FFFBF6] p-4">
                <p class="font-[Poppins] text-sm font-bold text-[#2B1113]">Datos para la venta en la web</p>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#2B1113]">Horario de salida</label>
                    <x-time-select name="departure_time" />
                    @error('departure_time_hour') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    @error('departure_time_minute') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <p class="mb-1.5 text-sm font-semibold text-[#2B1113]">Mensaje de abordaje</p>
                    <p x-show="inherited" x-cloak class="rounded-xl border border-emerald-600/20 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">Este destino ya tiene su mensaje de abordaje en la guía recurrente; se usará el mismo.</p>
                    <div x-show="!inherited" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="boarding_outbound_legend" class="mb-1 block text-xs font-semibold text-[#2B1113]/70">Ida</label>
                            <input id="boarding_outbound_legend" name="boarding_outbound_legend" type="text" maxlength="500" value="{{ old('boarding_outbound_legend') }}" :required="publish && !inherited" :disabled="!publish || inherited" placeholder="Ej. Preséntate a las 08:00 en la terminal." class="w-full rounded-xl border border-black/10 bg-white px-4 py-3 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                            @error('boarding_outbound_legend') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="boarding_return_legend" class="mb-1 block text-xs font-semibold text-[#2B1113]/70">Regreso</label>
                            <input id="boarding_return_legend" name="boarding_return_legend" type="text" maxlength="500" value="{{ old('boarding_return_legend') }}" :required="publish && !inherited" :disabled="!publish || inherited" placeholder="Ej. Regreso a las 15:30 desde la misma terminal." class="w-full rounded-xl border border-black/10 bg-white px-4 py-3 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                            @error('boarding_return_legend') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="color" class="mb-1 block text-xs font-semibold text-[#2B1113]/70">Color en Guías (opcional)</label>
                        <select id="color" name="color" :disabled="!publish" class="w-full rounded-xl border border-black/10 bg-white px-4 py-3 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">
                            <option value="">Sin color</option>
                            @foreach (\App\Models\LandingRoute::COLORS as $key => $label)
                                <option value="{{ $key }}" @selected(old('color') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="flex cursor-pointer items-end gap-2 pb-3 text-sm font-semibold text-[#2B1113]">
                        <input type="checkbox" name="featured" value="1" :disabled="!publish" @checked(old('featured')) class="h-4 w-4 rounded text-[#8C1D2B] focus:ring-[#8C1D2B]">
                        Destacar en "Rutas populares"
                    </label>
                </div>

                <div>
                    <label for="image" class="mb-1 block text-xs font-semibold text-[#2B1113]/70">Imagen para la landing (opcional)</label>
                    <input id="image" name="image" type="file" accept="image/*" :disabled="!publish" class="block w-full text-sm text-[#2B1113] file:mr-3 file:rounded-lg file:border-0 file:bg-[#8C1D2B] file:px-3 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-[#6F1622]">
                    @error('image') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>

                <p class="text-xs text-[#2B1113]/60">El <strong>precio del boleto</strong> se configura en <a href="{{ route('admin.precios.index') }}" class="font-bold text-[#8C1D2B] hover:underline">Precios de boleto</a> después de crear la guía.</p>
            </div>

            <div x-show="!publish">
                <label for="notes" class="mb-1.5 block text-sm font-semibold text-[#2B1113]">Notas (opcional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="1000" :disabled="publish" class="w-full rounded-xl border border-black/10 bg-[#FFFBF6] px-4 py-3 text-sm text-[#2B1113] focus:border-[#8C1D2B] focus:ring-2 focus:ring-[#8C1D2B]/20 outline-none">{{ old('notes') }}</textarea>
            </div>

            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#8C1D2B] px-5 py-3 text-sm font-bold text-white shadow-lg shadow-[#8C1D2B]/20 hover:bg-[#6F1622] transition-colors">
                <span x-text="publish ? 'Crear y publicar guía' : 'Crear guía interna'"></span>
            </button>
        </form>
    </section>
</x-admin-layout>
