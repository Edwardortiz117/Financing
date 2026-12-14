@extends('layouts.mobile')

@section('title', 'Iniciar sesión')
@section('guest', '1')

@section('content')
    <div class="flex min-h-screen flex-col justify-center px-5 py-10">
        <header class="mb-8 flex flex-col items-center gap-3 text-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand text-2xl font-semibold text-white shadow-sm">F</div>
            <div>
                <h1 class="text-2xl font-semibold text-ink">Financing</h1>
                <p class="mt-1 text-sm text-muted">Inicia sesión para ver tu presupuesto</p>
            </div>
        </header>

        @isset($throttleMessage)
            <div class="mb-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-bad" role="alert">{{ $throttleMessage }}</div>
        @endisset

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4 rounded-[22px] bg-card p-5 shadow-sm ring-1 ring-border" novalidate>
            @csrf
            <div>
                <label for="email" class="mb-1 block text-xs text-muted">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email" maxlength="255"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="w-full rounded-xl border bg-surface px-3 py-3 text-base outline-none focus:border-brand @error('email') border-bad @else border-border @enderror">
                @error('email')
                    <p id="email-error" class="mt-1 text-xs text-bad">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-xs text-muted">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" maxlength="255"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    class="w-full rounded-xl border bg-surface px-3 py-3 text-base outline-none focus:border-brand @error('password') border-bad @else border-border @enderror">
                @error('password')
                    <p id="password-error" class="mt-1 text-xs text-bad">{{ $message }}</p>
                @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-ink">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-border" @checked(old('remember'))>
                Recordarme en este dispositivo
            </label>
            <button type="submit" class="w-full rounded-xl bg-brand py-3 text-sm font-semibold text-white hover:bg-brand-dark">Iniciar sesión</button>
        </form>
    </div>
@endsection
