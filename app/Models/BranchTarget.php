<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchTarget extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'period',
        'target_disbursement',
        'target_collection',
        'target_new_members',
        'target_savings',
        'created_by',
    ];

    protected $casts = [
        'target_disbursement' => 'decimal:2',
        'target_collection' => 'decimal:2',
        'target_new_members' => 'integer',
        'target_savings' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
