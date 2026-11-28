<?php

namespace App\Models;

use App\Models\Concerns\HasManualId;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasManualId;

    protected $fillable = [
        'shortname',
        'companyname',
        'cnpj',
        'logo',
        'cep',
        'state',
        'city',
        'district',
        'street',
        'number',
        'complement',
        'telephone',
        'whatsapp',
        'site',
        'email',
    ];
}
