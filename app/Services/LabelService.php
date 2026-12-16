<?php

namespace App\Services;

use App\Enums\BarcodeType;
use App\Models\Batch;
use App\Models\Location;
use App\Models\Product;
use App\Models\User;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Label cetak: barcode produk, QR batch, QR lokasi rak (+ QR dokumen di surat jalan).
 * Isi QR: "INV:{TYPE}:{id}" — BATCH:{batches.id}, LOC:{locations.id}, DOC:{nomor dokumen} — agar beda dari barcode produk.
 */
class LabelService
{
    public const TYPES = ['barcode' => 'Barcode Produk', 'qr-batch' => 'QR Batch', 'qr-rack' => 'QR Lokasi Rak'];

    /** ukuran => [lebar mm, tinggi mm, nama, keterangan]. a4 = lembar A4 3 x 10 label. */
    public const SIZES = [
        '33x15' => [33, 15, '33×15 mm', 'Termal Mini'],
        '50x25' => [50, 25, '50×25 mm', 'Termal Std'],
        '100x50' => [100, 50, '100×50 mm', 'Karton'],
        'a4' => [70, 29.7, 'A4 3×10', '30 / lembar'],
    ];

    public function __construct(private ProductService $products) {}

    public static function payload(string $type, int|string $id): string
    {
        return 'INV:'.strtoupper($type).':'.$id;
    }

    /** Kebalikan payload(): ['type' => 'BATCH', 'id' => '123'] atau null kalau bukan QR sistem. */
    public static function parse(string $code): ?array
    {
        return preg_match('/^INV:(BATCH|LOC|DOC):(.+)$/', trim($code), $m) ? ['type' => $m[1], 'id' => $m[2]] : null;
    }

    public function qrSvg(string $data): string
    {
        return (new QRCode(new QROptions([
            'outputInterface' => QRMarkupSVG::class, 'outputBase64' => false, 'svgAddXmlHeader' => false,
            'drawLightModules' => false, 'connectPaths' => true, 'addQuietzone' => false,
        ])))->render($data);
    }

    public static function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Label untuk daftar cetak. $qtys = [id => jumlah label]; id = produk / batch / lokasi sesuai $type.
     *
     * @return Collection<int, array{id:int, qty:int, title:string, code:string, caption:?string, price:?string, expiry:?Carbon, svg:string, qr:bool}>
     */
    public function labels(string $type, array $qtys, User $user): Collection
    {
        $ids = array_keys($qtys);
        $qty = fn ($id) => max(1, min(999, (int) $qtys[$id]));

        return match ($type) {
            'qr-batch' => Batch::with('product')->findMany($ids)->map(fn (Batch $b) => [
                'id' => $b->id, 'qty' => $qty($b->id), 'title' => $b->product->name, 'code' => $b->batch_no,
                'caption' => $b->product->sku, 'price' => null, 'expiry' => $b->expired_at,
                'svg' => $this->qrSvg(self::payload('BATCH', $b->id)), 'qr' => true,
            ]),
            'qr-rack' => Location::with('warehouse')->whereIn('warehouse_id', $user->accessibleWarehouseIds())->findMany($ids)->map(fn (Location $l) => [
                'id' => $l->id, 'qty' => $qty($l->id), 'title' => 'Lokasi Rak', 'code' => $l->code,
                'caption' => $l->warehouse->name, 'price' => null, 'expiry' => null,
                'svg' => $this->qrSvg(self::payload('LOC', $l->id)), 'qr' => true,
            ]),
            default => Product::with('barcodes')->findMany($ids)->map(function (Product $p) use ($qty) {
                $barcode = $p->barcodes->sortByDesc(fn ($b) => $b->unit_id === $p->base_unit_id)->first();
                $code = $barcode?->barcode ?? $p->sku;
                $svg = ($barcode ? $this->products->svg($code, $barcode->type) : null) ?? $this->products->svg($code = $p->sku, BarcodeType::Code128);

                return [
                    'id' => $p->id, 'qty' => $qty($p->id), 'title' => $p->name, 'code' => $code,
                    'caption' => $p->sku, 'price' => $p->sell_price, 'expiry' => null, 'svg' => $svg, 'qr' => false,
                ];
            }),
        };
    }

    /**
     * Saran item untuk input cari di daftar cetak.
     *
     * @return Collection<int, array{id:int, title:string, code:string}>
     */
    public function search(string $type, string $q, User $user): Collection
    {
        $like = '%'.trim($q).'%';

        return match ($type) {
            'qr-batch' => Batch::with('product')->where(fn ($w) => $w->where('batch_no', 'like', $like)->orWhereHas('product', fn ($p) => $p->where('name', 'like', $like)->orWhere('sku', 'like', $like)))
                ->latest('id')->limit(10)->get()->map(fn ($b) => ['id' => $b->id, 'title' => $b->product->name, 'code' => $b->batch_no]),
            'qr-rack' => Location::with('warehouse')->whereIn('warehouse_id', $user->accessibleWarehouseIds())
                ->where(fn ($w) => $w->where('code', 'like', $like)->orWhere('name', 'like', $like))
                ->orderBy('code')->limit(10)->get()->map(fn ($l) => ['id' => $l->id, 'title' => $l->warehouse->name, 'code' => $l->code]),
            default => Product::where('is_active', true)->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('sku', 'like', $like)
                ->orWhereHas('barcodes', fn ($b) => $b->where('barcode', trim($q))))
                ->orderBy('name')->limit(10)->get()->map(fn ($p) => ['id' => $p->id, 'title' => $p->name, 'code' => $p->sku]),
        };
    }
}
