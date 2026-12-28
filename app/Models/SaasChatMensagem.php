<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasChatMensagem extends Model
{
    protected $table = 'saas_chat_mensagens';

    protected $fillable = [
        'conversa_id', 'remetente_tipo', 'remetente_nome', 'mensagem', 'lida_admin',
    ];

    protected $casts = [
        'lida_admin' => 'boolean',
    ];

    public function conversa()
    {
        return $this->belongsTo(SaasChatConversa::class, 'conversa_id');
    }
}