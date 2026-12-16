<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\MovementType;
use App\Enums\SalesOrderStatus;
use App\Exceptions\StockException;
use App\Models\Delivery;
use App\Models\SalesOrder;
use App\Services\Concerns\HandlesOrderDocuments;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pengiriman (surat jalan SJ/...) dari SO: langsung diposting. Per baris: release() reservasi lalu
 * issue(SalesDelivery, batchId) — tanpa batch = FEFO; batch expired ditolak oleh StockService.
 */
class DeliveryService
{
    use HandlesOrderDocuments;

    public const LOG_NAME = 'sales-order';

    public function __construct(private StockService $stock, private DocumentNumberService $numbers) {}

    /** $data: delivered_at, notes, lines[sales_order_item_id, qty, batch_id]. Baris qty 0 diabaikan. */
    public function deliver(SalesOrder $so, array $data): Delivery
    {
        return DB::transaction(function () use ($so, $data) {
            SalesOrder::whereKey($so->id)->lockForUpdate()->firstOrFail(); // kunci dokumen, lalu muat ulang instance pemanggil
            $so->refresh()->load(['items.product', 'branch', 'customer']);
            if (! $so->status->deliverable()) {
                throw new StockException("SO {$so->number} berstatus {$so->status->label()} dan tidak bisa dikirim.");
            }
            $lines = array_values(array_filter($data['lines'] ?? [], fn ($l) => bccomp((string) ($l['qty'] ?? 0), '0', 4) > 0));
            if (! $lines) {
                throw new StockException('Isi qty kirim minimal pada satu item.');
            }
            $items = $so->items->keyBy('id');
            foreach (collect($lines)->groupBy('sales_order_item_id') as $itemId => $group) {
                $item = $items[$itemId] ?? throw new StockException('Item tidak termasuk dalam SO ini.');
                $sum = $group->reduce(fn ($c, $l) => bcadd($c, (string) $l['qty'], 4), '0');
                if (bccomp($sum, $item->remaining(), 4) > 0) {
                    throw new StockException(sprintf('Qty kirim %s (%s) melebihi sisa SO (%s).', $item->product->name, qty($sum), qty($item->remaining())));
                }
            }

            $date = Carbon::parse($data['delivered_at']);
            $delivery = $so->deliveries()->create([
                'number' => $this->numbers->next('SJ', $so->branch->code, $date),
                'warehouse_id' => $so->warehouse_id,
                'delivered_at' => $date,
                'status' => DocumentStatus::Posted,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $total = '0';
            foreach ($lines as $line) {
                $item = $items[$line['sales_order_item_id']];
                $base = bcmul((string) $line['qty'], $item->conversion, 4);
                $this->stock->release($so->warehouse_id, $item->product, $base);
                $movements = $this->stock->issue($so->warehouse_id, $item->product, $base, MovementType::SalesDelivery, $delivery,
                    batchId: filled($line['batch_id'] ?? null) ? (int) $line['batch_id'] : null, movedAt: $date->copy()->setTimeFrom(now()), notes: "Pengiriman {$so->number} ke {$so->customer->name}");
                foreach ($movements->groupBy(fn ($m) => (int) $m->batch_id) as $group) {
                    $delivery->items()->create([
                        'sales_order_item_id' => $item->id, 'product_id' => $item->product_id, 'batch_id' => $group->first()->batch_id,
                        'qty' => bcdiv(bcmul($group->reduce(fn ($c, $m) => bcadd($c, $m->qty, 4), '0'), '-1', 4), $item->conversion, 4),
                    ]);
                }
                $item->qty_delivered = bcadd($item->qty_delivered, (string) $line['qty'], 4);
                $item->save();
                $total = bcadd($total, (string) $line['qty'], 4);
            }

            $complete = $so->items->every(fn ($i) => bccomp($i->qty_delivered, $i->qty, 4) >= 0);
            $so->update(['status' => $complete ? SalesOrderStatus::Delivered : SalesOrderStatus::PartiallyDelivered, 'updated_by' => auth()->id()]);
            $this->log($so, sprintf('mengirim surat jalan %s (%s unit).', $delivery->number, qty($total)), 'approved');

            return $delivery;
        });
    }
}
