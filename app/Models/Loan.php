<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    use Auditable;
    use HasFactory;

    public const STATUS_APPLIED = 'applied';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_DISBURSED = 'disbursed';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARREARS = 'arrears';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_WRITTEN_OFF = 'written_off';

    public const STATUSES = [
        self::STATUS_APPLIED,
        self::STATUS_APPROVED,
        self::STATUS_DISBURSED,
        self::STATUS_ACTIVE,
        self::STATUS_ARREARS,
        self::STATUS_CLOSED,
        self::STATUS_WRITTEN_OFF,
    ];

    public const INTEREST_FLAT = 'flat';

    public const INTEREST_DECLINING = 'declining';

    protected $fillable = [
        'member_id',
        'product_id',
        'loan_no',
        'principal',
        'interest_rate',
        'interest_method',
        'term_months',
        'application_date',
        'disbursement_date',
        'status',
        'outstanding_principal',
        'outstanding_interest',
        'approved_by',
        'approved_at',
        'disbursed_by',
        'write_off_reason',
        'write_off_by',
        'closed_at',
    ];

    protected $casts = [
        'principal' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'interest_method' => 'string',
        'term_months' => 'integer',
        'application_date' => 'date',
        'disbursement_date' => 'date',
        'status' => 'string',
        'outstanding_principal' => 'decimal:2',
        'outstanding_interest' => 'decimal:2',
        'approved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected $appends = [
        'total_outstanding',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(LoanProduct::class, 'product_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(LoanSchedule::class);
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(Repayment::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function disbursedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function writeOffBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'write_off_by');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /**
     * Total amount still owed (principal + interest) as a decimal string.
     * Money is handled as bcmath strings, never floats.
     */
    public function totalOutstanding(): string
    {
        return bcadd((string) $this->outstanding_principal, (string) $this->outstanding_interest, 2);
    }

    public function getTotalOutstandingAttribute(): string
    {
        return $this->totalOutstanding();
    }
}
