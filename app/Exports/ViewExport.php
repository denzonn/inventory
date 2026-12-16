<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

/** Export Excel dari tabel Blade (view yang sama dipakai untuk PDF via dompdf). */
class ViewExport implements FromView, ShouldAutoSize
{
    public function __construct(private string $view, private array $data) {}

    public function view(): View
    {
        return view($this->view, $this->data);
    }
}
