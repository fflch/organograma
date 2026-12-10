<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Setor extends Model
{
    protected $table = 'setores';
    protected $primaryKey = 'codset';
    public $incrementing = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'dtacriset' => 'date:Y-m-d',
            'dtadtvset' => 'date:Y-m-d',
        ];
    }

    public function pessoas(): HasMany
    {
        return $this->hasMany(Pessoa::class, 'codset', 'codset');
    }

    public function designacoes(): HasMany
    {
        return $this->hasMany(Designacao::class, 'codset', 'codset');
    }
}
