<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaasPedidoAdesao extends Model
{
    protected $table = 'saas_pedidos_adesao';

    protected $fillable = [
        'plano_id',
        'cupom_id',
        'razao_social',
        'nome_fantasia',
        'cpf_cnpj',
        'email',
        'whatsapp',
        'cidade_uf',
        'valor_final',
        'status',
        'token_ativacao',
        'gateway_provedor',
        'gateway_referencia',
        'gateway_checkout_url',
        'empresa_id',
        'aprovado_por_usuario_id',
        'observacao_admin',
        'ativado_em',
    ];

    protected $casts = [
        'valor_final' => 'float',
        'ativado_em' => 'datetime',
    ];

    public function plano(): BelongsTo
    {
        return $this->belongsTo(Plano::class, 'plano_id');
    }

    public function cupom(): BelongsTo
    {
        return $this->belongsTo(SaasCupom::class, 'cupom_id');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
