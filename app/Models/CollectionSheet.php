<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectionSheet extends Model
{
    use Auditable;
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_FINAL = 'final';

    public const STATUS_POSTED = 'posted';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_FINAL,
        self::STATUS_POSTED,
    ];

    protected $fillable = [
        'centre_id',
        'collection_date',
        'prepared_by',
        'status',
        'posted_at',
        'posted_by',
    ];

    protected $casts = [
        'collection_date' => 'date',
        'status' => 'string',
        'posted_at' => 'datetime',
    ];

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(Repayment::class);
    }
}
