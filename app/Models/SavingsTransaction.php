<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsTransaction extends Model
{
    use HasFactory;

    public const TYPE_DEPOSIT = 'deposit';

    public const TYPE_WITHDRAWAL = 'withdrawal';

    public const TYPE_INTEREST = 'interest';

    public const TYPES = [
        self::TYPE_DEPOSIT,
        self::TYPE_WITHDRAWAL,
        self::TYPE_INTEREST,
    ];

    protected $fillable = [
        'savings_account_id',
        'txn_date',
        'txn_type',
        'amount',
        'balance_after',
    ];

    protected $casts = [
        'txn_date' => 'date',
        'txn_type' => 'string',
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function savingsAccount(): BelongsTo
    {
        return $this->belongsTo(SavingsAccount::class);
    }
}
