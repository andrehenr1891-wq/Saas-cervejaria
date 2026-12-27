<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SiteConfig extends Model
{
    use BelongsToTenant;

    protected $table = 'site_configs';

    protected $fillable = [
        'empresa_id',
        'slug',
        'titulo',
        'modelo',
        'ativo',
        'config',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'config' => 'array',
    ];
}
