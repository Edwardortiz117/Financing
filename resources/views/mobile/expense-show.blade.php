@extends('layouts.mobile')

@section('title', 'Detalle de gasto')

@section('content')
    @php
        $sub = $transaction->subcategory;
        $cat = $sub?->category;
        $invoiceUrl = $transaction->invoiceUrl();
        $isPdf = $transaction->invoiceIsPdf();
    @endphp
    <div class="px-4 pt-5 pb-24">
        <header class="mb-5 flex items-center gap-3">
            <a href="{{ route('expenses', ['year' => $year, 'month' => $month, 'tab' => 'facturas']) }}" class="flex h-10 w-10 items-center justify-center rounded-xl border border-border bg-card text-ink shadow-sm" aria-label="Volver a mis gastos">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m15 19-7-7 7-7"/></svg>
            </a>
            <h1 class="text-2xl font-semibold text-ink">Detalle de gasto</h1>
        </header>

        <section class="rounded-[22px] bg-card p-5 shadow-sm ring-1 ring-border">
            <p class="text-sm text-muted">Monto</p>
            <p class="mt-1 text-3xl font-semibold tabular-nums text-ink">$ {{ number_format((float) $transaction->amount, 0, ',', '.') }}</p>

            <dl class="mt-5 space-y-3 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-muted">Fecha</dt>
                    <dd class="font-medium text-ink">{{ $transaction->occurred_on->format('d/m/Y') }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-muted">Categoría</dt>
                    <dd class="flex items-center gap-2 font-medium text-ink">
                        @if ($cat)
                            <span class="inline-block h-2.5 w-2.5 rounded-sm" style="background-color: {{ $cat->color }}"></span>
                        @endif
                        {{ $cat?->name ?? 'Sin categoría' }}
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-muted">Subcategoría</dt>
                    <dd class="font-medium text-ink">{{ $sub?->name ?? 'Sin subcategoría' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Descripción</dt>
                    <dd class="mt-1 break-words text-ink">{{ $transaction->note ?: 'Sin descripción' }}</dd>
                </div>
            </dl>
        </section>

        <section class="mt-4 rounded-[22px] bg-card p-5 shadow-sm ring-1 ring-border">
            <h2 class="mb-3 text-sm font-semibold text-ink">Factura</h2>
            @if ($invoiceUrl)
                @if ($isPdf)
                    <iframe src="{{ $invoiceUrl }}" title="Factura PDF" class="h-80 w-full rounded-xl border border-border bg-white"></iframe>
                @else
                    <img src="{{ $invoiceUrl }}" alt="Factura del gasto" class="mx-auto max-h-80 w-auto max-w-full rounded-xl object-contain">
                @endif
                <a href="{{ $invoiceUrl }}" target="_blank" rel="noopener" class="mt-3 inline-block text-sm text-brand underline">Abrir factura</a>
            @else
                <p class="text-sm text-muted">Este gasto no tiene factura adjunta.</p>
            @endif
        </section>

        <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" class="mt-4" data-confirm="¿Eliminar este gasto? Esta acción no se puede deshacer.">
            @csrf
            @method('DELETE')
            <button type="submit" class="w-full rounded-xl border border-bad bg-card py-3 text-sm font-semibold text-bad">Eliminar gasto</button>
        </form>
    </div>
@endsection
