{{-- Identitas perusahaan (Pengaturan Umum > Perusahaan) untuk header PDF dompdf. --}}
@php
    $logo = setting('company_logo');
    $logo = $logo && Storage::disk('public')->exists($logo)
        ? 'data:'.Storage::disk('public')->mimeType($logo).';base64,'.base64_encode(Storage::disk('public')->get($logo)) : null;
@endphp
@if ($logo)
    <img src="{{ $logo }}" alt="Logo" style="height: 32px; margin-bottom: 4px;"><br>
@endif
@if (setting('company_address'))
    <div class="muted">{{ setting('company_address') }}</div>
@endif
@if (setting('company_npwp'))
    <div class="muted">NPWP: {{ setting('company_npwp') }}</div>
@endif
