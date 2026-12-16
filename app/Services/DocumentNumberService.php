<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Nomor dokumen berikutnya, mis. PO/JKT/2026/12/0001. Urutan per prefix + cabang, reset bulanan (default)
     * atau tahunan sesuai setting('document_reset'). Baris tahunan disimpan dengan month = 0.
     *
     * Nomor selalu memuat bulan, jadi bentrok hanya mungkin di bulan yang sama setelah mode diganti:
     * nomor berikutnya = max(urutan bulan ini, urutan tahun ini) + 1 sehingga tidak pernah dobel.
     */
    public function next(string $prefix, string $branchCode, ?CarbonInterface $date = null): string
    {
        $date ??= now();
        $key = [
            'prefix' => strtoupper($prefix),
            'branch_code' => strtoupper($branchCode),
            'year' => $date->year,
        ];
        $month = setting('document_reset') === 'yearly' ? 0 : $date->month;

        return DB::transaction(function () use ($key, $month, $date) {
            DB::table('document_sequences')->insertOrIgnore($key + ['month' => $month, 'last_number' => 0]);

            $sequences = DB::table('document_sequences')->where($key)->whereIn('month', [0, $date->month])->lockForUpdate()->get();
            $number = $sequences->max('last_number') + 1;

            DB::table('document_sequences')->where($key + ['month' => $month])->update(['last_number' => $number]);

            return sprintf('%s/%s/%04d/%02d/%04d', $key['prefix'], $key['branch_code'], $key['year'], $date->month, $number);
        });
    }
}
