@php
    $nav = $activeNav ?? 'home';
    $monthParams = array_filter([
        'year' => $year ?? null,
        'month' => $month ?? null,
    ]);
    $qs = http_build_query($monthParams);
    $suffix = $qs !== '' ? '?'.$qs : '';
@endphp

<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-card/95 backdrop-blur" style="padding-bottom: env(safe-area-inset-bottom, 0px)" aria-label="Menú principal">
    <div class="mx-auto flex max-w-md items-stretch justify-around px-2 pt-2 pb-2">
        <a href="{{ route('home').$suffix }}" class="flex flex-1 flex-col items-center gap-1 py-1 text-[11px] {{ $nav === 'home' ? 'text-brand' : 'text-muted' }}" @if ($nav === 'home') aria-current="page" @endif>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5z"/>
            </svg>
            <span class="font-medium">Inicio</span>
        </a>
        <a href="{{ route('expenses', array_merge($monthParams, ['tab' => 'categorias'])) }}" class="flex flex-1 flex-col items-center gap-1 py-1 text-[11px] {{ $nav === 'expenses' ? 'text-brand' : 'text-muted' }}" @if ($nav === 'expenses') aria-current="page" @endif>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8M8 12h8M8 17h5M5 4h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1z"/>
            </svg>
            <span class="font-medium">Mis gastos</span>
        </a>
        <a href="{{ route('history').$suffix }}" class="flex flex-1 flex-col items-center gap-1 py-1 text-[11px] {{ $nav === 'history' ? 'text-brand' : 'text-muted' }}" @if ($nav === 'history') aria-current="page" @endif>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l2.5 2.5M3.05 11a9 9 0 1 1 .5 4M3 4v5h5"/>
            </svg>
            <span class="font-medium">Historial</span>
        </a>
        <a href="{{ route('more').$suffix }}" class="flex flex-1 flex-col items-center gap-1 py-1 text-[11px] {{ $nav === 'more' ? 'text-brand' : 'text-muted' }}" @if ($nav === 'more') aria-current="page" @endif>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
            </svg>
            <span class="font-medium">Más</span>
        </a>
    </div>
</nav>
