<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Dominio extends Model
{
    use BelongsToTenant;

    protected $table = 'dominios';

    protected $fillable = [
        'empresa_id',
        'host',
        'tipo',
        'token_verificacao',
        'situacao',
        'principal',
        'redirecionar_www',
        'verificado_em',
    ];

    protected $casts = [
        'principal' => 'boolean',
        'redirecionar_www' => 'boolean',
        'verificado_em' => 'datetime',
    ];

    public function isVerificado(): bool
    {
        return $this->situacao === 'verificado';
    }
}
