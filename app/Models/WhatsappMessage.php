<?php

namespace App\Models;

use App\Models\Concerns\HasManualId;
use Illuminate\Database\Eloquent\Model;

class WhatsappMessage extends Model
{
    use HasManualId;

    protected $fillable = [
        'generatedbudget',
        'servicecompleted',
    ];
}
