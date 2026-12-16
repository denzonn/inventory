@extends('layouts.guest', ['title' => 'Masuk'])

@section('content')
    <h2 class="mb-6 text-2xl font-semibold">Masuk</h2>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-input name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-input name="password" label="Password" type="password" required autocomplete="current-password" />

        <div class="mb-6 flex items-center justify-between text-sm">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="remember" class="rounded border-slate-300"> Ingat saya
            </label>
            <a href="{{ route('password.request') }}" class="text-primary hover:underline">Lupa password?</a>
        </div>

        <button class="w-full rounded-md bg-primary px-4 py-2 font-medium text-white hover:bg-primary-dark">Masuk</button>
    </form>
@endsection
