@extends('layouts.app', ['title' => $doc->exists ? $doc->number : 'Stok Keluar Baru'])

{{-- Desain: public/html/inventra_stok_keluar_baru.html --}}
@section('content')
    @include('stock-adjustments._form-open')

    <x-page-header :title="$doc->exists ? 'Stok Keluar '.$doc->number : 'Stok Keluar Baru'" :breadcrumbs="['Persediaan' => null, 'Stok Keluar' => route('stock-outs.index'), ($doc->exists ? $doc->number : 'Stok Keluar Baru') => null]">
        <x-status-badge :variant="$doc->status->variant()" :dot="true">{{ $doc->exists ? $doc->status->label() : 'Draf Baru' }}</x-status-badge>
    </x-page-header>

    @include('stock-adjustments._alert')

    <fieldset @disabled(! $editable) class="contents">
        <section class="bg-surface rounded border border-outline-variant shadow-subtle p-5 flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-outline-variant">
                <h2 class="font-headline text-headline-sm text-on-surface">Informasi Dokumen</h2>
                <span class="font-body text-body-sm text-muted">Pengeluaran stok non-penjualan dengan pemilihan batch FEFO</span>
            </div>

            @include('stock-adjustments._header-fields', ['prefix' => 'sk'])

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                <div class="lg:col-span-7 flex flex-col gap-1.5">
                    <label for="sk-notes" class="font-label text-label-md text-on-surface">Catatan</label>
                    <textarea id="sk-notes" name="notes" rows="3" placeholder="Jelaskan kronologi atau alasan pengeluaran stok..." class="w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">{{ old('notes', $doc->notes) }}</textarea>
                    <x-error name="notes" />
                </div>

                <div class="lg:col-span-5 flex flex-col gap-1.5">
                    <span class="font-label text-label-md text-on-surface">Upload Foto Bukti</span>
                    <div class="flex items-center gap-3 p-3 rounded border border-dashed border-outline bg-surface-container-low">
                        @if ($doc->photo_path)
                            <a href="{{ Storage::url($doc->photo_path) }}" target="_blank" class="w-11 h-11 rounded bg-surface border border-outline-variant flex items-center justify-center shrink-0 text-primary overflow-hidden">
                                <img src="{{ Storage::url($doc->photo_path) }}" alt="Foto bukti" class="w-full h-full object-cover">
                            </a>
                        @else
                            <div class="w-11 h-11 rounded bg-surface border border-outline-variant flex items-center justify-center shrink-0 text-primary">
                                <span class="material-symbols-outlined icon-20" aria-hidden="true">photo_camera</span>
                            </div>
                        @endif
                        <div class="flex flex-col min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <span data-photo-name class="font-label text-label-md text-on-surface truncate">{{ $doc->photo_path ? basename($doc->photo_path) : 'Belum ada foto' }}</span>
                                <span data-photo-badge @if (! $doc->photo_path) hidden @endif class="inline-flex items-center px-1.5 py-0.5 rounded-full bg-status-approved-bg text-status-approved shrink-0">
                                    <span class="font-label text-label-sm">Terunggah</span>
                                </span>
                            </div>
                            <span class="font-body text-body-sm text-muted">JPG/PNG maks. 5 MB</span>
                            <x-error name="photo" />
                        </div>
                        @if ($editable)
                            <label class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container transition-colors duration-state-change shrink-0 cursor-pointer">
                                <input type="file" name="photo" accept="image/png,image/jpeg" data-photo class="sr-only">
                                <span class="material-symbols-outlined icon-14 text-primary" aria-hidden="true">upload_file</span>
                                <span class="font-label text-label-sm">{{ $doc->photo_path ? 'Ganti' : 'Unggah' }}</span>
                            </label>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
            @include('stock-adjustments._toolbar', ['title' => 'Daftar Barang Keluar', 'prefix' => 'sk'])

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-outline-variant bg-surface-container-low">
                            <th class="px-3 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Produk</th>
                            <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Satuan</th>
                            <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Batch</th>
                            <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider">Expired</th>
                            <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right">Stok Tersedia</th>
                            <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-right">Qty Keluar</th>
                            <th class="px-2.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider text-center w-10">
                                <span class="sr-only">Hapus</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody id="item-rows" class="divide-y divide-outline-variant">
                        <tr data-empty-row @class(['hidden' => $rows])>
                            <td colspan="7" class="px-4 py-8 text-center font-body text-body-sm text-muted">Scan barcode atau cari produk untuk menambah barang.</td>
                        </tr>
                        @foreach ($rows as $row)
                            @include('stock-adjustments._row-out', $row + ['editable' => $editable])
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
        <div class="flex items-center gap-5">
            <div class="flex flex-col">
                <span class="font-label text-label-sm text-muted uppercase tracking-wider">Total Item</span>
                <span class="font-headline text-headline-md text-on-surface tabular-nums"><span data-item-count>{{ count($rows) }}</span> produk</span>
            </div>
            <div data-over-wrap class="hidden h-8 w-px bg-outline-variant" aria-hidden="true"></div>
            <div data-over-chip class="hidden items-center gap-2 px-3 py-1.5 rounded bg-status-rejected-bg text-status-rejected">
                <span class="material-symbols-outlined icon-16 shrink-0" aria-hidden="true">error</span>
                <span class="font-label text-label-md"><span data-over-count>0</span> baris melebihi stok tersedia</span>
            </div>
        </div>

        @include('stock-adjustments._actions')
    </footer>

    @include('stock-adjustments._form-close')
@endsection
