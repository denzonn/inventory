{{-- Toggle switch desain (role=switch). Nilai dikirim lewat hidden input 1/0; perilaku di resources/js/app.js [data-switch]. --}}
@props(['name', 'checked' => false, 'label'])
@php $checked = (bool) old($name, $checked); @endphp
<button type="button" role="switch" data-switch aria-checked="{{ $checked ? 'true' : 'false' }}" aria-label="{{ $label }}" {{ $attributes->class([
    'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-state-change focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2',
    'bg-primary' => $checked,
    'bg-outline' => ! $checked,
]) }}>
    <span @class(['switch-knob pointer-events-none inline-block h-5 w-5 rounded-full bg-surface shadow-subtle transition-transform duration-state-change', 'translate-x-5' => $checked, 'translate-x-0' => ! $checked])></span>
    <input type="hidden" name="{{ $name }}" value="{{ $checked ? 1 : 0 }}">
</button>
