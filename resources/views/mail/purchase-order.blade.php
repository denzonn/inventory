Yth. {{ $po->supplier->contact_person ?: $po->supplier->name }},

Terlampir Purchase Order {{ $po->number }} tertanggal {{ $po->order_date->translatedFormat('d F Y') }} senilai {{ rupiah($po->total) }}.
@if ($po->expected_date)
Mohon barang dikirim ke {{ $po->warehouse->name }} paling lambat {{ $po->expected_date->translatedFormat('d F Y') }}.
@endif

Terima kasih,
{{ setting('company_name') }}
