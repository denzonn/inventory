@extends('layouts.guest', ['title' => 'Lupa Password'])

@section('content')
    <h2 class="mb-2 text-2xl font-semibold">Lupa Password</h2>
    <p class="mb-6 text-sm text-slate-500">Masukkan email Anda, kami kirimkan link untuk membuat password baru.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-input name="email" label="Email" type="email" required autofocus />
        <button class="w-full rounded-md bg-primary px-4 py-2 font-medium text-white hover:bg-primary-dark">Kirim Link Reset</button>
    </form>
    <a href="{{ route('login') }}" class="mt-4 block text-center text-sm text-primary hover:underline">Kembali ke halaman masuk</a>
@endsection
