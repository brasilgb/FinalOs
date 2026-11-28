<?php

namespace App\Models;

use App\Models\Concerns\HasManualId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasManualId;

    protected $fillable = [
        'name',
        'cpf',
        'birth',
        'email',
        'cep',
        'state',
        'city',
        'district',
        'street',
        'complement',
        'number',
        'phone',
        'contactname',
        'whatsapp',
        'contactphone',
        'observations',
    ];

    /**
     * Busca por nome, contato, e-mail, CPF/CNPJ ou telefone.
     * Documentos e telefones são comparados só pelos dígitos, então
     * "529.982.247-25", "52998224725" ou "529982" encontram o mesmo cliente.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . $term . '%';
        $digits = preg_replace('/\D/', '', $term);

        return $query->where(function (Builder $q) use ($like, $digits) {
            $q->where('name', 'like', $like)
                ->orWhere('contactname', 'like', $like)
                ->orWhere('email', 'like', $like);

            // só compara dígitos com 3+ números, para "1" não trazer a base inteira
            if (strlen($digits) >= 3) {
                $digitsLike = '%' . $digits . '%';
                foreach (['cpf', 'phone', 'whatsapp', 'contactphone'] as $column) {
                    $q->orWhereRaw(self::onlyDigitsSql($column) . ' like ?', [$digitsLike]);
                }
            }
        });
    }

    /** SQL que remove a máscara de documento/telefone (funciona em MySQL e SQLite). */
    private static function onlyDigitsSql(string $column): string
    {
        $sql = "COALESCE({$column}, '')";
        foreach (['.', '-', '/', '(', ')', ' ', '+'] as $char) {
            $sql = "REPLACE({$sql}, '{$char}', '')";
        }

        return $sql;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
