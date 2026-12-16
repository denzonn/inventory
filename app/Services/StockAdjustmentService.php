<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\StockDirection;
use App\Exceptions\StockException;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\Warehouse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Dokumen Stok Masuk / Keluar manual: draft -> pending_approval -> approved -> posted (dipanggil ApprovalService di level terakhir) | cancelled. */
class StockAdjustmentService
{
    public function __construct(private StockService $stock, private DocumentNumberService $numbers) {}

    public function save(StockDirection $direction, array $data, ?StockAdjustment $doc = null, ?UploadedFile $photo = null): StockAdjustment
    {
        if ($doc && ! $doc->isDraft()) {
            throw new StockException("Dokumen {$doc->number} sudah {$doc->status->label()} dan tidak bisa diubah.");
        }

        return DB::transaction(function () use ($direction, $data, $doc, $photo) {
            $doc ??= new StockAdjustment([
                'direction' => $direction,
                'status' => DocumentStatus::Draft,
                'created_by' => auth()->id(),
                'number' => $this->numbers->next($direction->prefix(), Warehouse::with('branch')->findOrFail($data['warehouse_id'])->branch->code, Carbon::parse($data['date'])),
            ]);
            $doc->fill([
                'warehouse_id' => $data['warehouse_id'],
                'date' => $data['date'],
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
                'updated_by' => auth()->id(),
            ]);
            if ($photo) {
                $old = $doc->photo_path;
                $doc->photo_path = $photo->store('stock-adjustments', 'public');
                if ($old) {
                    DB::afterCommit(fn () => Storage::disk('public')->delete($old));
                }
            }
            $doc->save();

            $products = Product::with('units')->findMany(array_column($data['items'], 'product_id'))->keyBy('id');
            $doc->items()->delete();
            $doc->items()->createMany(array_map(function (array $item) use ($products) {
                $product = $products[$item['product_id']];
                $conversion = (int) $item['unit_id'] === $product->base_unit_id ? 1 : $product->units->firstWhere('unit_id', (int) $item['unit_id'])->conversion;

                return [
                    'product_id' => $product->id,
                    'unit_id' => $item['unit_id'],
                    'conversion' => $conversion,
                    'qty' => $item['qty'],
                    'unit_cost' => $item['unit_cost'] ?? null,
                    'batch_id' => $item['batch_id'] ?? null,
                    'batch_no' => $item['batch_no'] ?? null,
                    'expired_at' => $item['expired_at'] ?? null,
                    'location_id' => $item['location_id'] ?? null,
                ];
            }, $data['items']));

            return $doc;
        });
    }

    /** Posting dokumen yang sudah disetujui: semua item lewat StockService dalam satu transaksi (gagal satu = batal semua). */
    public function post(StockAdjustment $doc): StockAdjustment
    {
        return DB::transaction(function () use ($doc) {
            $doc = StockAdjustment::lockForUpdate()->findOrFail($doc->id);
            if ($doc->status !== DocumentStatus::Approved) {
                throw new StockException("Dokumen {$doc->number} berstatus {$doc->status->label()}; posting hanya setelah disetujui.");
            }
            $type = $doc->reason->movementType();
            $movedAt = $doc->date->copy()->setTimeFrom(now());
            $notes = $doc->reason->label().($doc->notes ? ' — '.$doc->notes : '');

            foreach ($doc->items()->with('product')->get() as $item) {
                if ($doc->direction === StockDirection::In) {
                    $movement = $this->stock->receive(
                        $doc->warehouse_id, $item->product, $item->baseQty(), $type, $doc,
                        batchNo: $item->batch_no,
                        expiredAt: $item->expired_at?->toDateString(),
                        locationId: $item->location_id,
                        unitCost: $item->unit_cost !== null ? bcdiv($item->unit_cost, $item->conversion, 2) : $item->product->cost_price,
                        movedAt: $movedAt,
                        notes: $notes,
                    );
                    $item->update(['batch_id' => $movement->batch_id]);
                } else {
                    $this->stock->issue($doc->warehouse_id, $item->product, $item->baseQty(), $type, $doc,
                        batchId: $item->batch_id, locationId: $item->location_id, movedAt: $movedAt, notes: $notes);
                }
            }

            $doc->update(['status' => DocumentStatus::Posted, 'posted_at' => now(), 'posted_by' => auth()->id()]);

            return $doc;
        });
    }

    public function cancel(StockAdjustment $doc): void
    {
        if (! $doc->isDraft()) {
            throw new StockException("Dokumen {$doc->number} sudah {$doc->status->label()} dan tidak bisa dibatalkan.");
        }
        $doc->update(['status' => DocumentStatus::Cancelled, 'updated_by' => auth()->id()]);
    }
}
