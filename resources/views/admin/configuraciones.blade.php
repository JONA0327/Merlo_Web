<x-admin-layout active="configuraciones" title="Configuraciones">
    <div class="mb-6">
        <h2 class="font-[Poppins] text-2xl font-bold text-[#2B1113]">Configuraciones</h2>
        <p class="mt-1 text-sm text-[#2B1113]/60">Estos datos se usan en el sitio público: el formulario de cotización por WhatsApp y los íconos de redes sociales del pie de página.</p>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="max-w-lg rounded-2xl bg-white p-6 sm:p-8 ring-1 ring-black/5 shadow-sm">
        <form method="POST" action="{{ route('admin.configuraciones.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <x-input-label for="whatsapp_number" value="Número de WhatsApp" />
                <x-text-input id="whatsapp_number" name="whatsapp_number" type="text" class="block mt-1.5 w-full" placeholder="5215512345678" value="{{ old('whatsapp_number', $setting->whatsapp_number) }}" />
                <p class="mt-1.5 text-xs text-[#2B1113]/50">Con código de país, solo números (ej. 52 para México + el número a 10 dígitos). Aquí llegan las cotizaciones del sitio.</p>
                <x-input-error :messages="$errors->get('whatsapp_number')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="facebook_url" value="Link de Facebook" />
                <x-text-input id="facebook_url" name="facebook_url" type="url" class="block mt-1.5 w-full" placeholder="https://facebook.com/merlotransportes" value="{{ old('facebook_url', $setting->facebook_url) }}" />
                <x-input-error :messages="$errors->get('facebook_url')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="instagram_url" value="Link de Instagram" />
                <x-text-input id="instagram_url" name="instagram_url" type="url" class="block mt-1.5 w-full" placeholder="https://instagram.com/merlotransportes" value="{{ old('instagram_url', $setting->instagram_url) }}" />
                <x-input-error :messages="$errors->get('instagram_url')" class="mt-2" />
            </div>

            <div class="border-t border-black/5 pt-5">
                <x-input-label for="return_resale_validity_hours" value="Vigencia de reventa de regreso (horas)" />
                <x-text-input id="return_resale_validity_hours" name="return_resale_validity_hours" type="number" min="1" max="720" class="block mt-1.5 w-full" value="{{ old('return_resale_validity_hours', $setting->return_resale_validity_hours) }}" />
                <p class="mt-1.5 text-xs text-[#2B1113]/50">Cuando un admin libera el regreso no usado de un boleto redondo, este es el tiempo (en horas) que ese asiento queda disponible para venderse a otro cliente antes de expirar.</p>
                <x-input-error :messages="$errors->get('return_resale_validity_hours')" class="mt-2" />
            </div>

            <div class="border-t border-black/5 pt-5 space-y-4">
                <label class="flex items-center justify-between gap-4 cursor-pointer">
                    <span class="text-sm font-semibold text-[#2B1113]">Envío automático de boletos</span>
                    <input type="hidden" name="scheduled_send_enabled" value="0">
                    <input type="checkbox" name="scheduled_send_enabled" value="1" class="peer sr-only" @checked(old('scheduled_send_enabled', $setting->scheduled_send_enabled))>
                    <span class="relative h-6 w-11 shrink-0 rounded-full bg-gray-300 transition peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-300 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                </label>
                <div>
                    <x-input-label for="scheduled_send_time" value="Hora de envío" />
                    <x-text-input id="scheduled_send_time" name="scheduled_send_time" type="time" class="block mt-1.5 w-full" value="{{ old('scheduled_send_time', $setting->scheduledSendTime()) }}" />
                    <x-input-error :messages="$errors->get('scheduled_send_time')" class="mt-2" />
                </div>
                <p class="text-xs text-[#2B1113]/50">Encendido: los asientos sin pagar quedan pendientes y se envían a esta hora el día de su guía (el día anterior a la llegada del viaje). Los pagados se envían al momento de reservar. Apagado: todo se envía al momento de reservar, como antes.</p>
            </div>

            <div class="flex justify-end pt-2">
                <x-primary-button type="submit">
                    Guardar
                </x-primary-button>
            </div>
        </form>
    </div>
</x-admin-layout>
