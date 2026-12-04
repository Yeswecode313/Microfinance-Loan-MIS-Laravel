<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanProduct extends Model
{
    use Auditable;
    use HasFactory;

    public const INTEREST_FLAT = 'flat';

    public const INTEREST_DECLINING = 'declining';

    public const INTEREST_METHODS = [
        self::INTEREST_FLAT,
        self::INTEREST_DECLINING,
    ];

    protected $fillable = [
        'name',
        'code',
        'interest_rate',
        'interest_method',
        'min_term_months',
        'max_term_months',
        'min_amount',
        'max_amount',
        'active',
    ];

    protected $casts = [
        'interest_rate' => 'decimal:2',
        'interest_method' => 'string',
        'min_term_months' => 'integer',
        'max_term_months' => 'integer',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'active' => 'boolean',
    ];

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'product_id');
    }
}
