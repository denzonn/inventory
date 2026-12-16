<?php

namespace App\Services;

use App\Enums\SalesOrderStatus as Status;
use App\Exceptions\StockException;
use App\Models\Approval;
use App\Models\SalesOrder;
use App\Models\Warehouse;
use App\Services\Concerns\HandlesOrderDocuments;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sales Order: draft -> pending_approval -> approved (stok direservasi, ApprovalService level terakhir) -> picking -> partially_delivered -> delivered -> closed | cancelled.
 * Reservasi per produk di gudang asal (StockService::reserve tanpa batch) sebesar sisa qty belum dikirim; pengiriman: DeliveryService.
 */
class SalesOrderService
{
    use HandlesOrderDocuments;

    public const LOG_NAME = 'sales-order';

    public function __construct(private StockService $stock, private DocumentNumberService $numbers) {}

    /** Simpan draft. $data: warehouse_id, customer_id, order_date, ship_date, ship_address, notes, tax_enabled, items[product_id, unit_id, qty, price, discount_percent]. */
    public function save(array $data, ?SalesOrder $so = null): SalesOrder
    {
        if ($so && ! $so->isDraft()) {
            throw new StockException("SO {$so->number} sudah {$so->status->label()} dan tidak bisa diubah.");
        }

        return DB::transaction(function () use ($data, $so) {
            $warehouse = Warehouse::with('branch')->findOrFail($data['warehouse_id']);
            $totals = self::totals($data['items'], (bool) ($data['tax_enabled'] ?? true));
            $isNew = ! $so;
            $so ??= new SalesOrder([
                'status' => Status::Draft,
                'created_by' => auth()->id(),
                'number' => $this->numbers->next('SO', $warehouse->branch->code, Carbon::parse($data['order_date'])),
            ]);
            $so->fill([
                'branch_id' => $warehouse->branch_id,
                'warehouse_id' => $warehouse->id,
                'customer_id' => $data['customer_id'],
                'order_date' => $data['order_date'],
                'ship_date' => $data['ship_date'] ?? null,
                'ship_address' => $data['ship_address'] ?? null,
                'notes' => $data['notes'] ?? null,
                'tax_enabled' => (bool) ($data['tax_enabled'] ?? true),
                'updated_by' => auth()->id(),
            ] + array_diff_key($totals, ['lines' => 0]))->save();

            $so->items()->delete();
            $so->items()->createMany($this->itemRows($data['items'], $totals['lines']));
            $this->log($so, $isNew ? "membuat {$so->number}." : "memperbarui draf {$so->number}.");

            return $so;
        });
    }

    /** Callback ApprovalService saat level terakhir disetujui: reservasi stok (gagal satu produk = batal semua) + status Approved. */
    public function approve(SalesOrder $so, ?int $approverId = null): SalesOrder
    {
        return DB::transaction(function () use ($so, $approverId) {
            SalesOrder::whereKey($so->id)->lockForUpdate()->firstOrFail(); // kunci dokumen, lalu muat ulang instance pemanggil
            $so->refresh()->load('items.product', 'items.unit');
            $this->assertStatus($so, [Status::PendingApproval], 'disetujui');
            $total = '0';
            foreach ($so->items as $item) {
                $base = bcmul($item->qty, $item->conversion, 4);
                $this->stock->reserve($so->warehouse_id, $item->product, $base);
                $total = bcadd($total, $base, 4);
            }
            $so->update(['status' => Status::Approved, 'approved_at' => now(), 'approved_by' => $approverId, 'updated_by' => auth()->id()]);
            $this->log($so, 'mereservasi stok '.qty($total).' unit.', 'approved');

            return $so;
        });
    }

    public function startPicking(SalesOrder $so): SalesOrder
    {
        $this->assertStatus($so, [Status::Approved], 'dipicking');
        $so->update(['status' => Status::Picking, 'picking_at' => now(), 'updated_by' => auth()->id()]);
        $this->log($so, 'memulai proses picking.', 'progress');

        return $so;
    }

    /** Tutup SO: sisa yang belum dikirim dilepas dari reservasi. */
    public function close(SalesOrder $so): SalesOrder
    {
        return $this->finish($so, [Status::PartiallyDelivered, Status::Delivered], Status::Closed, 'ditutup', 'menutup');
    }

    /** Batal sebelum ada pengiriman; reservasi dilepas. */
    public function cancel(SalesOrder $so): SalesOrder
    {
        return $this->finish($so, [Status::Draft, Status::PendingApproval, Status::Approved, Status::Picking], Status::Cancelled, 'dibatalkan', 'membatalkan');
    }

    private function finish(SalesOrder $so, array $allowed, Status $to, string $action, string $verb): SalesOrder
    {
        return DB::transaction(function () use ($so, $allowed, $to, $action, $verb) {
            SalesOrder::whereKey($so->id)->lockForUpdate()->firstOrFail(); // kunci dokumen, lalu muat ulang instance pemanggil
            $so->refresh()->load('items.product');
            $this->assertStatus($so, $allowed, $action);
            $released = '0';
            if ($so->status->deliverable()) {
                foreach ($so->items as $item) {
                    $base = bcmul($item->remaining(), $item->conversion, 4);
                    if (bccomp($base, '0', 4) > 0) {
                        $this->stock->release($so->warehouse_id, $item->product, $base);
                        $released = bcadd($released, $base, 4);
                    }
                }
            }
            $so->update(['status' => $to, 'closed_at' => $to === Status::Closed ? now() : null, 'updated_by' => auth()->id()]);
            Approval::withdraw($so);
            $this->log($so, "{$verb} {$so->number}".(bccomp($released, '0', 4) > 0 ? '; reservasi '.qty($released).' unit dilepas.' : '.'), $to === Status::Closed ? 'approved' : 'rejected');

            return $so;
        });
    }
}
