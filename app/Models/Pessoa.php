<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pessoa extends Model
{
    protected $table = 'pessoas';
    protected $guarded = [];

    public function setor(): BelongsTo
    {
        return $this->belongsTo(Setor::class, 'codset', 'codset');
    }
}
