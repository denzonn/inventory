</form>
@if ($doc->exists && $canCancel)
    <form id="cancel-form" method="POST" action="{{ route($direction->route('cancel'), $doc) }}" data-confirm="Batalkan dokumen {{ $doc->number }}?" class="hidden">
        @csrf
    </form>
@endif
@push('scripts')
    @include('stock-adjustments._script')
@endpush
