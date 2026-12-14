@extends('layouts.mobile')

@section('title', 'Historial')

@section('content')
    @php
        $fmt = fn (float $v) => '$ '.number_format($v, 0, ',', '.');
        $monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    @endphp
    <div class="px-4 pt-5 pb-24">
        <header class="mb-5">
            <h1 class="text-2xl font-semibold text-ink">Historial</h1>
            <p class="mt-1 text-sm text-muted">Presupuesto y gasto real por mes</p>
        </header>

        @if ($months->isEmpty())
            <p class="rounded-2xl bg-card px-4 py-6 text-center text-sm text-muted shadow-sm ring-1 ring-border">Aún no hay meses registrados.</p>
        @else
            <ul class="space-y-3">
                @foreach ($months as $m)
                    <li>
                        <a href="{{ route('home', ['year' => $m['year'], 'month' => $m['month']]) }}" class="block rounded-[22px] bg-card p-4 shadow-sm ring-1 ring-border" data-history-month="{{ $m['label'] }}">
                            <div class="flex items-center justify-between">
                                <h2 class="font-semibold text-ink">{{ $monthNames[$m['month'] - 1] }} {{ $m['year'] }}</h2>
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $m['surplus'] < 0 ? 'bg-red-50 text-bad' : 'bg-brand/10 text-brand-dark' }}">Ahorro {{ $m['savings_pct'] }}%</span>
                            </div>
                            <dl class="mt-3 grid grid-cols-3 gap-2 text-xs">
                                <div class="rounded-xl bg-surface p-2">
                                    <dt class="text-muted">Presupuesto</dt>
                                    <dd class="mt-0.5 font-semibold tabular-nums text-ink">{{ $fmt($m['planned']) }}</dd>
                                </div>
                                <div class="rounded-xl bg-surface p-2">
                                    <dt class="text-muted">Gasto real</dt>
                                    <dd class="mt-0.5 font-semibold tabular-nums text-ink">{{ $fmt($m['actual']) }}</dd>
                                </div>
                                <div class="rounded-xl bg-surface p-2">
                                    <dt class="text-muted">Superávit</dt>
                                    <dd class="mt-0.5 font-semibold tabular-nums {{ $m['surplus'] < 0 ? 'text-bad' : 'text-ink' }}">{{ $fmt($m['surplus']) }}</dd>
                                </div>
                            </dl>
                            <p class="mt-2 text-xs text-muted">Ingreso: {{ $fmt($m['income']) }}</p>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
