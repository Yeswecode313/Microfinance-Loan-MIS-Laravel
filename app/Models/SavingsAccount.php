<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SavingsAccount extends Model
{
    use Auditable;
    use HasFactory;

    public const TYPE_GENERAL = 'general';

    public const TYPE_DPS = 'dps';

    public const TYPES = [
        self::TYPE_GENERAL,
        self::TYPE_DPS,
    ];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_CLOSED,
    ];

    protected $fillable = [
        'member_id',
        'account_no',
        'account_type',
        'balance',
        'status',
    ];

    protected $casts = [
        'account_type' => 'string',
        'balance' => 'decimal:2',
        'status' => 'string',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(SavingsTransaction::class);
    }
}
