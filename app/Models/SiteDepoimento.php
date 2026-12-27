<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SiteDepoimento extends Model
{
    use BelongsToTenant;

    protected $table = 'site_depoimentos';
    protected $fillable = ['empresa_id', 'autor', 'tipo_evento', 'texto', 'nota', 'ativo'];
    protected $casts = ['ativo' => 'boolean'];
}
