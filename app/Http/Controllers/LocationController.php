<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationRequest;
use App\Models\Location;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function store(LocationRequest $request, Warehouse $warehouse)
    {
        $this->authorizeWarehouse($request, $warehouse);
        $warehouse->locations()->create($request->validated());

        return $this->back($warehouse, 'Lokasi rak berhasil ditambahkan.');
    }

    public function update(LocationRequest $request, Warehouse $warehouse, Location $location)
    {
        $this->authorizeWarehouse($request, $warehouse);
        $location->update($request->validated());

        return $this->back($warehouse, 'Lokasi rak berhasil diperbarui.');
    }

    public function destroy(Request $request, Warehouse $warehouse, Location $location)
    {
        $this->authorizeWarehouse($request, $warehouse);
        if ($location->stockBalances()->exists()) {
            return $this->back($warehouse, "Lokasi {$location->code} sudah dipakai di stok dan tidak bisa dihapus.");
        }
        $location->delete();

        return $this->back($warehouse, 'Lokasi rak berhasil dihapus.');
    }

    private function authorizeWarehouse(Request $request, Warehouse $warehouse): void
    {
        abort_unless($request->user()->canAccessWarehouse($warehouse->id), 404);
    }

    private function back(Warehouse $warehouse, string $message)
    {
        return redirect()->route('warehouses.index', ['warehouse' => $warehouse->id])->with('status', $message);
    }
}
