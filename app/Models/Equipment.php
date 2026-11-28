<?php

namespace App\Models;

use App\Models\Concerns\HasManualId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    use HasManualId;

    protected $fillable = [
        'equipment',
    ];

    public function checklists(): HasMany
    {
        return $this->hasMany(Checklist::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

  public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
