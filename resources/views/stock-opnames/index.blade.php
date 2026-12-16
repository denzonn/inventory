@extends('layouts.app', ['title' => 'Stock Opname'])

{{-- Desain: public/html/inventra_stock_opname.html (list + modal "Buat Sesi Opname") --}}
@use('App\Enums\OpnameScope')
@use('App\Enums\OpnameStatus')

@section('content')
    @php
        $scopeChip = [
            'all' => 'bg-surface-container text-on-surface-variant',
            'category' => 'bg-primary-container text-on-primary-container',
            'location' => 'bg-secondary-container text-on-secondary-container',
        ];
        $signed = fn ($v, $fmt) => ($v > 0 ? '+' : ($v < 0 ? '-' : '')).$fmt(abs($v));
    @endphp

    <x-page-header title="Stock Opname" :breadcrumbs="['Persediaan' => null, 'Stock Opname' => null]">
        @can('opname.create')
            <button id="open-opname-modal" type="button" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16" aria-hidden="true">add</span>
                <span class="font-label text-label-md">Buat Sesi Opname</span>
            </button>
        @endcan
    </x-page-header>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        @foreach (['No. Opname', 'Gudang', 'Cakupan', 'Tanggal Mulai', 'Progres', 'Item Selisih', 'Nilai Selisih (Rp)', 'Status', 'Aksi'] as $th)
                            <th @class(['py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap', 'px-2.5' => $loop->first || $loop->last, 'px-2' => ! $loop->first && ! $loop->last, 'text-right' => in_array($th, ['Item Selisih', 'Nilai Selisih (Rp)', 'Aksi'])])>{{ $th }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($opnames as $opname)
                        @php
                            $pct = $opname->items_count ? (int) floor($opname->counted_count * 100 / $opname->items_count) : 0;
                            $value = (float) $opname->diff_value;
                            $tone = $value < 0 || $opname->diff_count && $value == 0 ? 'text-status-rejected' : ($value > 0 ? 'text-status-approved' : null);
                        @endphp
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-2.5 py-3 whitespace-nowrap">
                                <a href="{{ $opname->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $opname->number }}</a>
                            </td>
                            <td class="px-2 py-3 font-label text-label-md text-on-surface whitespace-nowrap">{{ $opname->warehouse->name }}</td>
                            <td class="px-2 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full {{ $scopeChip[$opname->scope->value] }}" title="{{ $opname->scopeLabel() }}">
                                    <span class="font-label text-label-sm">{{ \Illuminate\Support\Str::limit($opname->scopeLabel(), 22) }}</span>
                                </span>
                            </td>
                            <td class="px-2 py-3 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ ($opname->snapshot_at ?? $opname->created_at)->translatedFormat('d M Y') }}</td>
                            <td class="px-2 py-3 whitespace-nowrap">
                                <div class="flex flex-col gap-1 w-28">
                                    <div class="flex items-center justify-between">
                                        <span @class(['font-label text-label-sm tabular-nums', 'text-muted' => ! $opname->counted_count, 'text-on-surface' => $opname->counted_count])>{{ $opname->counted_count }} / {{ $opname->items_count }}</span>
                                        <span @class(['font-label text-label-sm tabular-nums', 'text-status-approved' => $pct === 100, 'text-muted' => $pct < 100])>{{ $pct }}%</span>
                                    </div>
                                    <div class="w-full h-1.5 rounded-full bg-surface-container overflow-hidden">
                                        <div @class(['h-full rounded-full', 'bg-status-approved' => $pct === 100, 'bg-primary' => $pct > 0 && $pct < 100, 'bg-outline' => $pct === 0]) style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            </td>
                            <td @class(['px-2 py-3 text-right tabular-nums whitespace-nowrap', "font-label text-label-md $tone" => $opname->diff_count, 'font-body text-body-sm text-muted' => ! $opname->diff_count])>{{ $opname->diff_count }}</td>
                            <td @class(['px-2 py-3 text-right tabular-nums whitespace-nowrap', "font-label text-label-md $tone" => $value != 0, 'font-body text-body-sm text-muted' => $value == 0])>{{ $signed($value, fn ($v) => rupiah($v)) }}</td>
                            <td class="px-2 py-3 whitespace-nowrap">
                                <x-status-badge :variant="$opname->status->variant()">{{ $opname->status->label() }}</x-status-badge>
                            </td>
                            <td class="px-2.5 py-3 text-right whitespace-nowrap">
                                @if ($opname->status === OpnameStatus::InProgress)
                                    <a href="{{ $opname->url() }}" class="px-2.5 py-1 rounded border border-outline bg-surface text-primary hover:bg-primary-container transition-colors duration-state-change"><span class="font-label text-label-sm">Hitung</span></a>
                                @elseif ($opname->status === OpnameStatus::PendingApproval)
                                    <a href="{{ $opname->url() }}" class="px-2.5 py-1 rounded border border-outline bg-surface text-primary hover:bg-primary-container transition-colors duration-state-change"><span class="font-label text-label-sm">Tinjau</span></a>
                                @elseif ($opname->status === OpnameStatus::Draft && auth()->user()->can('opname.update'))
                                    <form method="POST" action="{{ route('stock-opnames.start', $opname) }}" class="inline" data-confirm="Mulai opname {{ $opname->number }}? Snapshot stok akan diambil sekarang.">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change"><span class="font-label text-label-sm">Mulai</span></button>
                                    </form>
                                @else
                                    <a href="{{ $opname->url() }}" aria-label="Lihat {{ $opname->number }}" class="inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                                        <span class="material-symbols-outlined icon-16" aria-hidden="true">visibility</span>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-empty-row :colspan="9">Belum ada sesi opname.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$opnames" variant="arrows" label="sesi opname" />
    </section>

    @can('opname.create')
        @include('stock-opnames._modal')
    @endcan
@endsection
