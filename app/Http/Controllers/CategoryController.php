<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Models\Unit;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::withCount('products')->orderBy('name')->get();
        $byParent = $categories->groupBy(fn ($c) => $c->parent_id ?? 0);

        // Jumlah produk kategori = produk langsung + semua turunannya.
        $totals = [];
        $total = function (Category $c) use (&$total, &$totals, $byParent) {
            return $totals[$c->id] ??= $c->products_count + ($byParent[$c->id] ?? collect())->sum(fn ($child) => $total($child));
        };
        $categories->each($total);

        // Path "Induk > Anak" untuk dropdown induk & judul form.
        $paths = [];
        $path = function (Category $c) use (&$path, &$paths, $categories) {
            return $paths[$c->id] ??= ($c->parent_id ? $path($categories->firstWhere('id', $c->parent_id)).' > ' : '').$c->name;
        };
        $categories->each($path);
        asort($paths);

        $isNew = $request->boolean('new');
        $selected = $isNew ? null : ($request->filled('category')
            ? $categories->firstWhere('id', $request->integer('category')) ?? abort(404)
            : $categories->firstWhere('parent_id', null));

        $units = Unit::withCount(['productUnits', 'baseProducts'])->orderBy('code')->get();

        return view('categories.index', [
            'byParent' => $byParent,
            'totals' => $totals,
            'paths' => $paths,
            'selected' => $selected,
            'isNew' => $isNew,
            'newParentId' => $request->integer('parent') ?: null,
            'excludedParents' => $selected?->descendantIds() ?? [],
            'search' => trim((string) $request->search),
            'categoryCount' => $categories->count(),
            'units' => $units,
            'editingUnit' => $request->filled('unit') ? $units->firstWhere('id', $request->integer('unit')) : null,
            'tab' => $request->tab === 'satuan' ? 'satuan' : 'kategori',
        ]);
    }

    public function store(CategoryRequest $request)
    {
        $category = Category::create($request->validated());

        return redirect()->route('categories.index', ['category' => $category->id])->with('status', "Kategori {$category->name} berhasil ditambahkan.");
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return redirect()->route('categories.index', ['category' => $category->id])->with('status', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function destroy(Category $category)
    {
        if ($category->children()->exists() || $category->products()->exists()) {
            return back()->with('error', "Kategori {$category->name} masih punya subkategori atau produk, tidak bisa dihapus.");
        }
        $category->delete();

        return redirect()->route('categories.index')->with('status', "Kategori {$category->name} berhasil dihapus.");
    }
}
