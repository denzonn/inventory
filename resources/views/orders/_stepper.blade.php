{{-- Stepper status dokumen (inventra_detail_po_*.html). $steps = [[label, keterangan, kelas keterangan, done(bool)]]; langkah aktif = pertama yang belum selesai (kecuali $stopped). --}}
@php $active = $stopped ?? false ? null : collect($steps)->search(fn ($s) => ! $s[3]); @endphp
<section aria-label="{{ $label }}" class="bg-surface rounded border border-outline-variant p-4 shadow-subtle">
    <ol class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach ($steps as $n => [$title, $sub, $subClass, $done])
            <li class="flex items-center gap-2.5">
                @if ($done)
                    <span class="w-7 h-7 rounded-full bg-status-approved-bg text-status-approved flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined icon-16" aria-hidden="true">check</span>
                    </span>
                @elseif ($n === $active)
                    <span class="w-7 h-7 rounded-full bg-primary text-on-primary flex items-center justify-center shrink-0 shadow-subtle">
                        <span class="font-label text-label-sm tabular-nums">{{ $n + 1 }}</span>
                    </span>
                @else
                    <span class="w-7 h-7 rounded-full bg-surface-container text-on-surface-variant border border-outline-variant flex items-center justify-center shrink-0">
                        <span class="font-label text-label-sm tabular-nums">{{ $n + 1 }}</span>
                    </span>
                @endif
                <div class="flex flex-col min-w-0">
                    <span @class(['font-label text-label-md leading-tight', 'text-on-surface' => $done, 'text-primary' => ! $done && $n === $active, 'text-on-surface-variant' => ! $done && $n !== $active])>{{ $title }}</span>
                    <span class="font-body text-body-sm {{ $subClass ?: 'text-muted' }} tabular-nums">{{ $sub }}</span>
                </div>
            </li>
        @endforeach
    </ol>
</section>
