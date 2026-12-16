<?php

namespace App\Services\Concerns;

use App\Exceptions\StockException;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

/** Bersama untuk PO & SO: hitung total (bcmath, tanpa float), baris item, catatan aktivitas. */
trait HandlesOrderDocuments
{
    /**
     * Hitung ulang total di server (nilai dari browser tidak dipercaya).
     *
     * @param  list<array{qty: mixed, price: mixed, discount_percent?: mixed}>  $items
     * @return array{lines: list<string>, gross: string, discount: string, tax: string, total: string}
     */
    public static function totals(array $items, bool $taxEnabled): array
    {
        $gross = $discount = '0';
        $lines = [];
        foreach ($items as $item) {
            $lineGross = self::money(bcmul((string) $item['qty'], (string) $item['price'], 6));
            $lineDiscount = self::money(bcdiv(bcmul($lineGross, (string) ($item['discount_percent'] ?? 0), 6), '100', 6));
            $lines[] = bcsub($lineGross, $lineDiscount, 2);
            $gross = bcadd($gross, $lineGross, 2);
            $discount = bcadd($discount, $lineDiscount, 2);
        }
        $net = bcsub($gross, $discount, 2);
        $tax = $taxEnabled ? self::money(bcdiv(bcmul($net, (string) setting('tax_rate'), 6), '100', 6)) : '0.00';

        return ['lines' => $lines, 'gross' => $gross, 'discount' => $discount, 'tax' => $tax, 'total' => bcadd($net, $tax, 2)];
    }

    /** Pembulatan half-up ke 2 desimal (nilai uang selalu >= 0). */
    private static function money(string $value): string
    {
        return bcadd($value, '0.005', 2);
    }

    /** Baris item siap createMany (+ conversion & subtotal) untuk save() PO/SO. */
    private function itemRows(array $items, array $lines): array
    {
        $products = Product::with('units')->findMany(array_column($items, 'product_id'))->keyBy('id');

        return array_map(function (array $item, string $subtotal) use ($products) {
            $product = $products[$item['product_id']];

            return [
                'product_id' => $product->id,
                'unit_id' => $item['unit_id'],
                'conversion' => (int) $item['unit_id'] === $product->base_unit_id ? 1 : $product->units->firstWhere('unit_id', (int) $item['unit_id'])->conversion,
                'qty' => $item['qty'],
                'price' => $item['price'],
                'discount_percent' => $item['discount_percent'] ?? 0,
                'subtotal' => $subtotal,
            ];
        }, $items, $lines);
    }

    private function assertStatus(Model $doc, array $allowed, string $action): void
    {
        if (! in_array($doc->status, $allowed, true)) {
            throw new StockException("{$doc->number} berstatus {$doc->status->label()} dan tidak bisa {$action}.");
        }
    }

    /** Aktivitas di sidebar "Aktivitas" dokumen. tone = warna titik (muted/progress/approved/pending/rejected). */
    private function log(Model $doc, string $description, string $tone = 'muted'): void
    {
        activity(static::LOG_NAME)->performedOn($doc)->causedBy(auth()->user())->withProperties(['tone' => $tone])->log($description);
    }
}
