@props(['items' => [], 'primary' => [], 'active' => null])

{{--
    Barra inferior para móvil, estilo app nativa: los accesos principales a la vista
    y un botón "Más" que abre una hoja con todo lo demás (más perfil y cerrar sesión).
    items: [['key','label','url','icon' (svg crudo), 'sheet' (etiqueta larga, opcional)]]
    primary: keys que van en la barra, en ese orden.
--}}
@php
    $byKey = collect($items)->keyBy('key');
    $tabs = collect($primary)->map(fn ($k) => $byKey->get($k))->filter()->values();
    $rest = $byKey->except($primary)->values();
    $moreActive = $rest->contains(fn ($i) => $i['key'] === $active);
    $cols = $tabs->count() + 1;
@endphp

<div x-data="{ more: false }" @keydown.escape.window="more = false" class="lg:hidden print:hidden">
    {{-- Hoja "Más" --}}
    <div x-show="more" x-cloak class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="Más opciones">
        <div x-show="more" x-transition.opacity.duration.200ms @click="more = false" class="absolute inset-0 bg-[#2B1113]/50"></div>
        <div x-show="more"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
             class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-3xl bg-white px-4 pb-6 pt-3 shadow-2xl">
            <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-black/10"></div>
            <p class="px-2 pb-2 text-xs font-bold uppercase tracking-wider text-[#2B1113]/50">Más opciones</p>

            @if ($rest->isNotEmpty())
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($rest as $item)
                        <a href="{{ $item['url'] }}" class="flex flex-col items-center gap-1.5 rounded-2xl px-2 py-3 text-center transition-colors {{ $active === $item['key'] ? 'bg-[#8C1D2B] text-white' : 'bg-[#FFFBF6] text-[#2B1113] active:bg-[#8C1D2B]/10' }}">
                            <span class="{{ $active === $item['key'] ? 'text-[#F5B301]' : 'text-[#8C1D2B]' }}">{!! $item['icon'] !!}</span>
                            <span class="text-[11px] font-bold leading-tight">{{ $item['sheet'] ?? $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="mt-4 space-y-1 border-t border-black/5 pt-3">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold text-[#2B1113] active:bg-black/5">
                    <svg class="h-5 w-5 text-[#2B1113]/50" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 8a3 3 0 100-6 3 3 0 000 6zM3.465 14.493a1.23 1.23 0 00.41 1.412A9.957 9.957 0 0010 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 00-13.074.003z"/></svg>
                    Mi perfil · {{ auth()->user()->name }}
                </a>
                <a href="{{ url('/') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold text-[#2B1113] active:bg-black/5">
                    <svg class="h-5 w-5 text-[#2B1113]/50" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9.293 2.293a1 1 0 011.414 0l7 7A1 1 0 0117 11h-1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-3a1 1 0 00-1-1H9a1 1 0 00-1 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1v-6H3a1 1 0 01-.707-1.707l7-7z" clip-rule="evenodd"/></svg>
                    Volver al sitio
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left text-sm font-semibold text-red-600 active:bg-red-50">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 4.25A2.25 2.25 0 015.25 2h5.5A2.25 2.25 0 0113 4.25v2a.75.75 0 01-1.5 0v-2a.75.75 0 00-.75-.75h-5.5a.75.75 0 00-.75.75v11.5c0 .414.336.75.75.75h5.5a.75.75 0 00.75-.75v-2a.75.75 0 011.5 0v2A2.25 2.25 0 0110.75 18h-5.5A2.25 2.25 0 013 15.75V4.25z" clip-rule="evenodd"/><path fill-rule="evenodd" d="M6 10a.75.75 0 01.75-.75h9.546l-1.048-.943a.75.75 0 111.004-1.114l2.5 2.25a.75.75 0 010 1.114l-2.5 2.25a.75.75 0 11-1.004-1.114l1.048-.943H6.75A.75.75 0 016 10z" clip-rule="evenodd"/></svg>
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Barra fija --}}
    <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-black/5 bg-white/95 backdrop-blur" style="padding-bottom: env(safe-area-inset-bottom)" aria-label="Navegación principal">
        <ul class="grid" style="grid-template-columns: repeat({{ $cols }}, minmax(0, 1fr))">
            @foreach ($tabs as $tab)
                @php $on = $active === $tab['key']; @endphp
                <li>
                    <a href="{{ $tab['url'] }}" @if ($on) aria-current="page" @endif class="relative flex flex-col items-center gap-0.5 px-1 pb-1.5 pt-2 text-[10px] font-bold transition-colors {{ $on ? 'text-[#8C1D2B]' : 'text-[#2B1113]/50 active:text-[#8C1D2B]' }}">
                        @if ($on)<span class="absolute inset-x-6 top-0 h-0.5 rounded-b bg-[#F5B301]"></span>@endif
                        <span class="flex h-7 w-12 items-center justify-center rounded-full transition-colors {{ $on ? 'bg-[#8C1D2B]/10' : '' }}">{!! $tab['icon'] !!}</span>
                        {{ $tab['label'] }}
                    </a>
                </li>
            @endforeach
            <li>
                <button type="button" @click="more = true" aria-haspopup="dialog" class="relative flex w-full flex-col items-center gap-0.5 px-1 pb-1.5 pt-2 text-[10px] font-bold transition-colors {{ $moreActive ? 'text-[#8C1D2B]' : 'text-[#2B1113]/50 active:text-[#8C1D2B]' }}">
                    @if ($moreActive)<span class="absolute inset-x-6 top-0 h-0.5 rounded-b bg-[#F5B301]"></span>@endif
                    <span class="flex h-7 w-12 items-center justify-center rounded-full transition-colors {{ $moreActive ? 'bg-[#8C1D2B]/10' : '' }}">
                        <svg class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 10a1.5 1.5 0 113 0 1.5 1.5 0 01-3 0zM8.5 10a1.5 1.5 0 113 0 1.5 1.5 0 01-3 0zM15.5 8.5a1.5 1.5 0 100 3 1.5 1.5 0 000-3z"/></svg>
                    </span>
                    Más
                </button>
            </li>
        </ul>
    </nav>
</div>
