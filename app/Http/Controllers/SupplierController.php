<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $suppliers = Supplier::query()
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('code', 'like', "%$s%")
                ->orWhere('name', 'like', "%$s%")->orWhere('contact_person', 'like', "%$s%")))
            ->orderBy('code')
            ->paginate(15)->withQueryString();

        $editing = $request->filled('edit') ? Supplier::findOrFail($request->integer('edit')) : null;

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'editing' => $editing,
            'showDrawer' => $editing || $request->boolean('create'),
            'nextCode' => 'SUP-'.str_pad((string) (Supplier::max('id') + 1), 3, '0', STR_PAD_LEFT),
        ]);
    }

    public function show(Supplier $supplier)
    {
        $supplier->load(['products' => fn ($q) => $q->with('baseUnit')->orderBy('name')]);

        return view('suppliers.show', ['supplier' => $supplier]);
    }

    public function store(SupplierRequest $request)
    {
        $supplier = Supplier::create($request->validated());

        return redirect()->route('suppliers.index')->with('status', "Supplier {$supplier->name} berhasil ditambahkan.");
    }

    public function update(SupplierRequest $request, Supplier $supplier)
    {
        $supplier->update($request->validated());

        return redirect()->route('suppliers.index')->with('status', "Supplier {$supplier->name} berhasil diperbarui.");
    }
}
