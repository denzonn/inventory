{{-- Filter bar list dokumen: cabang, mitra (supplier/customer), bulan, cari. Submit otomatis saat berubah. --}}
@php $field = 'w-full px-3 py-1.5 rounded border border-outline bg-surface text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary'; @endphp
<form method="GET" class="p-4 border-b border-outline-variant bg-surface-container-low grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
    @if (request('status'))
        <input type="hidden" name="status" value="{{ request('status') }}">
    @endif
    <div class="md:col-span-3 flex flex-col gap-1">
        <label for="filter-cabang" class="font-label text-label-md text-on-surface-variant">Cabang</label>
        <select id="filter-cabang" data-autosubmit name="branch_id" class="{{ $field }}">
            <option value="">Semua Cabang</option>
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="md:col-span-3 flex flex-col gap-1">
        <label for="filter-party" class="font-label text-label-md text-on-surface-variant">{{ $partyLabel }}</label>
        <select id="filter-party" data-autosubmit name="party_id" class="{{ $field }}">
            <option value="">Semua {{ $partyLabel }}</option>
            @foreach ($parties as $party)
                <option value="{{ $party->id }}" @selected(request('party_id') == $party->id)>{{ $party->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="md:col-span-3 flex flex-col gap-1">
        <label for="filter-date-range" class="font-label text-label-md text-on-surface-variant">Rentang Tanggal</label>
        <div class="relative flex items-center">
            <span aria-hidden="true" class="material-symbols-outlined icon-16 text-muted absolute left-3 pointer-events-none">date_range</span>
            <input id="filter-date-range" data-autosubmit name="month" type="month" value="{{ request('month') }}" class="w-full pl-9 pr-3 py-1.5 rounded border border-outline bg-surface text-body-sm text-on-surface tabular-nums focus:border-primary focus:ring-1 focus:ring-primary">
        </div>
    </div>
    <div class="md:col-span-3 flex flex-col gap-1">
        <label for="filter-search" class="font-label text-label-md text-on-surface-variant">{{ $searchLabel }}</label>
        <div class="relative flex items-center">
            <span aria-hidden="true" class="material-symbols-outlined icon-16 text-muted absolute left-3 pointer-events-none">search</span>
            <input id="filter-search" name="search" type="search" value="{{ request('search') }}" placeholder="{{ $searchPlaceholder }}" class="w-full pl-9 pr-3 py-1.5 rounded border border-outline bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary">
        </div>
    </div>
</form>
