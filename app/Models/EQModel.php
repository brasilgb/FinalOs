<?php

namespace App\Models;

use App\Models\Concerns\HasManualId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EQModel extends Model
{
    use HasManualId;

    protected $fillable = [
        'brand_id',
        'model',
    ];

    protected $table = 'eqmodels';

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }
}
