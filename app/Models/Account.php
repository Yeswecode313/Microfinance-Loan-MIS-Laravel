<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use HasFactory;

    public const TYPE_ASSET = 'asset';

    public const TYPE_LIABILITY = 'liability';

    public const TYPE_INCOME = 'income';

    public const TYPE_EXPENSE = 'expense';

    public const TYPE_EQUITY = 'equity';

    public const TYPES = [
        self::TYPE_ASSET,
        self::TYPE_LIABILITY,
        self::TYPE_INCOME,
        self::TYPE_EXPENSE,
        self::TYPE_EQUITY,
    ];

    protected $fillable = [
        'code',
        'name',
        'type',
        'is_system',
    ];

    protected $casts = [
        'type' => 'string',
        'is_system' => 'boolean',
    ];

    public function debitEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'debit_account_id');
    }

    public function creditEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'credit_account_id');
    }
}
