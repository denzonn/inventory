@extends('layouts.app', ['title' => 'Cetak Label'])

{{-- Desain: public/html/inventra_cetak_label.html. State di query string; pratinjau diperbarui via fetch (labels.preview). --}}
@use('App\Services\LabelService')

@section('content')
    @php
        $query = request()->except('page');
        $icons = ['barcode' => 'barcode', 'qr-batch' => 'qr_code_2', 'qr-rack' => 'shelves'];
        $placeholder = ['barcode' => 'Cari SKU, produk, atau barcode...', 'qr-batch' => 'Cari SKU, produk, atau batch...', 'qr-rack' => 'Cari kode atau nama lokasi rak...'][$type];
    @endphp

    <x-page-header title="Cetak Label" :breadcrumbs="['Persediaan' => null, 'Cetak Label' => null]">
        <a href="{{ route('labels.pdf', $query) }}" data-label-link="{{ route('labels.pdf') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded border border-outline bg-surface text-on-surface hover:bg-surface-container-low shadow-subtle transition-colors duration-state-change">
            <span class="material-symbols-outlined icon-16 text-primary" aria-hidden="true">picture_as_pdf</span>
            <span class="font-label text-label-md">Unduh PDF</span>
        </a>
        <a href="{{ route('labels.print', $query) }}" target="_blank" data-label-link="{{ route('labels.print') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary hover:bg-on-primary-container shadow-subtle transition-colors duration-state-change">
            <span class="material-symbols-outlined icon-16" aria-hidden="true">print</span>
            <span class="font-label text-label-md">Cetak</span>
        </a>
    </x-page-header>

    <div role="tablist" aria-label="Jenis label cetak" class="bg-surface rounded border border-outline-variant shadow-subtle px-4 pt-2 flex items-center gap-2">
        @foreach (LabelService::TYPES as $key => $label)
            <a href="{{ route('labels.index', ['type' => $key]) }}" role="tab" aria-selected="{{ $type === $key ? 'true' : 'false' }}" @class([
                'inline-flex items-center gap-2 px-3 py-2.5 border-b-2 transition-colors duration-state-change whitespace-nowrap',
                'border-primary text-primary' => $type === $key,
                'border-transparent text-on-surface-variant hover:text-on-surface' => $type !== $key,
            ])>
                <span class="material-symbols-outlined icon-18" aria-hidden="true">{{ $icons[$key] }}</span>
                <span class="font-label text-label-md">{{ $label }}</span>
            </a>
        @endforeach
    </div>

    <form id="label-form" method="GET" action="{{ route('labels.index') }}" data-preview-url="{{ route('labels.preview') }}" data-search-url="{{ route('labels.search', ['type' => $type]) }}" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <input type="hidden" name="type" value="{{ $type }}">

        <section class="lg:col-span-4 bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-outline-variant">
                <h2 class="font-headline text-headline-sm text-on-surface">Daftar Cetak</h2>
                <span class="font-label text-label-sm text-primary tabular-nums"><span data-total>{{ $total }}</span> label</span>
            </div>

            <div class="flex flex-col gap-1">
                <div class="flex items-center gap-2">
                    <label class="relative flex items-center flex-1 min-w-0">
                        <span class="sr-only font-label text-label-md">Cari dan tambah item</span>
                        <span aria-hidden="true" class="material-symbols-outlined icon-18 text-muted absolute left-2.5 pointer-events-none">search</span>
                        <input type="search" data-label-search list="label-options" autocomplete="off" placeholder="{{ $placeholder }}" class="w-full pl-8 pr-3 py-1.5 rounded border border-outline bg-surface-container-low font-body text-body-sm text-on-surface placeholder:text-muted focus:bg-surface focus:border-primary focus:ring-1 focus:ring-primary">
                        <datalist id="label-options"></datalist>
                    </label>
                    <button type="button" data-label-add aria-label="Tambah item ke daftar cetak" class="inline-flex items-center justify-center w-9 h-9 rounded bg-primary-container text-primary hover:bg-primary hover:text-on-primary transition-colors duration-state-change shrink-0">
                        <span class="material-symbols-outlined icon-18" aria-hidden="true">add</span>
                    </button>
                </div>
                <span data-label-error role="alert" class="hidden font-body text-body-sm text-status-rejected"></span>
            </div>

            <div data-label-list class="flex flex-col gap-2.5">
                @foreach ($labels as $label)
                    @include('labels._item', ['id' => $label['id'], 'title' => $label['title'], 'code' => $type === 'barcode' ? $label['caption'] : $label['code'], 'qty' => $label['qty']])
                @endforeach
                <p data-label-empty @class(['font-body text-body-sm text-muted text-center py-4', 'hidden' => $labels->isNotEmpty()])>Belum ada item. Cari lalu tambahkan ke daftar cetak.</p>
            </div>

            <div class="pt-3 border-t border-outline-variant flex items-center justify-between">
                <span class="font-body text-body-sm text-muted">Estimasi kertas</span>
                <span data-estimate class="font-label text-label-md text-on-surface tabular-nums">{{ $size === 'a4' ? max(1, (int) ceil($total / 30)).' lembar (A4 3×10)' : $total.' label (roll '.str_replace('x', '×', $size).' mm)' }}</span>
            </div>
        </section>

        <section class="lg:col-span-3 bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col gap-4">
            <div class="pb-3 border-b border-outline-variant">
                <h2 class="font-headline text-headline-sm text-on-surface">Pengaturan</h2>
            </div>

            <div class="flex flex-col gap-2">
                <span class="font-label text-label-sm text-muted uppercase tracking-wider">Ukuran Label</span>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (LabelService::SIZES as $key => [$w, $h, $name, $hint])
                        @php $on = $size === $key; @endphp
                        <label data-size-option @class(['flex flex-col p-2.5 rounded border cursor-pointer', 'border-primary bg-primary-container/50' => $on, 'border-outline bg-surface hover:bg-surface-container-low' => ! $on])>
                            <div class="flex items-center gap-1.5">
                                <input type="radio" name="size" value="{{ $key }}" @checked($on) class="text-primary focus:ring-primary">
                                <span @class(['font-label text-label-md tabular-nums', 'text-primary' => $on, 'text-on-surface' => ! $on])>{{ $name }}</span>
                            </div>
                            <span @class(['font-body text-body-sm pl-5', 'text-on-primary-container' => $on, 'text-muted' => ! $on])>{{ $hint }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col gap-2.5 pt-2 border-t border-outline-variant">
                <span class="font-label text-label-sm text-muted uppercase tracking-wider">Konten Label</span>
                @foreach (['name' => 'Tampilkan Nama Produk', 'price' => 'Tampilkan Harga', 'sku' => 'Tampilkan SKU', 'expiry' => 'Tampilkan Expired'] as $key => $label)
                    <label class="flex items-center justify-between gap-2 cursor-pointer py-1">
                        <span class="font-body text-body-sm text-on-surface">{{ $label }}</span>
                        <input type="hidden" name="show_{{ $key }}" value="0">
                        <input type="checkbox" name="show_{{ $key }}" value="1" @checked($show[$key]) class="rounded border-outline text-primary focus:ring-primary">
                    </label>
                @endforeach
            </div>
        </section>

        <section id="label-preview" class="lg:col-span-5 bg-surface rounded border border-outline-variant shadow-subtle p-4 flex flex-col gap-3">
            @include('labels._preview')
        </section>
    </form>
@endsection

@push('scripts')
    <template id="label-item-template">
        @include('labels._item', ['id' => '__ID__', 'title' => '__TITLE__', 'code' => '__CODE__', 'qty' => 1])
    </template>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('label-form');
            const list = form.querySelector('[data-label-list]');
            const search = form.querySelector('[data-label-search]');
            const datalist = document.getElementById('label-options');
            const error = form.querySelector('[data-label-error]');
            const preview = document.getElementById('label-preview');
            const template = document.getElementById('label-item-template').innerHTML;
            const esc = (v) => String(v).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
            let found = {};
            let timer;

            const query = () => new URLSearchParams(new FormData(form)).toString();
            const refresh = () => {
                const total = [...list.querySelectorAll('[data-label-qty]')].reduce((s, i) => s + (parseInt(i.value, 10) || 0), 0);
                const size = form.querySelector('input[name=size]:checked').value;
                form.querySelector('[data-total]').textContent = total;
                form.querySelector('[data-estimate]').textContent = size === 'a4'
                    ? `${Math.max(1, Math.ceil(total / 30))} lembar (A4 3×10)`
                    : `${total} label (roll ${size.replace('x', '×')} mm)`;
                list.querySelector('[data-label-empty]').classList.toggle('hidden', !!list.querySelector('[data-label-row]'));
                document.querySelectorAll('[data-label-link]').forEach((a) => { a.href = a.dataset.labelLink + '?' + query(); });
                history.replaceState(null, '', form.action + '?' + query());
                clearTimeout(timer);
                timer = setTimeout(async () => {
                    const res = await fetch(form.dataset.previewUrl + '?' + query(), { headers: { Accept: 'text/html' } });
                    if (res.ok) preview.innerHTML = await res.text();
                }, 250);
            };

            const add = () => {
                const item = found[search.value.trim()];
                error.classList.toggle('hidden', !!item);
                if (!item) {
                    error.textContent = 'Pilih item dari daftar saran pencarian.';
                    return;
                }
                const existing = list.querySelector(`[data-label-row="${item.id}"] [data-label-qty]`);
                if (existing) {
                    existing.value = (parseInt(existing.value, 10) || 0) + 1;
                } else {
                    const html = template.replaceAll('__ID__', esc(item.id)).replaceAll('__TITLE__', esc(item.title)).replaceAll('__CODE__', esc(item.code));
                    list.querySelector('[data-label-empty]').insertAdjacentHTML('beforebegin', html);
                }
                search.value = '';
                refresh();
            };

            search.addEventListener('input', (e) => {
                if (!e.inputType || e.inputType === 'insertReplacementText') return add();
                clearTimeout(search.timer);
                if (search.value.trim().length < 2) return;
                search.timer = setTimeout(async () => {
                    const res = await fetch(form.dataset.searchUrl + '&q=' + encodeURIComponent(search.value.trim()), { headers: { Accept: 'application/json' } });
                    const items = await res.json();
                    found = Object.fromEntries(items.map((i) => [i.code, i]));
                    datalist.replaceChildren(...items.map((i) => Object.assign(document.createElement('option'), { value: i.code, label: i.title })));
                }, 250);
            });
            search.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    add();
                }
            });
            form.querySelector('[data-label-add]').addEventListener('click', add);
            list.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-label-remove]');
                if (btn) {
                    btn.closest('[data-label-row]').remove();
                    refresh();
                }
            });
            form.addEventListener('submit', (e) => e.preventDefault());
            form.addEventListener('change', (e) => {
                if (e.target === search) return;
                form.querySelectorAll('[data-size-option]').forEach((label) => {
                    const on = label.querySelector('input').checked;
                    ['border-primary', 'bg-primary-container/50'].forEach((c) => label.classList.toggle(c, on));
                    ['border-outline', 'bg-surface', 'hover:bg-surface-container-low'].forEach((c) => label.classList.toggle(c, !on));
                    const [name, hint] = label.querySelectorAll('.font-label, .font-body');
                    name.classList.toggle('text-primary', on);
                    name.classList.toggle('text-on-surface', !on);
                    hint.classList.toggle('text-on-primary-container', on);
                    hint.classList.toggle('text-muted', !on);
                });
                refresh();
            });
            list.addEventListener('input', refresh);
            refresh();
        });
    </script>
@endpush
