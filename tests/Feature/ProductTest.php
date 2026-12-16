<?php

use App\Enums\BarcodeType;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\ProductService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function productPayload(array $overrides = []): array
{
    $pcs = Unit::firstOrCreate(['code' => 'PCS'], ['name' => 'Pieces']);

    return array_merge([
        'name' => 'Kertas HVS A4',
        'category_id' => Category::factory()->create(['name' => 'Kertas'])->id,
        'base_unit_id' => $pcs->id,
        'min_stock' => '10',
        'cost_price' => '14.500',
        'sell_price' => '18.000',
        'track_batch' => 1,
        'track_expiry' => 0,
        'is_active' => 1,
    ], $overrides);
}

it('renders product list and form pages', function () {
    $product = Product::factory()->create(['name' => 'Pulpen Biru']);

    $this->actingAs(userWithRole('super-admin'));
    $this->get('/products')->assertOk()->assertSee('Pulpen Biru')->assertSee($product->sku);
    $this->get('/products/create')->assertOk()->assertSee('Tambah Produk');
    $this->get("/products/{$product->id}/edit")->assertOk()->assertSee('Pulpen Biru');
});

it('creates a product with auto sku, units, barcodes, suppliers and image', function () {
    Storage::fake('public');
    $box = Unit::factory()->create(['code' => 'BOX']);
    $supplier = Supplier::factory()->create();
    $ean = app(ProductService::class)->withEanCheckDigit('899123456789');

    $this->actingAs(userWithRole('purchasing'))->post('/products', productPayload([
        'image' => UploadedFile::fake()->image('hvs.png'),
        'units' => [['unit_id' => $box->id, 'conversion' => '10']],
        'barcodes' => [['unit_id' => $box->id, 'type' => 'ean13', 'barcode' => $ean]],
        'suppliers' => [['supplier_id' => $supplier->id, 'last_price' => '14.000']],
    ]))->assertRedirect('/products');

    $product = Product::with('units', 'barcodes', 'suppliers')->firstWhere('name', 'Kertas HVS A4');
    expect($product->sku)->toStartWith('SKU-')
        ->and((float) $product->cost_price)->toBe(14500.0)
        ->and($product->track_batch)->toBeTrue()
        ->and($product->units)->toHaveCount(1)
        ->and($product->barcodes->first()->barcode)->toBe($ean)
        ->and((float) $product->suppliers->first()->pivot->last_price)->toBe(14000.0);
    Storage::disk('public')->assertExists($product->image_path);
});

it('validates products: duplicate barcode, bad ean, barcode unit, max < min', function () {
    $other = Product::factory()->create();
    $other->barcodes()->create(['unit_id' => $other->base_unit_id, 'barcode' => 'DUP123', 'type' => BarcodeType::Code128]);
    $foreign = Unit::factory()->create();
    $pcs = Unit::firstOrCreate(['code' => 'PCS'], ['name' => 'Pieces']);

    $this->actingAs(userWithRole('super-admin'))->post('/products', productPayload([
        'name' => '',
        'min_stock' => 10,
        'max_stock' => 5,
        'barcodes' => [
            ['unit_id' => $pcs->id, 'type' => 'code128', 'barcode' => 'DUP123'],
            ['unit_id' => $pcs->id, 'type' => 'ean13', 'barcode' => '8991234567890'],
            ['unit_id' => $foreign->id, 'type' => 'code128', 'barcode' => 'OK-1'],
        ],
    ]))->assertSessionHasErrors(['name', 'max_stock', 'barcodes.0.barcode', 'barcodes.1.barcode', 'barcodes.2.unit_id']);
});

it('updates and toggles a product', function () {
    $product = Product::factory()->create(['is_active' => true]);
    $this->actingAs(userWithRole('super-admin'));

    $this->put("/products/{$product->id}", productPayload(['sku' => $product->sku, 'name' => 'Nama Baru']))->assertRedirect('/products');
    expect($product->fresh()->name)->toBe('Nama Baru');

    $this->patch("/products/{$product->id}/toggle")->assertRedirect();
    expect($product->fresh()->is_active)->toBeFalse();
});

it('generates sku and barcodes via json endpoints', function () {
    $this->actingAs(userWithRole('super-admin'));

    $this->getJson('/products/sku')->assertOk()->assertJsonStructure(['sku']);

    $ean = $this->getJson('/products/barcode?type=ean13')->assertOk()->json();
    expect(app(ProductService::class)->isValidEan13($ean['code']))->toBeTrue()
        ->and($ean['svg'])->toContain('<svg');

    $this->getJson('/products/barcode?type=code128&code=ABC-123')->assertOk()->assertJsonPath('code', 'ABC-123');
});

it('filters products', function () {
    $a = Product::factory()->create(['name' => 'Spidol Hitam', 'track_batch' => true]);
    Product::factory()->create(['name' => 'Stapler Besar', 'track_batch' => false]);

    $this->actingAs(userWithRole('super-admin'));
    $this->get('/products?search=Spidol')->assertSee('Spidol Hitam')->assertDontSee('Stapler Besar');
    $this->get('/products?track_batch=1')->assertSee('Spidol Hitam')->assertDontSee('Stapler Besar');
    $this->get('/products?category_id='.$a->category_id)->assertSee('Spidol Hitam')->assertDontSee('Stapler Besar');
});

it('exports products to excel', function () {
    Product::factory()->create();
    $this->actingAs(userWithRole('super-admin'))
        ->get('/products/export')
        ->assertOk()
        ->assertDownload();
});

it('imports products from csv', function () {
    $csv = "sku,nama,kategori,satuan,barcode,merek,stok_min,stok_max,harga_pokok,harga_jual,lacak_batch,lacak_expired,aktif\n"
        ."IMP-001,Lakban Coklat,Perekat,ROLL,IMP0001,Daimaru,5,50,8000,10000,0,0,1\n";
    $file = UploadedFile::fake()->createWithContent('produk.csv', $csv);

    $this->actingAs(userWithRole('super-admin'))->post('/products/import', ['file' => $file])->assertRedirect('/products');

    $product = Product::with('barcodes', 'category', 'baseUnit')->firstWhere('sku', 'IMP-001');
    expect($product)->not->toBeNull()
        ->and($product->category->name)->toBe('Perekat')
        ->and($product->baseUnit->code)->toBe('ROLL')
        ->and($product->barcodes->pluck('barcode')->all())->toBe(['IMP0001']);
});

it('forbids product changes without permission', function () {
    $product = Product::factory()->create();
    $this->actingAs(userWithRole('staff-gudang'));
    $this->get('/products')->assertOk();
    $this->get('/products/create')->assertForbidden();
    $this->patch("/products/{$product->id}/toggle")->assertForbidden();
    $this->get('/products/export')->assertForbidden();
});
