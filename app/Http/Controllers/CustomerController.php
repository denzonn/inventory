<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Branch;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('code', 'like', "%$s%")
                ->orWhere('name', 'like', "%$s%")->orWhere('contact_person', 'like', "%$s%")))
            ->when($request->city, fn ($q, $city) => $q->where('city', $city))
            // Total SO tahun ini (disetujui ke atas, gudang yang bisa diakses).
            ->withSum(['salesOrders as year_total' => fn ($q) => $q->accessible()->whereYear('order_date', now()->year)
                ->whereNotIn('status', ['draft', 'pending_approval', 'cancelled'])], 'total')
            ->orderBy('code')
            ->paginate(15)->withQueryString();

        $editing = $request->filled('edit') ? Customer::findOrFail($request->integer('edit')) : null;

        return view('customers.index', [
            'customers' => $customers,
            'cities' => Customer::whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            // Saran kota di form = kota customer + kota cabang.
            'citySuggestions' => Customer::whereNotNull('city')->pluck('city')
                ->merge(Branch::whereNotNull('city')->pluck('city'))->unique()->sort()->values(),
            'editing' => $editing,
            'showDrawer' => $editing || $request->boolean('create'),
            'nextCode' => 'CUST-'.str_pad((string) (Customer::max('id') + 1), 3, '0', STR_PAD_LEFT),
        ]);
    }

    public function store(CustomerRequest $request)
    {
        $customer = Customer::create($request->validated());

        return redirect()->route('customers.index')->with('status', "Customer {$customer->name} berhasil ditambahkan.");
    }

    public function update(CustomerRequest $request, Customer $customer)
    {
        $customer->update($request->validated());

        return redirect()->route('customers.index')->with('status', "Customer {$customer->name} berhasil diperbarui.");
    }
}
