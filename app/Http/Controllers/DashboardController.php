<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltersLocation;
use App\Services\BranchContext;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Dashboard: filter cabang/gudang (default konteks header) + rentang tanggal grafik (default 30 hari terakhir). */
class DashboardController extends Controller
{
    use FiltersLocation;

    public function __invoke(Request $request, BranchContext $context, DashboardService $dashboard)
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $filters = $this->locationFilters($request, $context);
        $to = $request->filled('to') ? Carbon::parse($request->to) : today();
        $from = $request->filled('from') ? Carbon::parse($request->from) : $to->copy()->subDays(29);

        return view('dashboard', $filters + $dashboard->build($filters['warehouseIds'], $from, $to, $request->user()) + [
            'from' => $from,
            'to' => $to,
        ]);
    }
}
