<?php

namespace App\Models;

use App\Models\Concerns\HasManualId;
use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    use HasManualId;

    protected $fillable = [
        'receivingequipment',
        'equipmentdelivery',
        'budgetissuance',
    ];
}
