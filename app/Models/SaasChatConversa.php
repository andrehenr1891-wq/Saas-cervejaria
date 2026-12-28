<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasChatConversa extends Model
{
    protected $table = 'saas_chat_conversas';

    protected $fillable = [
        'tipo', 'referencia_id', 'nome_cervejaria', 'nome_contato', 'email',
        'whatsapp', 'cidade_uf', 'assunto', 'status', 'nao_lidas_admin', 'ultima_mensagem_em',
    ];

    protected $casts = [
        'nao_lidas_admin' => 'integer',
        'ultima_mensagem_em' => 'datetime',
    ];

    public function mensagens()
    {
        return $this->hasMany(SaasChatMensagem::class, 'conversa_id')->orderBy('id');
    }
}