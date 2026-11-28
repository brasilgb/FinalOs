<?php

namespace App\Models;

use App\Models\Concerns\HasManualId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasManualId;

    protected $fillable = [
        'equipment_id',
        'service',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

        public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }
}
