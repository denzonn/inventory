{{-- Tab status + jumlah (inventra_purchase_order.html / inventra_sales_order.html). $tabs = Enum::tabs(), $counts = [status => total]. --}}
@php
    $chips = [
        'draft' => 'bg-surface-container text-on-surface-variant',
        'pending' => 'bg-status-pending-bg text-status-pending',
        'secondary' => 'bg-secondary-container text-on-secondary-container',
        'progress' => 'bg-status-progress-bg text-status-progress',
        'approved' => 'bg-status-approved-bg text-status-approved',
    ];
@endphp
<div class="px-4 pt-2 border-b border-outline-variant">
    <div role="tablist" aria-label="{{ $label }}" class="flex flex-wrap items-center gap-1">
        @foreach ([['', 'Semua', null], ...$tabs] as [$value, $text, $variant])
            @php
                $active = (string) request('status') === $value;
                $count = $value === '' ? $counts->sum() : collect(explode(',', $value))->sum(fn ($s) => $counts[$s] ?? 0);
            @endphp
            <a href="{{ request()->fullUrlWithQuery(['status' => $value ?: null, 'page' => null]) }}" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" @class([
                'inline-flex items-center gap-1.5 px-2.5 py-2 border-b-2 transition-colors duration-state-change whitespace-nowrap',
                'border-primary text-primary' => $active,
                'border-transparent text-on-surface-variant hover:text-on-surface' => ! $active,
            ])>
                <span class="font-label text-label-md">{{ $text }}</span>
                <span class="inline-flex items-center px-1.5 py-0.5 rounded-full {{ $variant ? $chips[$variant] : 'bg-primary-container text-on-primary-container' }}">
                    <span class="font-label text-label-sm tabular-nums">{{ $count }}</span>
                </span>
            </a>
        @endforeach
    </div>
</div>
