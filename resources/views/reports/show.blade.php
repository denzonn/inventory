@extends('layouts.app', ['title' => 'Laporan '.$meta['title']])

{{-- Desain: public/html/inventra_laporan_mutasi_stok.html (template semua laporan). Kolom dari App\Services\ReportService. --}}
@section('content')
    @php
        $usesPeriod = in_array('period', $meta['filters'], true);
        $field = 'w-full rounded border border-outline bg-surface px-2.5 py-1.5 font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
        $range = fn ($a, $b) => $a->translatedFormat('d M').' – '.$b->translatedFormat('d M Y');
        $quarter = today()->firstOfQuarter();
        $presets = collect([
            [today()->startOfMonth(), today()],
            [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
            [today()->subDays(29), today()],
            [$quarter, today(), 'Triwulan '.['I', 'II', 'III', 'IV'][$quarter->quarter - 1].' '.$quarter->year],
            [today()->startOfYear(), today(), 'Tahun '.today()->year],
        ])->mapWithKeys(fn ($p) => [$p[0]->toDateString().','.$p[1]->toDateString() => $p[2] ?? $range($p[0], $p[1])]);
        $current = $from->toDateString().','.$to->toDateString();
        if (! $presets->has($current)) {
            $presets->prepend($range($from, $to), $current);
        }
        $canExport = auth()->user()->can('laporan.export');
        $tone = ['approved' => 'text-status-approved', 'rejected' => 'text-status-rejected'];
        $lead = collect($columns)->search(fn ($c) => ! in_array($c['type'], ['product', 'text', 'mono', 'badge'], true));
    @endphp

    <!-- Page Header -->
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <x-breadcrumb class="print:hidden" :items="['Laporan' => route('reports.index'), 'Laporan '.$meta['title'] => null]" />
            <div class="flex items-center gap-2.5">
                <a href="{{ route('reports.index') }}" aria-label="Kembali ke Laporan" class="inline-flex items-center justify-center w-8 h-8 rounded border border-outline-variant bg-surface text-on-surface-variant hover:bg-surface-container transition-colors duration-state-change print:hidden">
                    <span class="material-symbols-outlined icon-18" aria-hidden="true">arrow_back</span>
                </a>
                <h1 class="font-headline text-headline-lg text-on-surface">Laporan {{ $meta['title'] }}</h1>
                <form method="POST" action="{{ route('reports.favorite', $report) }}" class="print:hidden">
                    @csrf
                    <button type="submit" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}" aria-label="{{ $isFavorite ? 'Hapus dari' : 'Tambah ke' }} Laporan Favorit" title="{{ $isFavorite ? 'Hapus dari' : 'Tambah ke' }} favorit" class="inline-flex items-center justify-center w-8 h-8 rounded {{ $isFavorite ? 'text-status-pending' : 'text-muted' }} hover:bg-surface-container">
                        <span class="material-symbols-outlined icon-18" @if ($isFavorite) style="font-variation-settings: 'FILL' 1;" @endif aria-hidden="true">star</span>
                    </button>
                </form>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant tabular-nums">
                {{ $usesPeriod ? 'Periode: '.$from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y') : 'Per '.now()->translatedFormat('d M Y H:i') }} · {{ $branchId ? 'Cabang '.$branchName : $branchName }} · {{ $warehouseName }}
            </p>
        </div>
    </div>

    <!-- Filter Panel + Export Actions -->
    <form method="GET" aria-label="Filter Laporan" class="bg-surface border border-outline-variant rounded-lg p-4 shadow-subtle flex flex-col gap-3 print:hidden">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            @if ($usesPeriod)
                <label class="flex flex-col gap-1">
                    <span class="font-label text-label-md text-on-surface">Periode</span>
                    <select name="period" class="{{ $field }} tabular-nums">
                        @foreach ($presets as $value => $label)
                            <option value="{{ $value }}" @selected($value === $current)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            <label class="flex flex-col gap-1">
                <span class="font-label text-label-md text-on-surface">Cabang</span>
                <select name="branch_id" data-autosubmit class="{{ $field }}">
                    <option value="">Semua Cabang</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="flex flex-col gap-1">
                <span class="font-label text-label-md text-on-surface">Gudang</span>
                <select name="warehouse_id" class="{{ $field }}">
                    <option value="">Semua Gudang</option>
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($warehouseId == $warehouse->id)>{{ $warehouse->name }}</option>
                    @endforeach
                </select>
            </label>

            @if (in_array('category', $meta['filters'], true))
                <label class="flex flex-col gap-1">
                    <span class="font-label text-label-md text-on-surface">Kategori</span>
                    <select name="category_id" class="{{ $field }}">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            @if (in_array('product', $meta['filters'], true))
                <label class="flex flex-col gap-1">
                    <span class="font-label text-label-md text-on-surface">Produk</span>
                    <input type="search" name="product" value="{{ request('product') }}" placeholder="Semua produk / SKU..." class="{{ $field }} placeholder:text-muted">
                </label>
            @endif

            @foreach (['supplier' => [$suppliers, 'Supplier'], 'customer' => [$customers, 'Customer']] as $key => [$options, $label])
                @if (in_array($key, $meta['filters'], true))
                    <label class="flex flex-col gap-1">
                        <span class="font-label text-label-md text-on-surface">{{ $label }}</span>
                        <select name="{{ $key }}_id" class="{{ $field }}">
                            <option value="">Semua {{ $label }}</option>
                            @foreach ($options as $option)
                                <option value="{{ $option->id }}" @selected(request($key.'_id') == $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
            @endforeach
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-outline-variant">
            <span id="export-feedback" class="font-body text-body-sm text-on-surface-variant">
                Menampilkan {{ number_format($rows->count(), 0, ',', '.') }} {{ $meta['unit'] }}{{ $usesPeriod ? ' pada periode terpilih' : '' }}.
            </span>

            <div class="flex flex-wrap items-center gap-2">
                @if ($canExport)
                    <a href="{{ route('reports.export', [$report, 'xlsx'] + request()->query()) }}" class="action-toast inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container transition-colors duration-state-change" data-msg="Laporan diekspor ke Excel (.xlsx).">
                        <span class="material-symbols-outlined icon-16 text-status-approved" aria-hidden="true">table_view</span>
                        <span class="font-label text-label-md">Export Excel</span>
                    </a>
                    <a href="{{ route('reports.export', [$report, 'pdf'] + request()->query()) }}" class="action-toast inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container transition-colors duration-state-change" data-msg="Laporan diekspor ke PDF.">
                        <span class="material-symbols-outlined icon-16 text-status-rejected" aria-hidden="true">picture_as_pdf</span>
                        <span class="font-label text-label-md">Export PDF</span>
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="action-toast inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container transition-colors duration-state-change" data-msg="Pratinjau cetak siap.">
                    <span class="material-symbols-outlined icon-16 text-on-surface-variant" aria-hidden="true">print</span>
                    <span class="font-label text-label-md">Cetak</span>
                </button>
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded bg-primary text-on-primary hover:opacity-95 transition-opacity duration-state-change shadow-subtle">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">filter_alt</span>
                    <span class="font-label text-label-md">Tampilkan</span>
                </button>
            </div>
        </div>
    </form>

    @isset($chart)
        <!-- Small Stacked Bar Chart: Masuk vs Keluar per Week -->
        <section aria-label="Grafik Masuk vs Keluar Mingguan" class="bg-surface border border-outline-variant rounded-lg p-4 shadow-subtle flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-col">
                    <h2 class="font-headline text-headline-sm text-on-surface">Pergerakan Stok Mingguan (Masuk vs Keluar)</h2>
                    <span class="font-body text-body-sm text-muted">Total unit masuk dan keluar per minggu</span>
                </div>

                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-primary inline-block" aria-hidden="true"></span>
                        <span class="font-label text-label-md text-on-surface">Masuk ({{ qty(array_sum(array_column($chart, 'in'))) }} unit)</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-secondary inline-block" aria-hidden="true"></span>
                        <span class="font-label text-label-md text-on-surface">Keluar ({{ qty(array_sum(array_column($chart, 'out'))) }} unit)</span>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 pt-2 border-t border-outline-variant items-end" style="grid-template-columns: repeat({{ count($chart) }}, minmax(0, 1fr));">
                @foreach ($chart as $week)
                    <div class="flex flex-col items-center gap-1.5">
                        <span class="font-label text-label-sm text-on-surface-variant tabular-nums">+{{ qty($week['in']) }} / -{{ qty($week['out']) }}</span>
                        <div class="w-16 h-24 bg-surface-container-low rounded flex flex-col justify-end overflow-hidden border border-outline-variant">
                            <div class="w-full bg-secondary" style="height: {{ $week['hOut'] }}%;" title="Keluar: {{ qty($week['out']) }}"></div>
                            <div class="w-full bg-primary" style="height: {{ $week['hIn'] }}%;" title="Masuk: {{ qty($week['in']) }}"></div>
                        </div>
                        <span class="font-label text-label-md text-on-surface">Minggu {{ $loop->iteration }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endisset

    <!-- Tabel Laporan -->
    <section aria-label="Tabel {{ $meta['title'] }}" class="bg-surface border border-outline-variant rounded-lg shadow-subtle overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    @if ($groups ?? null)
                        <tr class="bg-surface-container-low border-b border-outline-variant">
                            @foreach ($columns as $i => $col)
                                @if (! isset($col['group']))
                                    <th rowspan="2" @class(['px-2 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider', 'text-right' => $i >= $lead, 'border-r border-outline-variant' => ! $loop->last])>{{ $col['label'] }}</th>
                                @elseif ($i === 0 || ($columns[$i - 1]['group'] ?? null) !== $col['group'])
                                    @php [$groupLabel, $groupTone] = $groups[$col['group']]; @endphp
                                    <th colspan="{{ collect($columns)->where('group', $col['group'])->count() }}" class="px-2 py-1.5 font-label text-label-sm text-status-{{ $groupTone }} uppercase tracking-wider text-center bg-status-{{ $groupTone }}-bg border-r border-outline-variant">{{ $groupLabel }}</th>
                                @endif
                            @endforeach
                        </tr>
                        <tr class="bg-surface-container-low border-b border-outline-variant">
                            @foreach (collect($columns)->whereNotNull('group') as $col)
                                <th @class(['px-2 py-2 font-label text-label-sm text-on-surface-variant text-right', 'border-r border-outline-variant' => $col['border'] ?? false])>{{ $col['label'] }}</th>
                            @endforeach
                        </tr>
                    @else
                        <tr class="bg-surface-container-low border-b border-outline-variant">
                            @foreach ($columns as $i => $col)
                                <th @class(['px-2 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider', 'text-right' => $i >= $lead && $col['type'] !== 'badge', 'border-r border-outline-variant' => $col['border'] ?? false])>{{ $col['label'] }}</th>
                            @endforeach
                        </tr>
                    @endif
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($paginator as $row)
                        <tr class="hover:bg-surface-container-low transition-colors duration-state-change">
                            @foreach ($columns as $col)
                                @php
                                    $v = $row[$col['key']];
                                    $border = ($col['border'] ?? false) ? 'border-r border-outline-variant' : '';
                                    $color = $tone[$col['tone'] ?? ''] ?? (($col['strong'] ?? false) ? 'text-on-surface' : (in_array($col['type'], ['text'], true) ? 'text-on-surface-variant' : 'text-on-surface'));
                                    $font = ($col['strong'] ?? false) ? 'font-label text-label-md' : 'font-body text-body-sm';
                                @endphp
                                @switch($col['type'])
                                    @case('product')
                                        <td class="px-2 py-2.5 {{ $border }}">
                                            <div class="flex flex-col">
                                                <span class="font-label text-label-md text-on-surface">{{ $v['name'] }}</span>
                                                <span class="font-mono text-mono-sm text-muted">{{ $v['sku'] }}</span>
                                            </div>
                                        </td>
                                        @break
                                    @case('mono')
                                        <td class="px-2 py-2.5 {{ $border }}">
                                            @if (is_array($v))
                                                <a href="{{ $v['url'] }}" class="font-mono text-mono-sm text-primary hover:underline">{{ $v['text'] }}</a>
                                            @else
                                                <span class="font-mono text-mono-sm text-on-surface-variant">{{ $v }}</span>
                                            @endif
                                        </td>
                                        @break
                                    @case('badge')
                                        <td class="px-2 py-2.5 {{ $border }}"><x-status-badge :variant="$v['variant']">{{ $v['text'] }}</x-status-badge></td>
                                        @break
                                    @case('text')
                                        <td class="px-2 py-2.5 {{ $font }} {{ $color }} {{ $border }}">{{ $v }}</td>
                                        @break
                                    @default
                                        <td class="px-2 py-2.5 text-right {{ $font }} {{ $color }} tabular-nums whitespace-nowrap {{ $border }}">@include('reports._value', ['type' => $col['type'], 'v' => $v])</td>
                                @endswitch
                            @endforeach
                        </tr>
                    @empty
                        <x-empty-row :colspan="count($columns)">Tidak ada data pada filter terpilih.</x-empty-row>
                    @endforelse
                </tbody>
                @if ($totals)
                    <tfoot>
                        <tr class="bg-surface-container border-t-2 border-outline">
                            <td colspan="{{ $lead }}" class="px-2 py-3 font-headline text-headline-sm text-on-surface border-r border-outline-variant">Total</td>
                            @foreach (array_slice($columns, $lead) as $col)
                                @php
                                    $strong = $col['strong'] ?? false;
                                    $money = $col['type'] === 'money';
                                @endphp
                                <td @class([
                                    'px-2 py-3 text-right tabular-nums whitespace-nowrap',
                                    'font-headline text-headline-sm' => $strong,
                                    'font-label text-label-md' => ! $strong,
                                    $tone[$col['tone'] ?? ''] ?? ($strong && $money && $loop->last ? 'text-primary' : 'text-on-surface'),
                                    'border-r border-outline-variant' => $col['border'] ?? false,
                                ])>
                                    @if (array_key_exists($col['key'], $totals))
                                        @include('reports._value', ['type' => $col['type'], 'v' => $totals[$col['key']]])
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        @if ($paginator->hasPages())
            <div class="print:hidden"><x-pagination :paginator="$paginator" :label="$meta['unit']" variant="arrows" /></div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const feedback = document.getElementById('export-feedback');
            document.querySelectorAll('.action-toast').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (feedback) {
                        feedback.textContent = btn.getAttribute('data-msg');
                        feedback.classList.remove('text-on-surface-variant');
                        feedback.classList.add('text-primary');
                    }
                });
            });
        })();
    </script>
@endpush
