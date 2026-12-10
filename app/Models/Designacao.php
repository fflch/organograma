<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Designacao extends Model
{
    protected $table = 'designacoes';
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'dtainivin' => 'date:Y-m-d',
        ];
    }

    public function setor(): BelongsTo
    {
        return $this->belongsTo(Setor::class, 'codset', 'codset');
    }
}
