<?php

namespace App\Models;

use App\Models\Concerns\HasManualId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasManualId;

    protected $fillable = [
        'customer_id',
        'equipment_id',
        'model',
        'password',
        'defect',
        'state_conservation',
        'accessories',
        'budget_description',
        'budget_value',
        'service_status',
        'delivery_forecast',
        'observations',
        'services_performed',
        'parts',
        'parts_value',
        'service_value',
        'service_cost',
        'delivery_date',
        'responsible_technician',
        'feedback',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(Image::class);
    }
}
