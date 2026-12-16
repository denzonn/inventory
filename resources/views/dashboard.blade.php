@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
    <div class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <p class="text-slate-600">Selamat datang, <span class="font-medium">{{ auth()->user()->name }}</span>.</p>
        <p class="mt-1 text-sm text-slate-500">KPI dan grafik dashboard dibuat di Fase 6.</p>
    </div>
@endsection
