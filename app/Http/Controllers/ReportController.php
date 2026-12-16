<?php

namespace App\Http\Controllers;

use App\Exports\ViewExport;
use App\Http\Controllers\Concerns\FiltersLocation;
use App\Http\Requests\ReportRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Supplier;
use App\Services\BranchContext;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

/** Hub Laporan + laporan generik (tabel, total, Excel, PDF, cetak). Posisi & Kartu Stok memakai halamannya sendiri. */
class ReportController extends Controller
{
    use FiltersLocation;

    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        $favorites = $request->user()->favorite_reports ?? ReportService::DEFAULT_FAVORITES;

        return view('reports.index', [
            'catalog' => collect(ReportService::CATALOG)->map(fn ($r, $slug) => $r + ['url' => $this->url($slug)]),
            'favorites' => array_values(array_intersect($favorites, array_keys(ReportService::CATALOG))),
        ]);
    }

    public function show(ReportRequest $request, BranchContext $context, string $report)
    {
        $data = $this->data($request, $context, $report);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $data['paginator'] = new LengthAwarePaginator($data['rows']->forPage($page, 50), $data['rows']->count(), 50, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        return view('reports.show', $data + [
            'categories' => Category::whereNull('parent_id')->orderBy('name')->get(),
            'suppliers' => in_array('supplier', $data['meta']['filters'], true) ? Supplier::orderBy('name')->get(['id', 'name']) : collect(),
            'customers' => in_array('customer', $data['meta']['filters'], true) ? Customer::orderBy('name')->get(['id', 'name']) : collect(),
            'isFavorite' => in_array($report, $request->user()->favorite_reports ?? ReportService::DEFAULT_FAVORITES, true),
        ]);
    }

    public function export(ReportRequest $request, BranchContext $context, string $report, string $format)
    {
        $data = $this->data($request, $context, $report);
        $file = $report.'-'.now()->format('Ymd-His');

        return $format === 'pdf'
            ? Pdf::loadView('reports.export', $data + ['pdf' => true])->setPaper('a4', 'landscape')->download("$file.pdf")
            : Excel::download(new ViewExport('reports.export', $data), "$file.xlsx");
    }

    /** Tandai / hapus laporan dari Laporan Favorit user. */
    public function favorite(Request $request, string $report)
    {
        abort_unless(isset(ReportService::CATALOG[$report]), 404);
        $favorites = collect($request->user()->favorite_reports ?? ReportService::DEFAULT_FAVORITES);
        $added = ! $favorites->contains($report);
        $request->user()->forceFill(['favorite_reports' => ($added ? $favorites->push($report) : $favorites->reject(fn ($r) => $r === $report))->values()->all()])->save();

        return back()->with('status', ReportService::CATALOG[$report]['title'].($added ? ' ditambahkan ke' : ' dihapus dari').' Laporan Favorit.');
    }

    private function data(ReportRequest $request, BranchContext $context, string $report): array
    {
        $meta = ReportService::CATALOG[$report] ?? null;
        abort_if(! $meta || isset($meta['route']), 404);

        $location = $this->locationFilters($request, $context);
        [$from, $to] = $this->period($request);
        $filters = [
            'warehouseIds' => $location['warehouseIds'],
            'from' => $from,
            'to' => $to,
            'categoryIds' => $request->integer('category_id') ? Category::findOrFail($request->integer('category_id'))->descendantIds() : null,
            'product' => $request->product,
            'supplierId' => $request->integer('supplier_id') ?: null,
            'customerId' => $request->integer('customer_id') ?: null,
        ];

        return $location + $this->reports->run($report, $filters) + [
            'report' => $report,
            'meta' => $meta,
            'from' => $from,
            'to' => $to,
            'branchName' => $location['branches']->firstWhere('id', $location['branchId'])?->name ?? 'Semua Cabang',
            'warehouseName' => $location['warehouses']->firstWhere('id', $location['warehouseId'])?->name ?? 'Semua Gudang',
        ];
    }

    /** Periode: period "Y-m-d,Y-m-d" (pilihan preset) atau from/to; default awal bulan s/d hari ini. */
    private function period(ReportRequest $request): array
    {
        [$from, $to] = $request->period ? explode(',', $request->period) : [$request->from, $request->to];
        $to = $to ? Carbon::parse($to) : today();
        $from = $from ? Carbon::parse($from) : $to->copy()->startOfMonth();

        return $from->gt($to) ? [$to, $from] : [$from, $to];
    }

    private function url(string $slug): string
    {
        $route = ReportService::CATALOG[$slug]['route'] ?? null;

        return $route ? route($route) : route('reports.show', $slug);
    }
}
