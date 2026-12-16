{{-- Pembuka form dokumen stok (ditutup _form-close). class="contents" agar isi tetap jadi anak flex <main>. --}}
<form id="doc-form" method="POST" action="{{ $doc->exists ? route($direction->route('update'), $doc) : route($direction->route('store')) }}"
    @if ($direction === \App\Enums\StockDirection::Out) enctype="multipart/form-data" @endif
    class="contents" data-stock-form="{{ $direction->value }}" data-row-url="{{ route($direction->route('row')) }}" data-products-url="{{ route('stocks.products') }}">
    @csrf
    @if ($doc->exists)
        @method('PUT')
    @endif
