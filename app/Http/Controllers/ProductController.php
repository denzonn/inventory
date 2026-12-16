<?php

namespace App\Http\Controllers;

use App\Enums\BarcodeType;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\BranchContext;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(Request $request, BranchContext $context)
    {
        $products = Product::query()
            ->with(['category', 'baseUnit', 'barcodes' => fn ($q) => $q->orderBy('id')])
            ->withSum(['stockBalances' => fn ($q) => $q->whereIn('warehouse_id', $context->warehouseIds())], 'qty_on_hand')
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%$s%")
                ->orWhere('sku', 'like', "%$s%")
                ->orWhereHas('barcodes', fn ($q) => $q->where('barcode', $s))))
            ->when($request->category_id, fn ($q, $id) => $q->whereIn('category_id', Category::findOrFail($id)->descendantIds()))
            ->when($request->status, fn ($q, $status) => $q->where('is_active', $status === 'active'))
            ->when($request->boolean('track_batch'), fn ($q) => $q->where('track_batch', true))
            ->when($request->boolean('track_expiry'), fn ($q) => $q->where('track_expiry', true))
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::whereNull('parent_id')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('products.form', $this->formData(new Product(['is_active' => true])));
    }

    public function store(ProductRequest $request)
    {
        $product = $this->products->save($request->validated(), null, $request->file('image'));

        return redirect()->route('products.index')->with('status', "Produk {$product->name} ({$product->sku}) berhasil disimpan.");
    }

    public function edit(Product $product)
    {
        $product->load(['units.unit', 'barcodes', 'suppliers']);

        return view('products.form', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product)
    {
        $this->products->save($request->validated(), $product, $request->file('image'));

        return redirect()->route('products.index')->with('status', "Produk {$product->name} berhasil diperbarui.");
    }

    public function toggle(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('status', "Produk {$product->name} ".($product->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    /** JSON {sku} untuk tombol Generate SKU. */
    public function sku(Request $request)
    {
        return ['sku' => $this->products->generateSku(Category::find($request->integer('category_id')))];
    }

    /** JSON {code, svg}: generate barcode internal (tanpa code) atau pratinjau SVG (dengan code). */
    public function barcode(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(BarcodeType::class)],
            'code' => ['nullable', 'string', 'max:64'],
        ]);
        $type = BarcodeType::from($data['type']);
        $code = $data['code'] ?? $this->products->generateBarcode($type);

        return ['code' => $code, 'svg' => $this->products->svg($code, $type)];
    }

    private function formData(Product $product): array
    {
        $categories = Category::orderBy('name')->get();
        $paths = $categories->mapWithKeys(function ($c) use ($categories) {
            $names = [$c->name];
            for ($p = $c; $p->parent_id && ($p = $categories->firstWhere('id', $p->parent_id));) {
                array_unshift($names, $p->name);
            }

            return [$c->id => implode(' > ', $names)];
        })->sort();

        return [
            'product' => $product,
            'categoryPaths' => $paths,
            'units' => Unit::orderBy('code')->get(),
            'suppliers' => Supplier::where('is_active', true)->orWhereIn('id', $product->suppliers->pluck('id'))->orderBy('name')->get(),
            'service' => $this->products,
        ];
    }
}
