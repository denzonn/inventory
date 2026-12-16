<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnitRequest;
use App\Models\Unit;

class UnitController extends Controller
{
    public function store(UnitRequest $request)
    {
        $unit = Unit::create($request->validated());

        return $this->back("Satuan {$unit->code} berhasil ditambahkan.");
    }

    public function update(UnitRequest $request, Unit $unit)
    {
        $unit->update($request->validated());

        return $this->back("Satuan {$unit->code} berhasil diperbarui.");
    }

    public function destroy(Unit $unit)
    {
        if ($unit->baseProducts()->exists() || $unit->productUnits()->exists()) {
            return redirect()->route('categories.index', ['tab' => 'satuan'])->with('error', "Satuan {$unit->code} masih dipakai produk, tidak bisa dihapus.");
        }
        $unit->delete();

        return $this->back("Satuan {$unit->code} berhasil dihapus.");
    }

    private function back(string $message)
    {
        return redirect()->route('categories.index', ['tab' => 'satuan'])->with('status', $message);
    }
}
