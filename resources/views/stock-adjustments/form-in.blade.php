@extends('layouts.app', ['title' => $doc->exists ? $doc->number : 'Stok Masuk Baru'])

{{-- Desain: public/html/inventra_stok_masuk_baru.html --}}
@section('content')
    @include('stock-adjustments._form-open')

    <x-page-header :title="$doc->exists ? 'Stok Masuk '.$doc->number : 'Stok Masuk Baru'" :breadcrumbs="['Persediaan' => null, 'Stok Masuk' => route('stock-ins.index'), ($doc->exists ? $doc->number : 'Stok Masuk Baru') => null]">
        <x-status-badge :variant="$doc->status->variant()" :dot="true">{{ $doc->exists ? $doc->status->label() : 'Draf Baru' }}</x-status-badge>
    </x-page-header>

    @include('stock-adjustments._alert')

    <fieldset @disabled(! $editable) class="contents">
        <section class="bg-surface rounded border border-outline-variant shadow-subtle p-5 flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-outline-variant">
                <h2 class="font-headline text-headline-sm text-on-surface">Informasi Dokumen</h2>
                <span class="font-body text-body-sm text-muted">Lengkapi gudang tujuan dan alasan pemasukan stok</span>
            </div>

            @include('stock-adjustments._header-fields', ['prefix' => 'sm'])

            <div class="flex flex-col gap-1.5">
                <label for="sm-notes" class="font-label text-label-md text-on-surface">Catatan</label>
                <input id="sm-notes" name="notes" type="text" value="{{ old('notes', $doc->notes) }}" placeholder="Tambahkan catatan atau referensi dokumen..." class="w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                <x-error name="notes" />
            </div>
        </section>

        <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
            @include('stock-adjustments._toolbar', ['title' => 'Daftar Barang Masuk', 'prefix' => 'sm'])

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-outline-variant bg-surface-container-low">
                            <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Produk</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Satuan</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Batch No.</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Tanggal Expired</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Lokasi Rak</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right">Qty</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right">Harga Pokok</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right">Subtotal</th>
                            <th class="px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-center w-10">
                                <span class="sr-only">Hapus</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody id="item-rows" class="divide-y divide-outline-variant">
                        <tr data-empty-row @class(['hidden' => $rows])>
                            <td colspan="9" class="px-4 py-8 text-center font-body text-body-sm text-muted">Scan barcode atau cari produk untuk menambah barang.</td>
                        </tr>
                        @foreach ($rows as $row)
                            @include('stock-adjustments._row-in', $row + ['editable' => $editable])
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </fieldset>

    @include('stock-adjustments._banner')

    @if ($doc->exists)
        @include('approvals._timeline', ['doc' => $doc])
    @endif

    <footer class="sticky bottom-0 z-10 bg-surface rounded border border-outline-variant shadow-subtle px-5 py-3.5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-6">
            <div class="flex flex-col">
                <span class="font-label text-label-sm text-muted uppercase tracking-wider">Total Qty</span>
                <span class="font-headline text-headline-md text-on-surface tabular-nums"><span data-total-qty>0</span> unit</span>
            </div>
            <div class="h-8 w-px bg-outline-variant" aria-hidden="true"></div>
            <div class="flex flex-col">
                <span class="font-label text-label-sm text-muted uppercase tracking-wider">Total Nilai</span>
                <span data-total-value class="font-headline text-headline-md text-primary tabular-nums">Rp 0</span>
            </div>
        </div>

        @include('stock-adjustments._actions')
    </footer>

    @include('stock-adjustments._form-close')
@endsection
