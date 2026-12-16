@extends('layouts.guest', ['title' => 'Reset Password'])

@section('content')
    <h2 class="mb-6 text-2xl font-semibold">Buat Password Baru</h2>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-input name="email" label="Email" type="email" :value="$email" required />
        <x-input name="password" label="Password Baru" type="password" required autocomplete="new-password" />
        <x-input name="password_confirmation" label="Ulangi Password" type="password" required autocomplete="new-password" />
        <button class="w-full rounded-md bg-primary px-4 py-2 font-medium text-white hover:bg-primary-dark">Simpan Password</button>
    </form>
@endsection
