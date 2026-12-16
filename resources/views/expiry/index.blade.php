@extends('layouts.app', ['title' => 'Monitoring Expired'])

{{-- Desain: public/html/inventra_monitoring_expired.html --}}
@section('content')
    @php
        $field = 'w-full px-3 py-2 rounded border border-outline bg-surface font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
        $cards = [
            'expired' => ['Sudah Expired', 'dangerous', 'bg-status-rejected-bg text-status-rejected', 'text-status-rejected'],
            'soon' => ["Expired ≤ {$alertDays} hari", 'warning', 'bg-status-pending-bg text-status-pending', 'text-status-pending'],
            'watch' => [($alertDays + 1).'–90 hari', 'schedule', 'bg-status-pending-bg text-status-pending', 'text-on-surface'],
            'safe' => ['Aman', 'verified', 'bg-status-approved-bg text-status-approved', 'text-status-approved'],
        ];
        $canDispose = auth()->user()->can('stok.create');
        $canTransfer = auth()->user()->can('transfer.create');
    @endphp

    <x-page-header title="Monitoring Expired" :breadcrumbs="['Persediaan' => null, 'Monitoring Expired' => null]">
        @can('stok.export')
            <a href="{{ route('expiry.export', request()->query()) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low shadow-subtle transition-colors duration-state-change">
                <span class="material-symbols-outlined icon-16 text-primary" aria-hidden="true">download</span>
                <span class="font-label text-label-md">Export Laporan</span>
            </a>
        @endcan
    </x-page-header>

    <section aria-label="Ringkasan status expired" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
        @foreach ($cards as $key => [$label, $icon, $iconClass, $valueClass])
            <a href="{{ request()->fullUrlWithQuery(['range' => $key, 'page' => null]) }}" class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col justify-between gap-2 hover:border-primary transition-colors duration-state-change">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-on-surface-variant">{{ $label }}</span>
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded {{ $iconClass }} shrink-0">
                        <span class="material-symbols-outlined icon-16" aria-hidden="true">{{ $icon }}</span>
                    </span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="font-headline text-headline-lg {{ $valueClass }} tabular-nums">{{ number_format($summary[$key]->total ?? 0, 0, ',', '.') }} batch</span>
                    <span class="font-body text-body-sm text-muted tabular-nums">Nilai: {{ rupiah($summary[$key]->value ?? 0) }}</span>
                </div>
            </a>
        @endforeach
    </section>

    <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
        <form method="GET" class="p-4 border-b border-outline-variant grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="flex flex-col gap-1">
                <label for="exp-branch" class="font-label text-label-sm text-muted">Cabang</label>
                <select id="exp-branch" name="branch_id" data-autosubmit class="{{ $field }}">
                    <option value="">Semua Cabang</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label for="exp-warehouse" class="font-label text-label-sm text-muted">Gudang</label>
                <select id="exp-warehouse" name="warehouse_id" data-autosubmit class="{{ $field }}">
                    <option value="">Semua Gudang</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($warehouseId == $warehouse->id)>{{ $warehouse->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label for="exp-category" class="font-label text-label-sm text-muted">Kategori</label>
                <select id="exp-category" name="category_id" data-autosubmit class="{{ $field }}">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label for="exp-range" class="font-label text-label-sm text-muted">Range Hari</label>
                <select id="exp-range" name="range" data-autosubmit class="{{ $field }}">
                    @foreach (['' => 'Semua Status Expired', 'expired' => 'Sudah Expired', 'soon' => "Expired ≤ {$alertDays} Hari", 'watch' => ($alertDays + 1).'–90 Hari', 'safe' => 'Aman (> 90 Hari)'] as $value => $label)
                        <option value="{{ $value }}" @selected((string) request('range') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        {{-- Aksi massal: baris terpilih (satu gudang) -> form Stok Keluar alasan Expired/Pemusnahan. --}}
        <form id="dispose-form" method="GET" action="{{ route('stock-outs.create') }}" class="contents">
            <input type="hidden" name="reason" value="expired">
            @if ($canDispose)
                <div class="px-4 py-2.5 border-b border-outline-variant bg-primary-container/50 flex flex-wrap items-center justify-between gap-3">
                    <span class="font-label text-label-md text-on-primary-container tabular-nums"><span data-selected-count>0</span> batch dipilih</span>
                    <button type="submit" data-dispose disabled class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-badge-danger text-on-badge-danger hover:bg-status-rejected shadow-subtle transition-colors duration-state-change disabled:opacity-60 disabled:cursor-not-allowed">
                        <span class="material-symbols-outlined icon-16" aria-hidden="true">delete_forever</span>
                        <span class="font-label text-label-md">Buat Dokumen Pemusnahan</span>
                    </button>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-outline-variant bg-surface-container-low">
                            <th class="px-1.5 py-2.5 w-8">
                                @if ($canDispose)
                                    <input type="checkbox" data-select-all aria-label="Pilih semua batch" class="rounded border-outline text-primary focus:ring-primary">
                                @endif
                            </th>
                            @foreach (['Produk', 'Batch', 'Gudang', 'Lokasi', 'Tgl Expired', 'Sisa Hari', 'Qty', 'Nilai (Rp)', 'Supplier', 'Aksi'] as $th)
                                <th @class(['px-1.5 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider', 'whitespace-nowrap' => $th !== 'Produk', 'text-right' => in_array($th, ['Qty', 'Nilai (Rp)', 'Aksi'])])>{{ $th }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse ($rows as $row)
                            @php
                                $days = $row->batch->daysToExpiry();
                                $expired = $days < 0;
                            @endphp
                            <tr @class(['transition-colors duration-state-change', 'bg-status-rejected-bg/15 hover:bg-status-rejected-bg/25' => $expired, 'hover:bg-surface-container-low' => ! $expired])>
                                <td class="px-1.5 py-2.5">
                                    @if ($canDispose)
                                        <input type="checkbox" name="balances[]" value="{{ $row->id }}" data-row-check data-warehouse="{{ $row->warehouse_id }}" aria-label="Pilih batch {{ $row->batch->batch_no }}" class="rounded border-outline text-primary focus:ring-primary">
                                    @endif
                                </td>
                                <td class="px-1.5 py-2.5">
                                    <div class="flex flex-col min-w-40">
                                        <span class="font-label text-label-md text-on-surface">{{ $row->product->name }}</span>
                                        <span class="font-mono text-mono-sm text-primary">{{ $row->product->sku }}</span>
                                    </div>
                                </td>
                                <td class="px-1.5 py-2.5 font-mono text-mono-sm text-on-surface-variant whitespace-nowrap">{{ $row->batch->batch_no }}</td>
                                <td class="px-1.5 py-2.5 font-body text-body-sm text-on-surface">{{ $row->warehouse->name }}</td>
                                <td class="px-1.5 py-2.5 font-mono text-mono-sm text-on-surface-variant whitespace-nowrap">{{ $row->location?->code ?? '—' }}</td>
                                <td class="px-1.5 py-2.5 font-body text-body-sm text-on-surface tabular-nums whitespace-nowrap">{{ $row->batch->expired_at->translatedFormat('d M Y') }}</td>
                                <td class="px-1.5 py-2.5 whitespace-nowrap">
                                    @if ($expired)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-status-rejected-bg text-status-rejected"><span class="font-label text-label-sm tabular-nums">Expired {{ abs($days) }} hr</span></span>
                                    @elseif ($days <= 90)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-status-pending-bg text-status-pending"><span class="font-label text-label-sm tabular-nums">{{ $days }} hr lagi</span></span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-status-approved-bg text-status-approved"><span class="font-label text-label-sm tabular-nums">{{ $days }} hr lagi</span></span>
                                    @endif
                                </td>
                                <td class="px-1.5 py-2.5 font-label text-label-md text-on-surface text-right tabular-nums whitespace-nowrap">{{ qty($row->qty_on_hand) }} {{ $row->product->baseUnit->code }}</td>
                                <td class="px-1.5 py-2.5 font-label text-label-md text-on-surface text-right tabular-nums whitespace-nowrap">{{ rupiah($row->qty_on_hand * $row->product->cost_price) }}</td>
                                <td class="px-1.5 py-2.5 font-body text-body-sm text-on-surface-variant">{{ $row->batch->supplier?->name ?? '—' }}</td>
                                <td class="px-1.5 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex flex-col items-end gap-1">
                                        @if ($canTransfer)
                                            <a href="{{ route('transfers.create', ['balances' => [$row->id]]) }}" class="px-2 py-0.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change"><span class="font-label text-label-sm">Transfer</span></a>
                                        @endif
                                        @if ($canDispose)
                                            <a href="{{ route('stock-outs.create', ['reason' => 'expired', 'balances' => [$row->id]]) }}" class="px-2 py-0.5 rounded border border-status-rejected bg-surface text-status-rejected hover:bg-status-rejected-bg transition-colors duration-state-change"><span class="font-label text-label-sm">Buat Pemusnahan</span></a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-row :colspan="11">Tidak ada batch dengan tanggal expired untuk filter ini.</x-empty-row>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        <x-pagination :paginator="$rows" variant="arrows" label="batch terlacak" />
    </section>
@endsection

@push('scripts')
    <script>
        // Pilih batch untuk pemusnahan massal; dokumen Stok Keluar per gudang, jadi gudang pertama yang dipilih jadi acuan.
        document.addEventListener('DOMContentLoaded', () => {
            const checks = [...document.querySelectorAll('[data-row-check]')];
            const btn = document.querySelector('[data-dispose]');
            if (!btn) return;
            const update = () => {
                const selected = checks.filter((c) => c.checked);
                document.querySelector('[data-selected-count]').textContent = selected.length;
                btn.disabled = !selected.length;
            };
            checks.forEach((c) => c.addEventListener('change', () => {
                const first = checks.find((x) => x.checked);
                if (c.checked && first && first.dataset.warehouse !== c.dataset.warehouse) {
                    alert('Dokumen pemusnahan dibuat per gudang. Pilih batch dari gudang yang sama.');
                    c.checked = false;
                }
                update();
            }));
            document.querySelector('[data-select-all]')?.addEventListener('change', (e) => {
                const wh = (checks.find((x) => x.checked) || checks[0])?.dataset.warehouse;
                checks.forEach((c) => { c.checked = e.target.checked && c.dataset.warehouse === wh; });
                update();
            });
            update();
        });
    </script>
@endpush
