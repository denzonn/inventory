{{-- Field teks gaya desain (inventra_masuk.html). Password otomatis dapat tombol tampil/sembunyi. --}}
@props(['name', 'label', 'type' => 'text'])

<div class="flex flex-col gap-1.5">
    <label for="{{ $name }}" class="font-label text-label-md text-on-surface">{{ $label }}</label>
    <div class="relative flex items-center">
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type !== 'password') value="{{ old($name, $attributes->get('value')) }}" @endif
            {{ $attributes->except('value')->class([
                'w-full py-2 rounded border bg-surface text-body-sm text-on-surface placeholder:text-muted focus:border-primary focus:ring-1 focus:ring-primary',
                'pl-3 pr-10' => $type === 'password',
                'px-3' => $type !== 'password',
                'border-status-rejected' => $errors->has($name),
                'border-outline' => ! $errors->has($name),
            ]) }}>
        @if ($type === 'password')
            <button type="button" data-toggle-password="{{ $name }}" aria-label="Tampilkan atau sembunyikan password" aria-pressed="false" class="absolute right-2 inline-flex items-center justify-center w-7 h-7 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change">
                <span class="material-symbols-outlined ms-18" aria-hidden="true">visibility</span>
            </button>
        @endif
    </div>
    <x-error :name="$name" />
</div>
