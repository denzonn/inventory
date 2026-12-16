<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Nomor dokumen berikutnya, mis. PO/JKT/2026/12/0001. Urutan reset tiap bulan per prefix + cabang.
     */
    public function next(string $prefix, string $branchCode, ?CarbonInterface $date = null): string
    {
        $date ??= now();
        $key = [
            'prefix' => strtoupper($prefix),
            'branch_code' => strtoupper($branchCode),
            'year' => $date->year,
            'month' => $date->month,
        ];

        return DB::transaction(function () use ($key) {
            DB::table('document_sequences')->insertOrIgnore($key + ['last_number' => 0]);

            $sequence = DB::table('document_sequences')->where($key)->lockForUpdate()->first();
            $number = $sequence->last_number + 1;

            DB::table('document_sequences')->where('id', $sequence->id)->update(['last_number' => $number]);

            return sprintf('%s/%s/%04d/%02d/%04d', $key['prefix'], $key['branch_code'], $key['year'], $key['month'], $number);
        });
    }
}
