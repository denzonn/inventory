@extends('layouts.app', ['title' => 'Pengaturan Umum'])

{{-- Desain: public/html/inventra_pengaturan_umum.html (tab Perusahaan/Notifikasi/Perangkat Mobile mengikuti pola panel Persediaan). --}}
@section('content')
    @php
        $tabs = [
            'perusahaan' => ['business', 'Perusahaan'],
            'penomoran' => ['tag', 'Penomoran Dokumen'],
            'persediaan' => ['inventory', 'Persediaan'],
            'notifikasi' => ['notifications_active', 'Notifikasi'],
            'mobile' => ['smartphone', 'Perangkat Mobile'],
        ];
        $tab = array_key_exists($tab, $tabs) ? $tab : 'persediaan';
        $field = 'rounded border border-outline bg-surface px-3 py-1.5 font-body text-body-sm text-on-surface focus:border-primary focus:ring-1 focus:ring-primary';
        $yearly = old('document_reset', $values['document_reset']) === 'yearly';
    @endphp

    <!-- Page Header -->
    <x-page-header title="Pengaturan Umum" :breadcrumbs="['Pengaturan' => null, 'Pengaturan Umum' => null]" description="Konfigurasi identitas perusahaan, format penomoran dokumen, kebijakan persediaan, dan notifikasi sistem." />

    @if ($errors->any())
        <div role="alert" class="flex items-center gap-2 px-4 py-3 rounded border border-status-rejected/30 bg-status-rejected-bg text-status-rejected text-body-sm">
            <span class="material-symbols-outlined ms-18" aria-hidden="true">error</span>{{ $errors->first() }}
        </div>
    @endif

    <!-- Two-Column Layout: Left Vertical Tabs + Right Settings Panels -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- Left Vertical Tabs -->
        <aside aria-label="Kategori Pengaturan" data-tabs class="lg:col-span-3 bg-surface border border-outline-variant rounded-lg p-2 shadow-subtle flex flex-col gap-1">
            @foreach ($tabs as $key => [$icon, $label])
                <button type="button" data-tab-target="sec-{{ $key }}" data-settings-tab="{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                    data-on="bg-primary-container text-primary" data-off="text-on-surface-variant hover:bg-surface-container hover:text-on-surface"
                    @class(['settings-tab text-left px-3 py-2.5 rounded flex items-center gap-2.5 transition-colors duration-state-change', 'bg-primary-container text-primary' => $tab === $key, 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface' => $tab !== $key])>
                    <span class="material-symbols-outlined icon-18 shrink-0" aria-hidden="true">{{ $icon }}</span>
                    <span class="font-label text-label-md">{{ $label }}</span>
                </button>
            @endforeach
        </aside>

        <!-- Right Settings Content -->
        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="lg:col-span-9 flex flex-col gap-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="tab" id="settings-tab-input" value="{{ $tab }}">

            <!-- Tab Content: Perusahaan -->
            <section id="sec-perusahaan" aria-label="Pengaturan Perusahaan" class="bg-surface border border-outline-variant rounded-lg shadow-subtle flex flex-col" @if ($tab !== 'perusahaan') hidden @endif>
                <div class="px-5 py-4 border-b border-outline-variant flex items-center justify-between gap-2">
                    <div class="flex flex-col">
                        <h2 class="font-headline text-headline-sm text-on-surface">Perusahaan</h2>
                        <span class="font-body text-body-sm text-muted">Identitas perusahaan yang tampil di kop dokumen PDF (PO, surat jalan, laporan).</span>
                    </div>
                </div>
                <div class="p-5 flex flex-col gap-4 divide-y divide-outline-variant">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <label for="company_name" class="flex flex-col">
                            <span class="font-label text-label-md text-on-surface">Nama Perusahaan</span>
                            <span class="font-body text-body-sm text-muted">Nama resmi badan usaha</span>
                        </label>
                        <input id="company_name" name="company_name" type="text" required value="{{ old('company_name', $values['company_name']) }}" class="w-80 {{ $field }}">
                    </div>
                    <div class="pt-4 flex flex-wrap items-start justify-between gap-4">
                        <label for="company_address" class="flex flex-col">
                            <span class="font-label text-label-md text-on-surface">Alamat</span>
                            <span class="font-body text-body-sm text-muted">Alamat kantor pusat</span>
                        </label>
                        <textarea id="company_address" name="company_address" rows="3" class="w-80 {{ $field }}">{{ old('company_address', $values['company_address']) }}</textarea>
                    </div>
                    <div class="pt-4 flex flex-wrap items-center justify-between gap-4">
                        <label for="company_npwp" class="flex flex-col">
                            <span class="font-label text-label-md text-on-surface">NPWP</span>
                            <span class="font-body text-body-sm text-muted">Nomor Pokok Wajib Pajak perusahaan</span>
                        </label>
                        <input id="company_npwp" name="company_npwp" type="text" value="{{ old('company_npwp', $values['company_npwp']) }}" placeholder="00.000.000.0-000.000" class="w-80 font-mono {{ $field }}">
                    </div>
                    <div class="pt-4 flex flex-wrap items-center justify-between gap-4">
                        <label for="company_logo" class="flex flex-col">
                            <span class="font-label text-label-md text-on-surface">Logo</span>
                            <span class="font-body text-body-sm text-muted">PNG/JPG maks. 1 MB, tampil di kop PDF</span>
                        </label>
                        <div class="flex items-center gap-3">
                            @if ($values['company_logo'])
                                <img src="{{ Storage::disk('public')->url($values['company_logo']) }}" alt="Logo perusahaan" class="h-10 w-auto rounded border border-outline-variant">
                                <label class="inline-flex items-center gap-1.5 font-body text-body-sm text-on-surface-variant">
                                    <input type="hidden" name="remove_logo" value="0">
                                    <input type="checkbox" name="remove_logo" value="1" class="rounded border-outline text-primary focus:ring-primary"> Hapus
                                </label>
                            @endif
                            <input id="company_logo" name="company_logo" type="file" accept="image/png,image/jpeg" class="font-body text-body-sm text-on-surface-variant">
                        </div>
                    </div>
                </div>
                @include('settings._save')
            </section>

            <!-- Tab Content: Penomoran Dokumen -->
            <section id="sec-penomoran" aria-label="Penomoran Dokumen" class="bg-surface border border-outline-variant rounded-lg shadow-subtle overflow-hidden" @if ($tab !== 'penomoran') hidden @endif>
                <div class="px-5 py-4 border-b border-outline-variant flex items-center justify-between gap-2">
                    <div class="flex flex-col">
                        <h2 class="font-headline text-headline-sm text-on-surface">Penomoran Dokumen</h2>
                        <span class="font-body text-body-sm text-muted">Pratinjau format kode otomatis untuk setiap dokumen transaksi.</span>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-primary-container text-primary">
                        <span class="font-label text-label-sm">Pratinjau</span>
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface-container-low border-b border-outline-variant">
                            <tr>
                                <th class="px-3 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Tipe Dokumen</th>
                                <th class="px-3 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Format</th>
                                <th class="px-3 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Contoh</th>
                                <th class="px-3 py-2.5 font-label text-label-sm text-on-surface-variant uppercase tracking-wider">Reset</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            @foreach (\App\Http\Controllers\SettingController::DOCUMENTS as $prefix => $label)
                                <tr>
                                    <td class="px-3 py-2.5 font-label text-label-md text-on-surface">{{ $label }}</td>
                                    <td class="px-3 py-2.5 font-mono text-mono-sm text-on-surface-variant">{{ $prefix }}/{CABANG}/{YYYY}/{MM}/{NNNN}</td>
                                    <td class="px-3 py-2.5 font-mono text-mono-sm text-primary tabular-nums">{{ $prefix }}/{{ $branchCode }}/{{ now()->format('Y/m') }}/0001</td>
                                    <td class="px-3 py-2.5"><span @class(['inline-flex items-center px-2 py-0.5 rounded-full font-label text-label-sm', 'bg-secondary-container text-on-secondary-container' => $yearly, 'bg-surface-container text-on-surface-variant' => ! $yearly])>{{ $yearly ? 'Tahunan' : 'Bulanan' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-5 border-t border-outline-variant flex flex-wrap items-center justify-between gap-4">
                    <label for="document_reset" class="flex flex-col">
                        <span class="font-label text-label-md text-on-surface">Reset Nomor Urut</span>
                        <span class="font-body text-body-sm text-muted">Berlaku untuk semua dokumen; nomor tidak pernah dobel saat diganti</span>
                    </label>
                    <select id="document_reset" name="document_reset" class="w-48 {{ $field }}">
                        <option value="monthly" @selected(! $yearly)>Bulanan</option>
                        <option value="yearly" @selected($yearly)>Tahunan</option>
                    </select>
                </div>
                @include('settings._save')
            </section>

            <!-- Tab Content: Persediaan -->
            <section id="sec-persediaan" aria-label="Pengaturan Persediaan" class="bg-surface border border-outline-variant rounded-lg shadow-subtle flex flex-col" @if ($tab !== 'persediaan') hidden @endif>
                <div class="px-5 py-4 border-b border-outline-variant flex items-center justify-between gap-2">
                    <div class="flex flex-col">
                        <h2 class="font-headline text-headline-sm text-on-surface">Persediaan</h2>
                        <span class="font-body text-body-sm text-muted">Atur metode keluar barang, batas peringatan kedaluwarsa, stok minus, dan pajak.</span>
                    </div>
                </div>

                <div class="p-5 flex flex-col gap-4 divide-y divide-outline-variant">
                    <!-- Metode pengeluaran default -->
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <label for="issue_method" class="flex flex-col">
                            <span class="font-label text-label-md text-on-surface">Metode Pengeluaran Default</span>
                            <span class="font-body text-body-sm text-muted">Prioritas pemilihan batch otomatis saat Picking &amp; Pengiriman</span>
                        </label>
                        <select id="issue_method" name="issue_method" class="w-64 {{ $field }}">
                            <option value="fefo" @selected(old('issue_method', $values['issue_method']) === 'fefo')>FEFO (First Expired First Out)</option>
                            <option value="fifo" @selected(old('issue_method', $values['issue_method']) === 'fifo')>FIFO (First In First Out)</option>
                        </select>
                    </div>

                    <!-- Peringatan expired -->
                    <div class="pt-4 flex flex-wrap items-center justify-between gap-4">
                        <label for="expiry_alert_days" class="flex flex-col">
                            <span class="font-label text-label-md text-on-surface">Peringatan Expired</span>
                            <span class="font-body text-body-sm text-muted">Tampilkan notifikasi sebelum tanggal kedaluwarsa</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <input id="expiry_alert_days" name="expiry_alert_days" type="number" min="1" max="365" required value="{{ old('expiry_alert_days', $values['expiry_alert_days']) }}" class="w-24 text-right tabular-nums {{ $field }}">
                            <span class="font-body text-body-sm text-on-surface-variant">hari</span>
                        </div>
                    </div>

                    <!-- Izinkan stok minus -->
                    <div class="pt-4 flex items-center justify-between gap-4">
                        <div class="flex flex-col">
                            <span class="font-label text-label-md text-on-surface">Izinkan Stok Minus</span>
                            <span class="font-body text-body-sm text-muted">Nilai awal untuk gudang baru (bisa diubah per gudang di Master Gudang)</span>
                        </div>
                        <x-switch name="default_allow_negative_stock" :checked="(bool) $values['default_allow_negative_stock']" label="Izinkan Stok Minus" />
                    </div>

                    <!-- Tarif PPN -->
                    <div class="pt-4 flex flex-wrap items-center justify-between gap-4">
                        <label for="tax_rate" class="flex flex-col">
                            <span class="font-label text-label-md text-on-surface">Tarif PPN</span>
                            <span class="font-body text-body-sm text-muted">Dipakai saat menghitung PO &amp; SO baru</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <input id="tax_rate" name="tax_rate" type="text" inputmode="decimal" required value="{{ old('tax_rate', str_replace('.', ',', (string) (float) $values['tax_rate'])) }}" class="w-24 text-right tabular-nums {{ $field }}">
                            <span class="font-body text-body-sm text-on-surface-variant">%</span>
                        </div>
                    </div>
                </div>
                @include('settings._save')
            </section>

            <!-- Tab Content: Notifikasi -->
            <section id="sec-notifikasi" aria-label="Pengaturan Notifikasi" class="bg-surface border border-outline-variant rounded-lg shadow-subtle flex flex-col" @if ($tab !== 'notifikasi') hidden @endif>
                <div class="px-5 py-4 border-b border-outline-variant flex items-center justify-between gap-2">
                    <div class="flex flex-col">
                        <h2 class="font-headline text-headline-sm text-on-surface">Notifikasi</h2>
                        <span class="font-body text-body-sm text-muted">Atur kanal notifikasi approval. Notifikasi in-app (lonceng) selalu aktif.</span>
                    </div>
                </div>
                <div class="p-5 flex flex-col gap-4 divide-y divide-outline-variant">
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex flex-col">
                            <span class="font-label text-label-md text-on-surface">Email Approval</span>
                            <span class="font-body text-body-sm text-muted">Kirim email ke approver saat ada pengajuan dan ke pengaju saat disetujui/ditolak</span>
                        </div>
                        <x-switch name="notify_approval_email" :checked="(bool) $values['notify_approval_email']" label="Email Approval" />
                    </div>
                </div>
                @include('settings._save')
            </section>

            <!-- Tab Content: Perangkat Mobile -->
            <section id="sec-mobile" aria-label="Perangkat Mobile" class="bg-surface border border-outline-variant rounded-lg shadow-subtle flex flex-col" @if ($tab !== 'mobile') hidden @endif>
                <div class="px-5 py-4 border-b border-outline-variant flex items-center justify-between gap-2">
                    <div class="flex flex-col">
                        <h2 class="font-headline text-headline-sm text-on-surface">Perangkat Mobile</h2>
                        <span class="font-body text-body-sm text-muted">Informasi koneksi aplikasi Flutter (Android). API mobile dibangun di Fase 7.</span>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-status-pending-bg text-status-pending">
                        <span class="font-label text-label-sm">Fase 7</span>
                    </span>
                </div>
                <div class="p-5 flex flex-col gap-4 divide-y divide-outline-variant">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex flex-col">
                            <span class="font-label text-label-md text-on-surface">API Base URL</span>
                            <span class="font-body text-body-sm text-muted">Isi di pengaturan server aplikasi mobile</span>
                        </div>
                        <span class="font-mono text-mono-sm text-primary">{{ url('/api/v1') }}</span>
                    </div>
                    <div class="pt-4 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex flex-col">
                            <span class="font-label text-label-md text-on-surface">Token Perangkat Aktif</span>
                            <span class="font-body text-body-sm text-muted">Jumlah token Sanctum yang terdaftar</span>
                        </div>
                        <span class="font-headline text-headline-sm text-on-surface tabular-nums">{{ number_format($tokenCount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </section>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        // Simpan tab aktif agar kembali ke tab yang sama setelah submit.
        document.querySelectorAll('[data-settings-tab]').forEach(function (tab) {
            tab.addEventListener('click', function () {
                document.getElementById('settings-tab-input').value = tab.dataset.settingsTab;
            });
        });
    </script>
@endpush
