@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
    <div class="flex flex-col gap-1">
        <h1 class="font-headline text-headline-lg text-on-surface">Dashboard</h1>
        <p class="font-body text-body-sm text-on-surface-variant">Selamat datang, {{ auth()->user()->name }}. KPI dan grafik dibuat di Fase 6.</p>
    </div>
@endsection
