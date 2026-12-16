@extends('layouts.app', ['title' => 'Transfer Gudang'])

{{-- Desain: public/html/inventra_transfer_gudang.html --}}
@use('App\Enums\TransferStatus')

@section('content')
    @php
        $tabs = ['' => ['Semua', 'bg-primary-container text-on-primary-container']]
            + collect([TransferStatus::Draft, TransferStatus::PendingApproval, TransferStatus::InTransit, TransferStatus::Received, TransferStatus::Cancelled])
                ->mapWithKeys(fn ($s) => [$s->value => [$s->label(), $s->chipClass()]])->all();
        $iconBtn = 'inline-flex items-center justify-center w-8 h-8 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change';
    @endphp

    <x-page-header title="Transfer Gudang" :breadcrumbs="['Persediaan' => null, 'Transfer Gudang' => null]">
        @can('transfer.create')
            <a href="{{ route('transfers.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16" aria-hidden="true">add</span>
                <span class="font-label text-label-md">Buat Transfer</span>
            </a>
        @endcan
    </x-page-header>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
        <div class="px-4 pt-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
            <div role="tablist" aria-label="Filter status transfer" class="flex items-center gap-1 overflow-x-auto">
                @foreach ($tabs as $value => [$label, $chip])
                    @php $active = (string) request('status') === (string) $value; @endphp
                    <a href="{{ request()->fullUrlWithQuery(['status' => $value ?: null, 'page' => null]) }}" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" @class([
                        'inline-flex items-center gap-1.5 px-3 py-2 border-b-2 transition-colors duration-state-change whitespace-nowrap',
                        'border-primary text-primary' => $active,
                        'border-transparent text-on-surface-variant hover:text-on-surface' => ! $active,
                    ])>
                        <span class="font-label text-label-md">{{ $label }}</span>
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-full {{ $chip }}">
                            <span class="font-label text-label-sm tabular-nums">{{ $value === '' ? $statusCounts->sum() : ($statusCounts[$value] ?? 0) }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        @foreach (['No. Transfer', 'Tanggal', 'Dari Gudang → Ke Gudang', 'Jumlah Item', 'Status', 'Dibuat Oleh', 'Aksi'] as $th)
                            <th @class(['px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap', 'text-right' => in_array($th, ['Jumlah Item', 'Aksi'])])>{{ $th }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($transfers as $transfer)
                        @php $diff = $transfer->status === TransferStatus::Received && $transfer->diff_count > 0; @endphp
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-2 py-3 whitespace-nowrap">
                                <a href="{{ $transfer->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $transfer->number }}</a>
                            </td>
                            <td class="px-2 py-3 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $transfer->date->translatedFormat('d M Y') }}</td>
                            <td class="px-2 py-3 whitespace-nowrap">
                                <div class="flex flex-col gap-0.5">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-label text-label-md text-on-surface">{{ $transfer->fromWarehouse->name }}</span>
                                        <span class="font-body text-body-sm text-on-secondary-container">({{ $transfer->fromWarehouse->branch->name }})</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="material-symbols-outlined icon-14 text-muted shrink-0" aria-hidden="true">subdirectory_arrow_right</span>
                                        <span class="font-label text-label-md text-on-surface">{{ $transfer->toWarehouse->name }}</span>
                                        <span class="font-body text-body-sm text-on-secondary-container">({{ $transfer->toWarehouse->branch->name }})</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-2 py-3 text-right whitespace-nowrap">
                                <div class="flex flex-col items-end">
                                    <span class="font-label text-label-md text-on-surface tabular-nums">{{ $transfer->items_count }} SKU</span>
                                    @if ($diff)
                                        <span class="font-body text-body-sm text-status-pending tabular-nums">{{ qty($transfer->total_received) }} / {{ qty($transfer->total_sent) }} unit</span>
                                    @else
                                        <span class="font-body text-body-sm text-muted tabular-nums">{{ qty($transfer->total_sent) }} unit</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-2 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <x-status-badge :variant="$transfer->status->variant()">{{ $transfer->status->label() }}</x-status-badge>
                                    @if ($diff)
                                        @include('transfers._diff-badge', ['class' => 'px-2'])
                                    @endif
                                </div>
                            </td>
                            <td class="px-2 py-3 font-body text-body-sm text-on-surface-variant whitespace-nowrap">{{ $transfer->creator?->name ?? '—' }}</td>
                            <td class="px-2 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    @if ($transfer->status === TransferStatus::InTransit && auth()->user()->can('transfer.update') && auth()->user()->canAccessWarehouse($transfer->to_warehouse_id))
                                        <a href="{{ $transfer->url() }}#receive" class="px-2.5 py-1 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                                            <span class="font-label text-label-sm">Terima</span>
                                        </a>
                                    @elseif ($transfer->status === TransferStatus::PendingApproval)
                                        <a href="{{ $transfer->url() }}" class="px-2.5 py-1 rounded border border-outline bg-surface text-primary hover:bg-primary-container transition-colors duration-state-change">
                                            <span class="font-label text-label-sm">Tinjau</span>
                                        </a>
                                    @elseif ($transfer->isDraft() && auth()->user()->can('transfer.create'))
                                        <a href="{{ $transfer->url() }}" aria-label="Edit {{ $transfer->number }}" class="{{ $iconBtn }}">
                                            <span class="material-symbols-outlined icon-16" aria-hidden="true">edit</span>
                                        </a>
                                    @endif
                                    <a href="{{ $transfer->url() }}" aria-label="Lihat detail {{ $transfer->number }}" class="{{ $iconBtn }}">
                                        <span class="material-symbols-outlined icon-16" aria-hidden="true">visibility</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row :colspan="7">Belum ada transfer gudang.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$transfers" variant="arrows" label="transfer gudang" />
    </section>
@endsection
