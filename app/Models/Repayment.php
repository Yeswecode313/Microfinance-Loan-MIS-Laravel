<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Repayment extends Model
{
    use Auditable;
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'collection_sheet_id',
        'payment_date',
        'amount',
        'principal_part',
        'interest_part',
        'collected_by',
        'receipt_no',
        'reversed_at',
        'reversal_of_id',
        'reversal_reason',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
        'principal_part' => 'decimal:2',
        'interest_part' => 'decimal:2',
        'reversed_at' => 'datetime',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function collectionSheet(): BelongsTo
    {
        return $this->belongsTo(CollectionSheet::class);
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    /**
     * How this repayment was split across instalments — one row per
     * instalment settled, with the principal / interest split.
     * Reversal entries carry no allocations of their own.
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(RepaymentAllocation::class);
    }

    public function reversals(): HasMany
    {
        return $this->hasMany(self::class, 'reversal_of_id');
    }

    public function isReversed(): bool
    {
        return $this->reversed_at !== null;
    }
}
