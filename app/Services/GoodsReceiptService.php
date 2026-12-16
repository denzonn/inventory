<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\MovementType;
use App\Enums\PurchaseOrderStatus;
use App\Exceptions\StockException;
use App\Models\GoodsReceipt;
use App\Models\Location;
use App\Models\PurchaseOrder;
use App\Services\Concerns\HandlesOrderDocuments;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Penerimaan Barang dari PO: langsung diposting (StockService::receive per baris batch), memperbarui
 * qty_received & status PO, dan harga beli terakhir supplier (product_supplier, per satuan dasar).
 */
class GoodsReceiptService
{
    use HandlesOrderDocuments;

    public const LOG_NAME = 'purchase-order';

    public function __construct(private StockService $stock, private DocumentNumberService $numbers) {}

    /**
     * $data: received_at, supplier_delivery_no, notes, lines[purchase_order_item_id, qty, batch_no, expired_at, location_code].
     * Satu item PO boleh muncul di beberapa baris (split batch). Baris qty 0 diabaikan.
     */
    public function receive(PurchaseOrder $po, array $data, ?UploadedFile $photo = null): GoodsReceipt
    {
        return DB::transaction(function () use ($po, $data, $photo) {
            PurchaseOrder::whereKey($po->id)->lockForUpdate()->firstOrFail(); // kunci dokumen, lalu muat ulang instance pemanggil
            $po->refresh()->load(['items.product', 'branch', 'supplier']);
            if (! $po->status->receivable()) {
                throw new StockException("PO {$po->number} berstatus {$po->status->label()} dan tidak bisa menerima barang.");
            }
            $lines = array_values(array_filter($data['lines'] ?? [], fn ($l) => bccomp((string) ($l['qty'] ?? 0), '0', 4) > 0));
            if (! $lines) {
                throw new StockException('Isi qty diterima minimal pada satu item.');
            }
            $items = $po->items->keyBy('id');
            foreach (collect($lines)->groupBy('purchase_order_item_id') as $itemId => $group) {
                $item = $items[$itemId] ?? throw new StockException('Item tidak termasuk dalam PO ini.');
                $sum = $group->reduce(fn ($c, $l) => bcadd($c, (string) $l['qty'], 4), '0');
                if (bccomp($sum, $item->remaining(), 4) > 0) {
                    throw new StockException(sprintf('Qty diterima %s (%s) melebihi sisa PO (%s).', $item->product->name, qty($sum), qty($item->remaining())));
                }
            }

            $date = Carbon::parse($data['received_at']);
            $receipt = $po->receipts()->create([
                'number' => $this->numbers->next('GR', $po->branch->code, $date),
                'warehouse_id' => $po->warehouse_id,
                'received_at' => $date,
                'supplier_delivery_no' => $data['supplier_delivery_no'] ?? null,
                'photo_path' => $photo?->store('goods-receipts', 'public'),
                'status' => DocumentStatus::Posted,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);
            $locations = Location::where('warehouse_id', $po->warehouse_id)->pluck('id', 'code');

            $total = '0';
            foreach ($lines as $line) {
                $item = $items[$line['purchase_order_item_id']];
                $code = strtoupper(trim((string) ($line['location_code'] ?? '')));
                $locationId = $code === '' ? null : ($locations[$code] ?? throw new StockException("Lokasi rak {$code} tidak ada di gudang ini."));
                $netPrice = bcdiv(bcmul($item->price, bcsub('100', $item->discount_percent, 2), 6), '100', 6);
                $movement = $this->stock->receive($po->warehouse_id, $item->product, bcmul((string) $line['qty'], $item->conversion, 4), MovementType::PurchaseReceipt, $receipt,
                    batchNo: $line['batch_no'] ?? null, expiredAt: $line['expired_at'] ?? null, locationId: $locationId,
                    unitCost: bcdiv($netPrice, $item->conversion, 2), supplierId: $po->supplier_id, movedAt: $date->copy()->setTimeFrom(now()), notes: "Penerimaan {$po->number}");
                $receipt->items()->create([
                    'purchase_order_item_id' => $item->id, 'product_id' => $item->product_id, 'batch_id' => $movement->batch_id,
                    'batch_no' => $movement->batch?->batch_no, 'expired_at' => $movement->batch?->expired_at, 'location_id' => $locationId, 'qty' => $line['qty'],
                ]);
                $item->qty_received = bcadd($item->qty_received, (string) $line['qty'], 4);
                $item->save();
                $item->product->suppliers()->syncWithoutDetaching([$po->supplier_id => ['last_price' => bcdiv($item->price, $item->conversion, 2), 'last_purchased_at' => $date]]);
                $total = bcadd($total, (string) $line['qty'], 4);
            }

            $complete = $po->items->every(fn ($i) => bccomp($i->qty_received, $i->qty, 4) >= 0);
            $po->update(['status' => $complete ? PurchaseOrderStatus::Received : PurchaseOrderStatus::PartiallyReceived, 'updated_by' => auth()->id()]);
            $this->log($po, sprintf('memposting %s (%s unit, %d SKU).', $receipt->number, qty($total), collect($lines)->pluck('purchase_order_item_id')->unique()->count()), 'approved');

            return $receipt;
        });
    }
}
