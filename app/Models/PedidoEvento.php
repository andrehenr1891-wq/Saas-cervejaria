<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PedidoEvento extends Model
{
    use BelongsToTenant;

    protected $table = 'pedidos_evento';

    protected $fillable = [
        'empresa_id', 'site_solicitacao_id', 'cliente_id',
        'cliente_nome', 'cliente_telefone', 'cliente_email',
        'codigo_publico', 'token_aprovacao', 'status',
        'data_evento', 'data_retirada_prevista', 'endereco_evento',
        'litros_solicitados', 'valor_total', 'custo_estimado',
        'observacoes', 'aprovado_em',
    ];

    protected $casts = [
        'data_evento' => 'date',
        'data_retirada_prevista' => 'date',
        'aprovado_em' => 'datetime',
        'litros_solicitados' => 'float',
        'valor_total' => 'float',
        'custo_estimado' => 'float',
    ];

    public function reservas()
    {
        return $this->hasMany(Reserva::class, 'pedido_evento_id');
    }

    public function movimentacoes()
    {
        return $this->hasMany(Movimentacao::class, 'pedido_evento_id');
    }
}
