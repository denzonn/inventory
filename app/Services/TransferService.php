<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Enums\TransferStatus;
use App\Exceptions\StockException;
use App\Models\Approval;
use App\Models\Product;
use App\Models\Transfer;
use App\Models\Warehouse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Transfer antar gudang (boleh beda cabang): draft -> pending_approval -> approved (ApprovalService) -> kirim (in_transit) -> terima (received) | cancelled.
 *
 * - Kirim: StockService::issue(asal, TransferOut) per item; tanpa batch = FEFO, baris item dipecah per batch yang keluar.
 * - Terima: StockService::receive(tujuan, TransferIn) dengan nomor batch & expired batch asal.
 * - Qty terima != qty kirim wajib keterangan. Selisih hanya dicatat di item (qty_sent vs qty_received): stok asal
 *   sudah berkurang saat kirim dan kekurangan TIDAK dikembalikan otomatis (dianggap hilang/rusak di perjalanan);
 *   koreksi lanjutan lewat Stok Masuk/Keluar manual atau transfer baru.
 * - Batal hanya sebelum dikirim (draft/pending/approved; barang yang sudah jalan dikembalikan dengan transfer balik).
 */
class TransferService
{
    public function __construct(private StockService $stock, private DocumentNumberService $numbers) {}

    /** Simpan draft. $data: from_warehouse_id, to_warehouse_id, date, notes, items[product_id, unit_id, qty, batch_id]. */
    public function save(array $data, ?Transfer $transfer = null): Transfer
    {
        if ($transfer && ! $transfer->isDraft()) {
            throw new StockException("Transfer {$transfer->number} sudah {$transfer->status->label()} dan tidak bisa diubah.");
        }
        if ((int) $data['from_warehouse_id'] === (int) $data['to_warehouse_id']) {
            throw new StockException('Gudang asal dan tujuan harus berbeda.');
        }

        return DB::transaction(function () use ($data, $transfer) {
            $isNew = ! $transfer;
            $transfer ??= new Transfer([
                'status' => TransferStatus::Draft,
                'created_by' => auth()->id(),
                'number' => $this->numbers->next('TRF', Warehouse::with('branch')->findOrFail($data['from_warehouse_id'])->branch->code, Carbon::parse($data['date'])),
            ]);
            $transfer->fill([
                'from_warehouse_id' => $data['from_warehouse_id'],
                'to_warehouse_id' => $data['to_warehouse_id'],
                'date' => $data['date'],
                'notes' => $data['notes'] ?? null,
                'updated_by' => auth()->id(),
            ])->save();

            $products = Product::with('units')->findMany(array_column($data['items'], 'product_id'))->keyBy('id');
            $transfer->items()->delete();
            $transfer->items()->createMany(array_map(function (array $item) use ($products) {
                $product = $products[$item['product_id']];

                return [
                    'product_id' => $product->id,
                    'unit_id' => $item['unit_id'],
                    'conversion' => (int) $item['unit_id'] === $product->base_unit_id ? 1 : $product->units->firstWhere('unit_id', (int) $item['unit_id'])->conversion,
                    'batch_id' => $item['batch_id'] ?? null,
                    'qty_sent' => $item['qty'],
                ];
            }, $data['items']));

            $this->log($transfer, $isNew ? "membuat draf transfer {$transfer->number}." : "memperbarui draf transfer {$transfer->number}.", 'muted');

            return $transfer;
        });
    }

    /** Kirim barang: stok gudang asal berkurang, status in_transit. */
    public function send(Transfer $transfer): Transfer
    {
        return DB::transaction(function () use ($transfer) {
            $transfer = Transfer::with('toWarehouse')->lockForUpdate()->findOrFail($transfer->id);
            if ($transfer->status !== TransferStatus::Approved) {
                throw new StockException("Transfer {$transfer->number} berstatus {$transfer->status->label()}; hanya transfer yang sudah disetujui yang bisa dikirim.");
            }
            $notes = "Transfer ke {$transfer->toWarehouse->name}";

            foreach ($transfer->items()->with('product')->get() as $item) {
                $movements = $this->stock->issue($transfer->from_warehouse_id, $item->product, bcmul($item->qty_sent, $item->conversion, 4),
                    MovementType::TransferOut, $transfer, batchId: $item->batch_id, notes: $notes);

                // Satu baris item per batch yang benar-benar keluar (FEFO bisa memakai beberapa batch).
                $movements->groupBy(fn ($m) => (int) $m->batch_id)->values()->each(function ($group, $n) use ($item) {
                    $qty = bcdiv(bcmul($group->reduce(fn ($c, $m) => bcadd($c, $m->qty, 4), '0'), '-1', 4), $item->conversion, 4);
                    $values = ['batch_id' => $group->first()->batch_id, 'qty_sent' => $qty];
                    $n === 0 ? $item->update($values) : $item->replicate()->fill($values)->save();
                });
            }

            $transfer->update(['status' => TransferStatus::InTransit, 'sent_at' => now(), 'sent_by' => auth()->id(), 'updated_by' => auth()->id()]);
            $this->log($transfer, "mengirim barang ke {$transfer->toWarehouse->name}.", 'progress');

            return $transfer;
        });
    }

