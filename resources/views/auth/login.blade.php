@extends('layouts.guest', ['title' => 'Masuk'])

@section('content')
    <div class="flex flex-col gap-1.5">
        <h2 class="font-headline text-headline-lg text-on-surface">Masuk</h2>
        <p class="font-body text-body-sm text-on-surface-variant">
            Masukkan kredensial akun Anda untuk mengakses dashboard {{ config('app.name') }}.
        </p>
    </div>

    <form id="login-form" action="{{ route('login') }}" method="post" class="flex flex-col gap-4">
        @csrf
        <x-input name="email" label="Email" type="email" required autofocus autocomplete="email" placeholder="nama@perusahaan.co.id" />
        <x-input name="password" label="Password" type="password" required autocomplete="current-password" placeholder="Masukkan password" />

        <div class="flex items-center justify-between gap-2 pt-0.5">
            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                <input type="checkbox" name="remember" class="w-4 h-4 rounded-sm border-outline text-primary focus:ring-primary">
                <span class="font-body text-body-sm text-on-surface-variant">Ingat saya</span>
            </label>
            <a href="{{ route('password.request') }}" class="font-label text-label-md text-primary hover:underline">Lupa password?</a>
        </div>

        <button type="submit" class="w-full mt-2 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded bg-primary text-on-primary shadow-subtle hover:opacity-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary transition-colors duration-state-change">
            <span class="font-label text-label-lg">Masuk</span>
        </button>
    </form>
@endsection
