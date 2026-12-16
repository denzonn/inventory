<?php

namespace App\Http\Controllers;

use App\Exports\ProductsExport;
use App\Imports\ProductsImport;
use App\Models\Product;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/** Import & export master produk via Excel. */
class ProductTransferController extends Controller
{
    public function export(Request $request)
    {
        $query = Product::query()
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%$s%")->orWhere('sku', 'like', "%$s%")))
            ->when($request->status, fn ($q, $status) => $q->where('is_active', $status === 'active'));

        return Excel::download(new ProductsExport($query), 'produk-'.now()->format('Ymd-His').'.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240']], [], ['file' => 'file Excel']);

        $import = app(ProductsImport::class);
        Excel::import($import, $request->file('file'));

        return redirect()->route('products.index')->with('status', "{$import->count} produk berhasil diimpor.");
    }
}
