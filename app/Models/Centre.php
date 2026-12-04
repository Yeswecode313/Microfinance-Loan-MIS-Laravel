<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Centre extends Model
{
    use Auditable;
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'name',
        'code',
        'meeting_day',
        'meeting_time',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function collectionSheets(): HasMany
    {
        return $this->hasMany(CollectionSheet::class);
    }
}
