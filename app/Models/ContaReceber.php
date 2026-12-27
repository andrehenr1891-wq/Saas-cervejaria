<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ContaReceber extends Model
{
    use BelongsToTenant;
    protected $table = 'conta_recebers';
    protected $fillable = ['empresa_id', 'referencia', 'valor_integral', 'data_vencimento', 'status'];
}
