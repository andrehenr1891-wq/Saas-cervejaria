<?php

namespace App\Services;

use App\Models\SaasAdminAlerta;
use App\Models\SaasChatConversa;
use App\Models\SaasChatMensagem;
use Illuminate\Support\Facades\Schema;

class SaasChatService
{
    public function registrarSolicitacao(array $dados): ?SaasChatConversa
    {
        if (!Schema::hasTable('saas_chat_conversas') || !Schema::hasTable('saas_chat_mensagens')) {
            return null;
        }

        $conversa = SaasChatConversa::create([
            'tipo' => $dados['tipo'] ?? 'demonstracao',
            'referencia_id' => $dados['referencia_id'] ?? null,
            'nome_cervejaria' => $dados['nome_cervejaria'],
            'nome_contato' => $dados['nome_contato'],
            'email' => $dados['email'] ?? null,
            'whatsapp' => $dados['whatsapp'] ?? null,
            'cidade_uf' => $dados['cidade_uf'] ?? null,
            'assunto' => $dados['assunto'],
            'status' => 'aberto',
            'nao_lidas_admin' => 1,
            'ultima_mensagem_em' => now(),
        ]);

        SaasChatMensagem::create([
            'conversa_id' => $conversa->id,
            'remetente_tipo' => 'cliente',
            'remetente_nome' => $dados['nome_contato'],
            'mensagem' => $dados['mensagem'],
            'lida_admin' => false,
        ]);

        if (Schema::hasTable('saas_admin_alertas')) {
            SaasAdminAlerta::create([
                'tipo' => $dados['tipo'] ?? 'demonstracao',
                'titulo' => $dados['alerta_titulo'] ?? $dados['assunto'],
                'descricao' => $dados['nome_cervejaria'] . ' — ' . ($dados['whatsapp'] ?? $dados['email'] ?? ''),
                'link' => '/admin/chat?conversa=' . $conversa->id,
                'lido' => false,
            ]);
        }

        return $conversa;
    }
}