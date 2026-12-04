<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per instalment a repayment settled: how much of the
 * repayment went to this instalment's principal and how much to its
 * interest. Written by RepaymentService when the repayment is
 * recorded, in the same transaction; read back by reverse() so a
 * reversal restores exactly the instalments the original payment
 * settled, and by the OTR reports so on-time collection is measured
 * per instalment against its own due date.
 */
class RepaymentAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'repayment_id',
        'loan_schedule_id',
        'principal_amount',
        'interest_amount',
    ];

    protected $casts = [
        'principal_amount' => 'decimal:2',
        'interest_amount' => 'decimal:2',
    ];

    public function repayment(): BelongsTo
    {
        return $this->belongsTo(Repayment::class);
    }

    public function loanSchedule(): BelongsTo
    {
        return $this->belongsTo(LoanSchedule::class);
    }

    /**
     * Total amount of this allocation (principal + interest).
     */
    public function amount(): string
    {
        return bcadd((string) $this->principal_amount, (string) $this->interest_amount, 2);
    }
}
