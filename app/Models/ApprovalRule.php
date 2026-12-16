<?php

namespace App\Models;

use App\Enums\ApprovalDocumentType;
use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Aturan approval: berlaku bila nominal > min_amount (min 0 = mulai dari 0) dan <= max_amount (null = tanpa batas). */
class ApprovalRule extends Model
{
    use LogsChanges;

    protected $fillable = ['document_type', 'branch_id', 'min_amount', 'max_amount', 'is_active'];

    protected function casts(): array
    {
        return [
            'document_type' => ApprovalDocumentType::class,
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** Kolom "Range Nominal": "Rp 0 – 10.000.000", "> Rp 10.000.000", "Semua nominal". */
    public function rangeLabel(): string
    {
        $min = (float) $this->min_amount;
        if ($min == 0) {
            return $this->max_amount === null ? 'Semua nominal' : 'Rp 0 – '.rupiah($this->max_amount, false);
        }

        return '> '.rupiah($min).($this->max_amount === null ? '' : ' – '.rupiah($this->max_amount, false));
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ApprovalRuleStep::class)->orderBy('level');
    }
}
