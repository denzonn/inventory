<?php

namespace App\Services;

use App\Enums\PurchaseOrderStatus as Status;
use App\Exceptions\StockException;
use App\Mail\PurchaseOrderMail;
use App\Models\PurchaseOrder;
use App\Models\Warehouse;
use App\Services\Concerns\HandlesOrderDocuments;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Purchase Order: draft -> approved -> sent -> partially_received -> received -> closed | cancelled.
 * Penerimaan barang: GoodsReceiptService. Fase 5 mengganti approve() dengan alur pending_approval.
 */
class PurchaseOrderService
{
    use HandlesOrderDocuments;

    public const LOG_NAME = 'purchase-order';

    public function __construct(private DocumentNumberService $numbers, private LabelService $labels) {}

    /** Simpan draft. $data: warehouse_id, supplier_id, order_date, expected_date, notes, tax_enabled, items[product_id, unit_id, qty, price, discount_percent]. */
    public function save(array $data, ?PurchaseOrder $po = null): PurchaseOrder
    {
        if ($po && ! $po->isDraft()) {
            throw new StockException("PO {$po->number} sudah {$po->status->label()} dan tidak bisa diubah.");
        }

        return DB::transaction(function () use ($data, $po) {
            $warehouse = Warehouse::with('branch')->findOrFail($data['warehouse_id']);
            $totals = self::totals($data['items'], (bool) ($data['tax_enabled'] ?? true));
            $isNew = ! $po;
            $po ??= new PurchaseOrder([
                'status' => Status::Draft,
                'created_by' => auth()->id(),
                'number' => $this->numbers->next('PO', $warehouse->branch->code, Carbon::parse($data['order_date'])),
            ]);
            $po->fill([
                'branch_id' => $warehouse->branch_id,
                'warehouse_id' => $warehouse->id,
                'supplier_id' => $data['supplier_id'],
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'tax_enabled' => (bool) ($data['tax_enabled'] ?? true),
                'updated_by' => auth()->id(),
            ] + array_diff_key($totals, ['lines' => 0]))->save();

            $po->items()->delete();
            $po->items()->createMany($this->itemRows($data['items'], $totals['lines']));
            $this->log($po, $isNew ? "membuat {$po->number}." : "memperbarui draf {$po->number}.");

            return $po;
        });
    }

    /**
     * Setujui draft (Fase 4: satu langkah oleh pemilik permission purchase-order.approve).
     * FASE 5: ganti dengan submit() -> PendingApproval dan biarkan ApprovalService memanggil status Approved.
     */
    public function approve(PurchaseOrder $po): PurchaseOrder
    {
        $this->assertStatus($po, [Status::Draft], 'disetujui');
        $po->update(['status' => Status::Approved, 'approved_at' => now(), 'approved_by' => auth()->id(), 'updated_by' => auth()->id()]);
        $this->log($po, "menyetujui {$po->number}.", 'approved');

        return $po;
    }

    /** Kirim PO ke supplier via email (PDF terlampir). Approved -> Sent; boleh kirim ulang selama belum selesai. */
    public function send(PurchaseOrder $po): PurchaseOrder
    {
        $this->assertStatus($po, [Status::Approved, Status::Sent, Status::PartiallyReceived], 'dikirim ke supplier');
        $po->loadMissing('supplier');
        if (blank($po->supplier->email)) {
            throw new StockException("Supplier {$po->supplier->name} belum memiliki email.");
        }
        Mail::to($po->supplier->email)->send(new PurchaseOrderMail($po, $this->pdf($po)->output()));
        if ($po->status === Status::Approved) {
            $po->update(['status' => Status::Sent, 'sent_at' => now(), 'updated_by' => auth()->id()]);
        }
        $this->log($po, "mengirim PO via email ke {$po->supplier->name} ({$po->supplier->email}).", 'progress');

        return $po;
    }

    /** PDF PO (cetak & lampiran email) dengan QR INV:DOC:{nomor}. */
    public function pdf(PurchaseOrder $po): \Barryvdh\DomPDF\PDF
    {
        $po->load(['supplier', 'warehouse.branch', 'items.product', 'items.unit', 'creator', 'approver']);
        $qr = LabelService::dataUri($this->labels->qrSvg(LabelService::payload('DOC', $po->number)));

        return Pdf::loadView('purchase-orders.pdf', compact('po', 'qr'))->setPaper('a4');
    }

    /** Tutup PO: tidak ada penerimaan lagi (sisa qty dianggap batal). */
    public function close(PurchaseOrder $po): PurchaseOrder
    {
        $this->assertStatus($po, [Status::PartiallyReceived, Status::Received], 'ditutup');
        $po->update(['status' => Status::Closed, 'closed_at' => now(), 'updated_by' => auth()->id()]);
        $this->log($po, "menutup {$po->number}.", 'approved');

        return $po;
    }

    /** Batal hanya sebelum ada penerimaan barang. */
    public function cancel(PurchaseOrder $po): PurchaseOrder
    {
        $this->assertStatus($po, [Status::Draft, Status::PendingApproval, Status::Approved, Status::Sent], 'dibatalkan');
        $po->update(['status' => Status::Cancelled, 'updated_by' => auth()->id()]);
        $this->log($po, "membatalkan {$po->number}.", 'rejected');

        return $po;
    }
}