    /**
     * Terima barang di gudang tujuan. $lines = [transfer_item_id => ['qty_received' => ?, 'notes' => ?]];
     * baris yang tidak dikirim dianggap diterima penuh.
     */
    public function receive(Transfer $transfer, array $lines = []): Transfer
    {
        return DB::transaction(function () use ($transfer, $lines) {
            $transfer = Transfer::with('fromWarehouse')->lockForUpdate()->findOrFail($transfer->id);
            if ($transfer->status !== TransferStatus::InTransit) {
                throw new StockException("Transfer {$transfer->number} tidak dalam perjalanan ({$transfer->status->label()}).");
            }
            $notes = "Transfer dari {$transfer->fromWarehouse->name}";
            $differences = [];

            foreach ($transfer->items()->with(['product', 'batch', 'unit'])->get() as $item) {
                $line = $lines[$item->id] ?? [];
                $qty = bcadd((string) ($line['qty_received'] ?? $item->qty_sent), '0', 4);
                $note = trim((string) ($line['notes'] ?? '')) ?: null;
                if (bccomp($qty, '0', 4) < 0) {
                    throw new StockException("Qty diterima {$item->product->name} tidak boleh negatif.");
                }
                if (bccomp($qty, $item->qty_sent, 4) !== 0) {
                    if (! $note) {
                        throw new StockException("Keterangan selisih wajib diisi untuk {$item->product->name}.");
                    }
                    $differences[] = sprintf('%s%s %s %s', bccomp($qty, $item->qty_sent, 4) > 0 ? '+' : '', qty(bcsub($qty, $item->qty_sent, 4)), $item->unit->code, $item->product->name);
                }
                if (bccomp($qty, '0', 4) > 0) {
                    $this->stock->receive($transfer->to_warehouse_id, $item->product, bcmul($qty, $item->conversion, 4), MovementType::TransferIn, $transfer,
                        batchNo: $item->batch?->batch_no, expiredAt: $item->batch?->expired_at?->toDateString(), unitCost: $item->product->cost_price, notes: $notes);
                }
                $item->update(['qty_received' => $qty, 'notes' => $note]);
            }

            $transfer->update(['status' => TransferStatus::Received, 'received_at' => now(), 'received_by' => auth()->id(), 'updated_by' => auth()->id()]);
            $this->log($transfer, $differences
                ? 'mencatat penerimaan dengan selisih ('.implode(', ', $differences).').'
                : 'mencatat penerimaan barang tanpa selisih.', $differences ? 'pending' : 'approved');

            return $transfer;
        });
    }

    public function cancel(Transfer $transfer): void
    {
        if (! in_array($transfer->status, [TransferStatus::Draft, TransferStatus::PendingApproval, TransferStatus::Approved], true)) {
            throw new StockException("Transfer {$transfer->number} sudah {$transfer->status->label()} dan tidak bisa dibatalkan.");
        }
        $transfer->update(['status' => TransferStatus::Cancelled, 'updated_by' => auth()->id()]);
        Approval::withdraw($transfer);
        $this->log($transfer, "membatalkan transfer {$transfer->number}.", 'rejected');
    }

    /** Catatan aktivitas yang tampil di sidebar "Aktivitas" (log_name transfer). tone = warna titik. */
    private function log(Transfer $transfer, string $description, string $tone): void
    {
        activity('transfer')->performedOn($transfer)->causedBy(auth()->user())->withProperties(['tone' => $tone])->log($description);
    }
}
