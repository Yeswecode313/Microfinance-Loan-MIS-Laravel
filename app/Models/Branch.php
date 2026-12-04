<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * A branch office of the organisation.
 *
 * Note on loans: the path Branch -> Centre -> Member -> Loan is two hops,
 * so it cannot be expressed as a single hasManyThrough (members carry no
 * branch_id). Query loans through members instead, e.g.
 * Loan::whereHas('member.centre', fn ($q) => $q->where('branch_id', $id)).
 */
class Branch extends Model
{
    use Auditable;
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'address',
        'phone',
    ];

    public function centres(): HasMany
    {
        return $this->hasMany(Centre::class);
    }

    public function members(): HasManyThrough
    {
        return $this->hasManyThrough(Member::class, Centre::class);
    }

    public function branchTargets(): HasMany
    {
        return $this->hasMany(BranchTarget::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function receiptSequences(): HasMany
    {
        return $this->hasMany(ReceiptSequence::class);
    }
}
