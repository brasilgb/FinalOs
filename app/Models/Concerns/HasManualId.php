<?php

namespace App\Models\Concerns;

/**
 * Para tabelas cujo `id` não é auto-incremento: gera o próximo id
 * (maior id + 1) automaticamente ao criar o registro.
 */
trait HasManualId
{
    public function initializeHasManualId(): void
    {
        $this->incrementing = false;
        $this->keyType = 'int';
    }

    protected static function bootHasManualId(): void
    {
        static::creating(function ($model) {
            if (empty($model->getKey())) {
                $model->setAttribute($model->getKeyName(), ((int) static::query()->max($model->getKeyName())) + 1);
            }
        });
    }
}
