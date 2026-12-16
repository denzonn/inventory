{{-- Tombol aksi POST (setujui/tutup/batal...) gaya desain. $route, $icon, $label, $class, $confirm opsional. --}}
<form method="POST" action="{{ $route }}" @isset($confirm) data-confirm="{{ $confirm }}" @endisset class="contents">
    @csrf
    <button type="submit" class="{{ $class }}">
        <span class="material-symbols-outlined icon-16" aria-hidden="true">{{ $icon }}</span>
        <span class="font-label text-label-sm">{{ $label }}</span>
    </button>
</form>
