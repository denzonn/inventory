@extends('layouts.guest', ['title' => 'Lupa Password'])

@section('content')
    <div class="flex flex-col gap-1.5">
        <h2 class="font-headline text-headline-lg text-on-surface">Lupa Password</h2>
        <p class="font-body text-body-sm text-on-surface-variant">Masukkan email Anda, kami kirimkan link untuk membuat password baru.</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf
        <x-input name="email" label="Email" type="email" required autofocus placeholder="nama@perusahaan.co.id" />
        <button type="submit" class="w-full mt-2 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded bg-primary text-on-primary shadow-subtle hover:opacity-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary transition-colors duration-state-change">
            <span class="font-label text-label-lg">Kirim Link Reset</span>
        </button>
        <a href="{{ route('login') }}" class="font-label text-label-md text-primary hover:underline text-center">Kembali ke halaman masuk</a>
    </form>
@endsection
