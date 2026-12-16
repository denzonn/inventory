<?php

use App\Models\Setting;

if (! function_exists('rupiah')) {
    /** Format uang: rupiah(14500) => "Rp 14.500". */
    function rupiah(int|float|string|null $amount, bool $prefix = true): string
    {
        return ($prefix ? 'Rp ' : '').number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('qty')) {
    /** Format qty decimal(18,4) tanpa nol berlebih: qty("12.5000") => "12,5". */
    function qty(int|float|string|null $value): string
    {
        $value = (float) $value;
        if (fmod($value, 1.0) == 0.0) {
            return number_format($value, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($value, 4, ',', '.'), '0'), ',');
    }
}

if (! function_exists('input_number')) {
    /** Angka input format Indonesia -> desimal: "14.500" => "14500", "14.500,50" => "14500.50". Selain string dikembalikan apa adanya. */
    function input_number(mixed $value): mixed
    {
        return is_string($value) && $value !== '' ? str_replace(['.', ','], ['', '.'], $value) : $value;
    }
}

if (! function_exists('initials')) {
    /** Inisial avatar: initials("Rizky Pratama") => "RP". */
    function initials(?string $name): string
    {
        return collect(explode(' ', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') ?: '?';
    }
}

if (! function_exists('setting')) {
    /** Pengaturan umum (tabel settings, cached), fallback ke App\Models\Setting::defaults(). */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('rupiah_short')) {
    /** Uang ringkas untuk kartu dashboard: "Rp 2,45 M", "Rp 48,5 jt", "Rp 950.000". */
    function rupiah_short(int|float|string|null $amount): string
    {
        $amount = (float) $amount;

        return match (true) {
            abs($amount) >= 1e9 => 'Rp '.number_format($amount / 1e9, 2, ',', '.').' M',
            abs($amount) >= 1e6 => 'Rp '.number_format($amount / 1e6, 1, ',', '.').' jt',
            default => rupiah($amount),
        };
    }
}
