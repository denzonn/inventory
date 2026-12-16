@extends('layouts.guest', ['title' => 'Reset Password'])

@section('content')
    <div class="flex flex-col gap-1.5">
        <h2 class="font-headline text-headline-lg text-on-surface">Buat Password Baru</h2>
        <p class="font-body text-body-sm text-on-surface-variant">Masukkan password baru untuk akun Anda.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-input name="email" label="Email" type="email" :value="$email" required />
        <x-input name="password" label="Password Baru" type="password" required autocomplete="new-password" />
        <x-input name="password_confirmation" label="Ulangi Password" type="password" required autocomplete="new-password" />
        <button type="submit" class="w-full mt-2 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded bg-primary text-on-primary shadow-subtle hover:opacity-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary transition-colors duration-state-change">
            <span class="font-label text-label-lg">Simpan Password</span>
        </button>
    </form>
@endsection
