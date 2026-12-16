<?php

namespace App\Http\Controllers;

use App\Services\LabelService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Cetak Label. State halaman ada di query string (dipakai ulang oleh preview/print/pdf):
 * type=barcode|qr-batch|qr-rack, items[id]=jumlah (atau products[]/batches[]/locations[] = 1 label),
 * size=33x15|50x25|100x50|a4, show_name/show_price/show_sku/show_expiry=1|0.
 */
class LabelController extends Controller
{
    private const PRESET = ['barcode' => 'products', 'qr-batch' => 'batches', 'qr-rack' => 'locations'];

    public function __construct(private LabelService $labels) {}

    public function index(Request $request)
    {
        return view('labels.index', $this->state($request));
    }

    /** Partial pratinjau untuk update live (fetch). */
    public function preview(Request $request)
    {
        return view('labels._preview', $this->state($request));
    }

    /** Halaman cetak (CSS @page sesuai ukuran label) — langsung membuka dialog print browser. */
    public function print(Request $request)
    {
        return view('labels.sheet', $this->state($request) + ['autoprint' => true]);
    }

    public function pdf(Request $request)
    {
        $state = $this->state($request);
        [$w, $h] = LabelService::SIZES[$state['size']];
        $paper = $state['size'] === 'a4' ? 'a4' : [0, 0, $w * 72 / 25.4, $h * 72 / 25.4];

        return Pdf::loadView('labels.sheet', $state + ['autoprint' => false])->setPaper($paper)->download('label-'.$state['type'].'-'.now()->format('Ymd-His').'.pdf');
    }

    public function search(Request $request)
    {
        $type = array_key_exists((string) $request->type, LabelService::TYPES) ? $request->type : 'barcode';

        return $this->labels->search($type, (string) $request->q, $request->user())->values();
    }

    private function state(Request $request): array
    {
        $type = array_key_exists((string) $request->type, LabelService::TYPES) ? $request->type : 'barcode';
        $qtys = collect((array) $request->input('items', []))->mapWithKeys(fn ($q, $id) => [(int) $id => (int) $q])->filter()->all()
            + array_fill_keys(array_map('intval', (array) $request->input(self::PRESET[$type], [])), 1);
        // ponytail: maks. 100 item x 999 label; antrean/queue kalau perlu cetak massal lebih besar.
        $labels = $this->labels->labels($type, array_slice($qtys, 0, 100, true), $request->user());

        return [
            'type' => $type,
            'labels' => $labels,
            'total' => $labels->sum('qty'),
            'size' => array_key_exists((string) $request->size, LabelService::SIZES) ? $request->size : 'a4',
            'show' => collect(['name', 'price', 'sku', 'expiry'])->mapWithKeys(fn ($k) => [$k => $request->boolean("show_$k", true)])->all(),
        ];
    }
}
