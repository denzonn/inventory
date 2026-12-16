@extends('layouts.app', ['title' => 'Pengiriman'])

{{-- Tanpa desain khusus: mengikuti pola list public/html/inventra_sales_order.html. --}}

@section('content')
    @php $th = 'px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider whitespace-nowrap'; @endphp

    <x-page-header title="Pengiriman" :breadcrumbs="['Penjualan' => null, 'Pengiriman' => null]"
        description="Surat jalan dibuat dari halaman detail Sales Order (panel Buat Pengiriman)." />

    <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
        @include('orders._filters', ['partyLabel' => 'Customer', 'searchLabel' => 'Cari Surat Jalan', 'searchPlaceholder' => 'No. surat jalan...'])

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant bg-surface-container-low">
                        @foreach (['No. Surat Jalan', 'Tanggal', 'No. SO', 'Customer', 'Gudang', 'Batch', 'Jumlah', 'Status', 'Aksi'] as $label)
                            <th @class([$th, 'text-right' => in_array($label, ['Jumlah', 'Aksi'])])>{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($deliveries as $delivery)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            <td class="px-2 py-3 whitespace-nowrap"><a href="{{ $delivery->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $delivery->number }}</a></td>
                            <td class="px-2 py-3 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $delivery->delivered_at->translatedFormat('d M Y') }}</td>
                            <td class="px-2 py-3 whitespace-nowrap"><a href="{{ $delivery->salesOrder->url() }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $delivery->salesOrder->number }}</a></td>
                            <td class="px-2 py-3">
                                <span class="font-label text-label-md text-on-surface block">{{ $delivery->salesOrder->customer->name }}</span>
                                <span class="font-body text-body-sm text-muted block">{{ $delivery->salesOrder->customer->code }}</span>
                            </td>
                            <td class="px-2 py-3">
                                <span class="font-body text-body-sm text-on-surface block">{{ $delivery->warehouse->name }}</span>
                                <span class="font-body text-body-sm text-on-secondary-container block">{{ $delivery->warehouse->branch->name }}</span>
                            </td>
                            <td class="px-2 py-3 font-mono text-mono-sm text-on-surface">{{ $delivery->items->pluck('batch.batch_no')->filter()->unique()->join(', ') ?: '—' }}</td>
                            <td class="px-2 py-3 text-right font-label text-label-md text-on-surface tabular-nums whitespace-nowrap">{{ qty($delivery->total_qty) }} unit</td>
                            <td class="px-2 py-3 whitespace-nowrap"><x-status-badge variant="approved">Terkirim</x-status-badge></td>
                            <td class="px-2 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('deliveries.print', $delivery) }}" target="_blank" aria-label="Cetak surat jalan {{ $delivery->number }}" class="inline-flex items-center justify-center w-7 h-7 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                                        <span class="material-symbols-outlined icon-16" aria-hidden="true">print</span>
                                    </a>
                                    <a href="{{ $delivery->url() }}" aria-label="Lihat detail {{ $delivery->number }}" class="inline-flex items-center justify-center w-7 h-7 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                                        <span class="material-symbols-outlined icon-16" aria-hidden="true">visibility</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row :colspan="9">Belum ada pengiriman.</x-empty-row>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$deliveries" variant="arrows" label="pengiriman" />
    </section>
@endsection
