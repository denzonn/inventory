@extends('layouts.app', ['title' => $opname->number])

{{-- Desain: public/html/inventra_opname_opn_jkt_2026_12_0003.html --}}
@use('App\Enums\OpnameStatus')

@section('content')
    @php
        $total = $items->count();
        $counted = $total - ($states['uncounted'] ?? 0);
        $pct = $total ? (int) floor($counted * 100 / $total) : 0;
        $diffValue = $items->sum(fn ($i) => (float) $i->diffValue());
        $signed = fn ($v, $fmt) => ($v > 0 ? '+' : ($v < 0 ? '-' : '')).$fmt(abs($v));
        $tone = fn ($v) => $v < 0 ? 'text-status-rejected' : ($v > 0 ? 'text-status-approved' : 'text-muted');
        $lastSaved = $items->max('counted_at');
        $initials = fn ($name) => collect(explode(' ', $name))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
        $short = fn ($name) => collect(explode(' ', $name))->pipe(fn ($w) => $w->first().($w->count() > 1 ? ' '.mb_substr($w->get(1), 0, 1).'.' : ''));
        $tabs = [
            'all' => ['Semua', 'bg-primary-container text-on-primary-container', $total],
            'uncounted' => ['Belum Dihitung', 'bg-surface-container text-on-surface-variant', $states['uncounted'] ?? 0],
            'match' => ['Sesuai', 'bg-status-approved-bg text-status-approved', $states['match'] ?? 0],
            'diff' => ['Selisih', 'bg-status-rejected-bg text-status-rejected', $states['diff'] ?? 0],
        ];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1">
            <x-breadcrumb :items="['Persediaan' => null, 'Stock Opname' => route('stock-opnames.index'), $opname->number => null]" />
            <h1 id="page-title" class="font-headline text-headline-lg text-on-surface">Opname {{ $opname->number }} — {{ $opname->warehouse->name }}</h1>
        </div>
        <x-status-badge :variant="$opname->status->variant()" class="py-1">{{ $opname->status->label() }}</x-status-badge>
    </div>

    @include('stock-adjustments._alert')

    @if ($opname->freeze && in_array($opname->status, OpnameStatus::freezing(), true))
        <div role="status" class="flex items-center gap-3 px-4 py-3 rounded border border-outline-variant bg-status-pending-bg text-status-pending">
            <span class="material-symbols-outlined icon-18 shrink-0" aria-hidden="true">lock</span>
            <span class="font-label text-label-md">Transaksi gudang dibekukan sejak {{ $opname->snapshot_at->translatedFormat('d M Y H:i') }}</span>
        </div>
    @elseif ($opname->status === OpnameStatus::Draft)
        <div role="status" class="flex items-center gap-3 px-4 py-3 rounded border border-outline-variant bg-primary-container text-on-primary-container">
            <span class="material-symbols-outlined icon-18 text-primary shrink-0" aria-hidden="true">info</span>
            <span class="font-label text-label-md">Sesi belum dimulai. Snapshot qty sistem diambil saat opname dimulai{{ $opname->freeze ? ' dan transaksi gudang akan dibekukan' : '' }}.</span>
        </div>
    @endif

    <section aria-label="Ringkasan opname" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
        <div class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col justify-between gap-2">
            <span class="font-label text-label-sm text-muted uppercase tracking-wider">Total Item</span>
            <span class="font-headline text-headline-lg text-on-surface tabular-nums">{{ $items->unique('product_id')->count() }} SKU</span>
        </div>
        <div class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="font-label text-label-sm text-muted uppercase tracking-wider">Sudah Dihitung</span>
                <span class="font-label text-label-sm text-primary tabular-nums">{{ $pct }}%</span>
            </div>
            <div class="flex flex-col gap-1.5">
                <span class="font-headline text-headline-lg text-on-surface tabular-nums">{{ $counted }} / {{ $total }}</span>
                <div class="w-full h-1.5 rounded-full bg-surface-container overflow-hidden">
                    <div class="h-full bg-primary rounded-full" style="width: {{ $pct }}%"></div>
                </div>
            </div>
        </div>
        <div class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col justify-between gap-2">
            <span class="font-label text-label-sm text-muted uppercase tracking-wider">Item Selisih</span>
            <span @class(['font-headline text-headline-lg tabular-nums', 'text-status-pending' => $states['diff'] ?? 0, 'text-on-surface' => ! ($states['diff'] ?? 0)])>{{ $states['diff'] ?? 0 }} item</span>
        </div>
        <div class="bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col justify-between gap-2">
            <span class="font-label text-label-sm text-muted uppercase tracking-wider">Nilai Selisih (Rp)</span>
            <span class="font-headline text-headline-lg {{ $diffValue == 0 ? 'text-on-surface' : $tone($diffValue) }} tabular-nums">{{ $signed($diffValue, fn ($v) => rupiah($v)) }}</span>
        </div>
    </section>

    <form id="count-form" method="POST" action="{{ route('stock-opnames.count', $opname) }}" class="contents">
        @csrf
        <section class="bg-surface rounded border border-outline-variant shadow-subtle overflow-hidden">
            <div class="px-4 pt-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
                <div role="tablist" aria-label="Filter item opname" class="flex items-center gap-1">
                    @foreach ($tabs as $key => [$label, $chip, $count])
                        <button type="button" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-opn-tab="{{ $key }}" @class([
                            'opn-tab inline-flex items-center gap-1.5 px-3 py-2 border-b-2 transition-colors duration-state-change whitespace-nowrap',
                            'border-primary text-primary' => $loop->first,
                            'border-transparent text-on-surface-variant hover:text-on-surface' => ! $loop->first,
                        ])>
                            <span class="font-label text-label-md">{{ $label }}</span>
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full {{ $chip }}">
                                <span class="font-label text-label-sm tabular-nums">{{ $count }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
                @if ($counterNames->isNotEmpty())
                    <span class="font-body text-body-sm text-muted pb-2">Petugas: {{ $counterNames->join(', ') }}</span>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-outline-variant bg-surface-container-low">
                            @foreach (['Lokasi', 'Produk', 'Batch', 'Expired', 'Qty Sistem', 'Qty Fisik', 'Selisih', 'Nilai Selisih', 'Dihitung Oleh', 'Catatan'] as $th)
                                <th @class(['px-2 py-2.5 font-label text-label-sm text-muted uppercase tracking-wider', 'whitespace-nowrap' => ! in_array($th, ['Produk', 'Catatan']), 'text-right' => in_array($th, ['Qty Sistem', 'Qty Fisik', 'Selisih', 'Nilai Selisih'])])>{{ $th }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse ($items as $item)
                            @php
                                $state = $item->state();
                                $diff = (float) $item->qty_diff;
                                $value = (float) $item->diffValue();
                            @endphp
                            <tr data-opn-row="{{ $state }}" @class(['transition-colors duration-state-change', 'bg-status-rejected-bg/15 hover:bg-status-rejected-bg/25' => $diff < 0, 'hover:bg-surface-container-low' => $diff >= 0])>
                                <td class="px-2 py-2.5 font-mono text-mono-sm text-on-surface-variant whitespace-nowrap">{{ $item->location?->code ?? '—' }}</td>
                                <td class="px-2 py-2.5">
                                    <div class="flex flex-col">
                                        <span class="font-label text-label-md text-on-surface">{{ $item->product->name }}</span>
                                        <span class="font-mono text-mono-sm text-primary">{{ $item->product->sku }}</span>
                                    </div>
                                </td>
                                @if ($item->batch)
                                    <td class="px-2 py-2.5 font-mono text-mono-sm text-on-surface-variant whitespace-nowrap">{{ $item->batch->batch_no }}</td>
                                    <td class="px-2 py-2.5 font-body text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">{{ $item->batch->expired_at?->translatedFormat('d M Y') ?? '—' }}</td>
                                @else
                                    <td class="px-2 py-2.5 font-body text-body-sm text-muted whitespace-nowrap">—</td>
                                    <td class="px-2 py-2.5 font-body text-body-sm text-muted whitespace-nowrap">—</td>
                                @endif
                                <td class="px-2 py-2.5 font-body text-body-sm text-on-surface text-right tabular-nums whitespace-nowrap">{{ qty($item->qty_system) }}</td>
                                <td class="px-2 py-2.5 text-right">
                                    @if ($canCount)
                                        {{-- name diisi JS saat diubah: hanya baris yang berubah dikirim (aman untuk banyak penghitung & max_input_vars). --}}
                                        <input type="number" data-name="counts[{{ $item->id }}][qty]" min="0" step="any" aria-label="Qty Fisik {{ $item->product->name }}" placeholder="—" value="{{ $item->qty_counted !== null ? (float) $item->qty_counted : '' }}" class="w-16 px-2 py-1 rounded border border-outline bg-surface font-body text-body-sm text-on-surface text-right tabular-nums placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                                    @else
                                        <span class="font-label text-label-md text-on-surface tabular-nums">{{ $item->qty_counted !== null ? qty($item->qty_counted) : '—' }}</span>
                                    @endif
                                </td>
                                @if ($state === 'uncounted')
                                    <td class="px-2 py-2.5 font-body text-body-sm text-muted text-right whitespace-nowrap">—</td>
                                    <td class="px-2 py-2.5 font-body text-body-sm text-muted text-right whitespace-nowrap">—</td>
                                    <td class="px-2 py-2.5 font-body text-body-sm text-muted whitespace-nowrap">Belum dihitung</td>
                                @else
                                    <td @class(['px-2 py-2.5 text-right tabular-nums whitespace-nowrap', $diff ? 'font-label text-label-md '.$tone($diff) : 'font-body text-body-sm text-muted'])>{{ $signed($diff, fn ($v) => qty($v)) }}</td>
                                    <td @class(['px-2 py-2.5 text-right tabular-nums whitespace-nowrap', $value ? 'font-label text-label-md '.$tone($value) : 'font-body text-body-sm text-muted'])>{{ $signed($value, fn ($v) => rupiah($v)) }}</td>
                                    <td class="px-2 py-2.5 whitespace-nowrap">
                                        <div class="flex items-center gap-1.5">
                                            <span @class(['inline-flex items-center justify-center w-6 h-6 rounded-full font-label text-label-sm shrink-0', 'bg-primary-container text-on-primary-container' => $item->counted_via === 'mobile', 'bg-surface-container text-on-surface-variant' => $item->counted_via !== 'mobile'])>{{ $initials($item->counter?->name ?? '?') }}</span>
                                            <div class="flex flex-col">
                                                <span class="font-label text-label-sm text-on-surface">{{ $short($item->counter?->name ?? '—') }}</span>
                                                @if ($item->counted_via === 'mobile')
                                                    <span class="inline-flex items-center gap-0.5 text-on-secondary-container">
                                                        <span class="material-symbols-outlined icon-14" aria-hidden="true">smartphone</span>
                                                        <span class="font-label text-label-sm">via Mobile</span>
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                @endif
                                <td class="px-2 py-2.5 font-body text-body-sm text-on-surface-variant">
                                    @if ($canCount)
                                        <input type="text" data-name="counts[{{ $item->id }}][notes]" maxlength="255" aria-label="Catatan {{ $item->product->name }}" placeholder="—" value="{{ $item->notes }}" class="w-full min-w-32 px-2 py-1 rounded border border-outline bg-surface font-body text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
                                    @else
                                        <span @class(['text-muted' => ! $item->notes])>{{ $item->notes ?: '—' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-empty-row :colspan="10">{{ $opname->status === OpnameStatus::Draft ? 'Item opname muncul setelah sesi dimulai (snapshot stok).' : 'Tidak ada stok dalam cakupan opname ini.' }}</x-empty-row>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </form>

    @include('approvals._timeline', ['doc' => $opname])

    <footer class="sticky bottom-0 z-10 bg-surface rounded border border-outline-variant shadow-subtle px-5 py-3.5 flex flex-wrap items-center justify-between gap-4">
        <span class="font-body text-body-sm text-on-surface-variant tabular-nums">
            @if ($opname->status === OpnameStatus::Posted)
                Diposting {{ $opname->posted_at->translatedFormat('d M Y, H:i') }} oleh {{ $opname->poster?->name ?? '—' }}
            @else
                Terakhir disimpan: {{ $lastSaved ? \Illuminate\Support\Carbon::parse($lastSaved)->translatedFormat('d M Y, H:i').' WIB' : '—' }}
            @endif
        </span>

        <div class="flex flex-wrap items-center gap-2.5">
            @if ($canManage && in_array($opname->status, [OpnameStatus::Draft, OpnameStatus::InProgress], true))
                <button type="submit" form="cancel-form" class="inline-flex items-center gap-1.5 px-4 py-2 rounded text-status-rejected hover:bg-status-rejected-bg transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">block</span>
                    <span class="font-label text-label-md">Batalkan</span>
                </button>
            @endif
            @if ($opname->status === OpnameStatus::Draft && $canManage)
                <button type="submit" form="start-form" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">play_arrow</span>
                    <span class="font-label text-label-md">Mulai Opname</span>
                </button>
            @endif
            @if ($canCount)
                <button type="submit" form="count-form" class="inline-flex items-center gap-1.5 px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16 text-on-surface-variant" aria-hidden="true">save</span>
                    <span class="font-label text-label-md">Simpan</span>
                </button>
            @endif
            @if ($canCount && $canManage)
                <button type="submit" form="count-form" name="action" value="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded border border-primary bg-surface text-primary hover:bg-primary-container transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">send</span>
                    <span class="font-label text-label-md">Selesai &amp; Ajukan Approval</span>
                </button>
            @endif
            @if ($opname->status === OpnameStatus::Approved && $canManage)
                <button type="submit" form="post-form" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16" aria-hidden="true">fact_check</span>
                    <span class="font-label text-label-md">Posting Penyesuaian</span>
                </button>
            @endif
            @if (! $canCount && ! ($canManage && $opname->status === OpnameStatus::Draft))
                <a href="{{ route('stock-opnames.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low transition-colors duration-state-change">
                    <span class="material-symbols-outlined icon-16 text-on-surface-variant" aria-hidden="true">arrow_back</span>
                    <span class="font-label text-label-md">Kembali ke Daftar</span>
                </a>
            @endif
        </div>
    </footer>

    @if ($canManage)
        <form id="start-form" method="POST" action="{{ route('stock-opnames.start', $opname) }}" class="hidden" data-confirm="Mulai opname? Snapshot stok diambil sekarang.">@csrf</form>
        <form id="post-form" method="POST" action="{{ route('stock-opnames.post', $opname) }}" class="hidden" data-confirm="Posting penyesuaian opname {{ $opname->number }}? Selisih akan mengubah stok dan tidak bisa diubah lagi.">@csrf</form>
        <form id="cancel-form" method="POST" action="{{ route('stock-opnames.cancel', $opname) }}" class="hidden" data-confirm="Batalkan opname {{ $opname->number }}?">@csrf</form>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tabs = document.querySelectorAll('.opn-tab');
            const rows = document.querySelectorAll('tbody tr[data-opn-row]');
            tabs.forEach((tab) => tab.addEventListener('click', () => {
                const filter = tab.dataset.opnTab;
                tabs.forEach((t) => {
                    const active = t === tab;
                    t.setAttribute('aria-selected', String(active));
                    t.classList.toggle('border-primary', active);
                    t.classList.toggle('text-primary', active);
                    t.classList.toggle('border-transparent', !active);
                    t.classList.toggle('text-on-surface-variant', !active);
                });
                rows.forEach((row) => { row.hidden = filter !== 'all' && row.dataset.opnRow !== filter; });
            }));
            // Baris yang diubah ikut terkirim (qty + catatan baris itu).
            document.querySelectorAll('#count-form [data-name]').forEach((input) => input.addEventListener('input', () => {
                input.closest('tr').querySelectorAll('[data-name]').forEach((el) => { el.name = el.dataset.name; });
            }));
        });
    </script>
@endpush
