<?php

namespace App\Services;

use App\Models\Assinatura;
use App\Models\Empresa;
use App\Models\PlanoEmpresa;
use App\Models\SaasConfig;
use App\Models\SaasLead;
use App\Models\SaasWhatsappAutomacao;
use App\Models\SaasWhatsappDisparo;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class WhatsappAutomacaoService
{
    public const EVENTOS_PADRAO = [
        'lead_boas_vindas' => [
            'titulo' => 'Boas-vindas para Novo Lead (Webhook WhatsApp)',
            'dias_antes' => 0,
            'mensagem_template' => "Olá, {nome}! Bem-vindo(a) à LughBier 🍺\nRecebemos seu contato! Conheça nossos planos (Básico Gratuito, Eventos, Completo e Enterprise IoT) em: {link_assinatura}",
        ],
        'basico_ativado' => [
            'titulo' => 'Ativação do Plano Básico (Login + Senha Temporária)',
            'dias_antes' => 0,
            'mensagem_template' => "Olá, {nome}! Sua conta da cervejaria {cervejaria} no plano {plano} foi ativada na LughBier.\nLogin: {login}\nSenha temporária: {senha_temporaria}\nAcesse {link_acesso} (troca de senha obrigatória no 1º acesso).",
        ],
        'basico_vencendo_3d' => [
            'titulo' => 'Convite de Assinatura (3 dias antes do fim do Plano Básico)',
            'dias_antes' => 3,
            'mensagem_template' => "Olá, {nome}! Faltam poucos dias para encerrar o período do Plano Básico da cervejaria {cervejaria} ({data_vencimento}).\nAssine um plano pago da LughBier e libere recursos avançados: {link_assinatura}",
        ],
        'plano_pago_boas_vindas' => [
            'titulo' => 'Boas-vindas Planos Eventos, Completo e Enterprise IoT',
            'dias_antes' => 0,
            'mensagem_template' => "Parabéns, {nome}! A cervejaria {cervejaria} agora faz parte da LughBier no plano {plano} 🚀\nSeu login de acesso: {login}\nAcesse seu painel agora: {link_acesso}",
        ],
        'renovacao_3d' => [
            'titulo' => 'Lembrete de Renovação (3 dias antes — Plano Não Recorrente)',
            'dias_antes' => 3,
            'mensagem_template' => "Olá, {nome}! A assinatura do plano {plano} da cervejaria {cervejaria} vence em {data_vencimento}.\nComo a renovação automática não está ativa, renove em 1 clique para evitar interrupções: {link_assinatura}",
        ],
    ];

    public function garantirTemplatesPadrao(): void
    {
        if (!Schema::hasTable('saas_whatsapp_automacoes')) {
            return;
        }

        foreach (self::EVENTOS_PADRAO as $evento => $def) {
            SaasWhatsappAutomacao::firstOrCreate(
                ['evento' => $evento],
                [
                    'titulo' => $def['titulo'],
                    'ativo' => true,
                    'mensagem_template' => $def['mensagem_template'],
                    'dias_antes' => $def['dias_antes'],
                ]
            );
        }
    }

    public function configuracaoApi(): array
    {
        $webhookToken = (string) SaasConfig::obter('wa_webhook_token', '');
        if ($webhookToken === '' && Schema::hasTable('saas_configuracoes')) {
            $webhookToken = Str::random(32);
            SaasConfig::definir('wa_webhook_token', $webhookToken);
        }

        return [
            'provedor' => (string) SaasConfig::obter('wa_api_provedor', 'dry_run'),
            'url' => (string) SaasConfig::obter('wa_api_url', ''),
            'instancia' => (string) SaasConfig::obter('wa_api_instancia', ''),
            'tem_token' => !empty(SaasConfig::obter('wa_api_token_enc', '')),
            'webhook_token' => $webhookToken,
        ];
    }

    public function salvarConfiguracaoApi(array $dados): void
    {
        SaasConfig::definir('wa_api_provedor', $dados['provedor'] ?? 'dry_run');
        SaasConfig::definir('wa_api_url', trim((string) ($dados['url'] ?? '')));
        SaasConfig::definir('wa_api_instancia', trim((string) ($dados['instancia'] ?? '')));

        if (!empty($dados['token'])) {
            SaasConfig::definir('wa_api_token_enc', Crypt::encryptString((string) $dados['token']));
        }
        if (!empty($dados['webhook_token'])) {
            SaasConfig::definir('wa_webhook_token', trim((string) $dados['webhook_token']));
        }
    }

    private function obterTokenDescriptografado(): string
    {
        $enc = (string) SaasConfig::obter('wa_api_token_enc', '');
        if ($enc === '') {
            return '';
        }
        try {
            return Crypt::decryptString($enc);
        } catch (\Throwable) {
            return '';
        }
    }

    public static function normalizarTelefone(?string $telefone): string
    {
        $digits = preg_replace('/\D/', '', (string) $telefone) ?? '';
        if ($digits === '') {
            return '';
        }
        if (strlen($digits) >= 10 && strlen($digits) <= 11) {
            $digits = '55' . $digits;
        }
        return $digits;
    }

    public function disparar(
        string $evento,
        ?string $telefone,
        array $variaveis = [],
        array $contexto = [],
        ?string $chaveIdempotencia = null
    ): ?SaasWhatsappDisparo {
        if (!Schema::hasTable('saas_whatsapp_automacoes') || !Schema::hasTable('saas_whatsapp_disparos')) {
            return null;
        }

        $tel = self::normalizarTelefone($telefone);
        if ($tel === '') {
            return null;
        }

        $this->garantirTemplatesPadrao();
        $tpl = SaasWhatsappAutomacao::where('evento', $evento)->first();
        if (!$tpl || !$tpl->ativo) {
            return null;
        }

        $chave = $chaveIdempotencia ?: ($evento . '_' . Str::uuid());
        if ($chaveIdempotencia !== null && SaasWhatsappDisparo::where('chave_idempotencia', $chave)->exists()) {
            return null;
        }

        $defaults = [
            '{nome}' => $variaveis['nome'] ?? 'Parceiro(a)',
            '{cervejaria}' => $variaveis['cervejaria'] ?? 'sua cervejaria',
            '{plano}' => $variaveis['plano'] ?? 'LughBier',
            '{login}' => $variaveis['login'] ?? '',
            '{senha_temporaria}' => $variaveis['senha_temporaria'] ?? '',
            '{link_acesso}' => $variaveis['link_acesso'] ?? url('/login'),
            '{link_assinatura}' => $variaveis['link_assinatura'] ?? url('/#planos'),
            '{data_vencimento}' => $variaveis['data_vencimento'] ?? '',
        ];

        $mensagemEnvio = strtr($tpl->mensagem_template, $defaults);

        $defaultsMascarados = $defaults;
        if ($defaultsMascarados['{senha_temporaria}'] !== '') {
            $defaultsMascarados['{senha_temporaria}'] = '***';
        }
        $mensagemResumo = strtr($tpl->mensagem_template, $defaultsMascarados);

        $cfg = $this->configuracaoApi();
        $provedor = $cfg['provedor'] ?: 'dry_run';
        $disparo = SaasWhatsappDisparo::create([
            'empresa_id' => $contexto['empresa_id'] ?? null,
            'lead_id' => $contexto['lead_id'] ?? null,
            'assinatura_id' => $contexto['assinatura_id'] ?? null,
            'evento' => $evento,
            'chave_idempotencia' => $chave,
            'telefone' => $tel,
            'mensagem_resumo' => $mensagemResumo,
            'provedor' => $provedor,
            'status' => 'pendente',
        ]);

        return $this->enviarRegistro($disparo, $mensagemEnvio);
    }

    public function reenviar(SaasWhatsappDisparo $disparo): SaasWhatsappDisparo
    {
        return $this->enviarRegistro($disparo, $disparo->mensagem_resumo);
    }

    private function enviarRegistro(SaasWhatsappDisparo $disparo, string $texto): SaasWhatsappDisparo
    {
        $cfg = $this->configuracaoApi();
        $provedor = $cfg['provedor'] ?: 'dry_run';
        $token = $this->obterTokenDescriptografado();
        $url = rtrim((string) $cfg['url'], '/');
        $instancia = (string) $cfg['instancia'];

        if ($provedor === 'dry_run' || $url === '' || $token === '') {
            $disparo->provedor = $provedor;
            $disparo->status = 'simulado';
            $disparo->resposta_api = 'Modo simulado/fila (configure URL e token da API em /admin/whatsapp para envio real).';
            $disparo->enviado_em = now();
            $disparo->save();
            return $disparo;
        }

        try {
            if ($provedor === 'meta_cloud') {
                $resp = Http::withToken($token)->timeout(10)->post("{$url}/{$instancia}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $disparo->telefone,
                    'type' => 'text',
                    'text' => ['body' => $texto],
                ]);
            } elseif ($provedor === 'zapi') {
                $resp = Http::withHeaders(['Client-Token' => $token])->timeout(10)->post("{$url}/instances/{$instancia}/send-text", [
                    'phone' => $disparo->telefone,
                    'message' => $texto,
                ]);
            } else {
                // evolution_api
                $resp = Http::withHeaders(['apikey' => $token])->timeout(10)->post("{$url}/message/sendText/{$instancia}", [
                    'number' => $disparo->telefone,
                    'text' => $texto,
                ]);
            }

            $disparo->status = $resp->successful() ? 'enviado' : 'falha';
            $disparo->resposta_api = mb_substr($resp->body(), 0, 500);
            $disparo->enviado_em = $resp->successful() ? now() : null;
        } catch (\Throwable $e) {
            $disparo->status = 'falha';
            $disparo->resposta_api = mb_substr($e->getMessage(), 0, 500);
        }

        $disparo->save();
        return $disparo;
    }

    public function processarWebhookLead(array $payload, SaasChatService $chat): array
    {
        $telefoneRaw = (string) ($payload['telefone'] ?? $payload['from'] ?? $payload['phone'] ?? data_get($payload, 'data.key.remoteJid', ''));
        $telefone = self::normalizarTelefone(explode('@', $telefoneRaw)[0]);
        $nome = trim((string) ($payload['nome'] ?? $payload['pushName'] ?? data_get($payload, 'data.pushName', 'Contato WhatsApp')));
        $mensagem = trim((string) ($payload['mensagem'] ?? $payload['text'] ?? data_get($payload, 'data.message.conversation', 'Olá, gostaria de informações sobre a LughBier.')));

        if ($telefone === '') {
            return ['ok' => false, 'motivo' => 'Telefone ausente no payload.'];
        }

        $lead = SaasLead::where('whatsapp', $telefone)->first();
        $novoLead = false;
        if (!$lead) {
            $lead = SaasLead::create([
                'nome_cervejaria' => $nome !== '' ? $nome : ('WhatsApp ' . $telefone),
                'responsavel' => $nome !== '' ? $nome : 'Contato WhatsApp',
                'whatsapp' => $telefone,
                'origem_utm' => 'whatsapp_automacao',
                'status' => 'novo',
                'observacoes' => mb_substr($mensagem, 0, 500),
            ]);
            $novoLead = true;
        }

        $chat->registrarSolicitacao([
            'tipo' => 'whatsapp_lead',
            'referencia_id' => $lead->id,
            'nome_cervejaria' => $lead->nome_cervejaria,
            'nome_contato' => $lead->responsavel,
            'whatsapp' => $telefone,
            'assunto' => 'Lead automático via WhatsApp',
            'alerta_titulo' => 'Novo Lead WhatsApp: ' . $lead->nome_cervejaria,
            'mensagem' => $mensagem,
        ]);

        $disparo = $this->disparar(
            'lead_boas_vindas',
            $telefone,
            [
                'nome' => $lead->responsavel,
                'cervejaria' => $lead->nome_cervejaria,
                'link_assinatura' => url('/#planos'),
            ],
            ['lead_id' => $lead->id],
            'lead_boas_vindas_' . $lead->id
        );

        return ['ok' => true, 'novo_lead' => $novoLead, 'lead_id' => $lead->id, 'disparo_id' => $disparo?->id];
    }

    public function executarReguaD3(): array
    {
        if (!Schema::hasTable('saas_whatsapp_automacoes') || !Schema::hasTable('saas_whatsapp_disparos')) {
            return ['basico_enviados' => 0, 'renovacao_enviados' => 0];
        }

        $this->garantirTemplatesPadrao();
        $hoje = now()->toDateString();

        $basicoEnviados = 0;
        $tplBasico = SaasWhatsappAutomacao::where('evento', 'basico_vencendo_3d')->first();
        if ($tplBasico && $tplBasico->ativo) {
            $limiteBasico = now()->addDays(max(1, (int) $tplBasico->dias_antes))->toDateString();
            $planosEmp = PlanoEmpresa::withoutGlobalScopes()
                ->with(['plano', 'empresa'])
                ->whereBetween('expiracao', [$hoje, $limiteBasico])
                ->get();

            foreach ($planosEmp as $pe) {
                $emp = $pe->empresa;
                $plano = $pe->plano;
                if (!$emp || !$emp->status || $emp->eh_plataforma || !$plano || !$plano->ehGratuito()) {
                    continue;
                }
                if (Assinatura::where('empresa_id', $emp->id)->where('status', 'ativa')->exists()) {
                    continue;
                }

                $chave = "basico_3d_emp_{$emp->id}_{$pe->expiracao}";
                $d = $this->disparar('basico_vencendo_3d', $emp->telefone, [
                    'nome' => $emp->nome_fantasia ?: $emp->razao_social,
                    'cervejaria' => $emp->nome_fantasia ?: $emp->razao_social,
                    'plano' => $plano->nome,
                    'data_vencimento' => $pe->expiracao,
                    'link_assinatura' => url('/#planos'),
                ], ['empresa_id' => $emp->id], $chave);
                if ($d) {
                    $basicoEnviados++;
                }
            }
        }

        $renovacaoEnviados = 0;
        $tplRenov = SaasWhatsappAutomacao::where('evento', 'renovacao_3d')->first();
        if ($tplRenov && $tplRenov->ativo) {
            $limiteRenov = now()->addDays(max(1, (int) $tplRenov->dias_antes))->toDateString();
            $assinaturas = Assinatura::with(['plano', 'empresa'])
                ->where('status', 'ativa')
                ->where('renovacao_automatica', false)
                ->whereBetween('proxima_cobranca', [$hoje, $limiteRenov])
                ->get();

            foreach ($assinaturas as $ass) {
                $emp = $ass->empresa;
                $plano = $ass->plano;
                if (!$emp || !$emp->status || $emp->eh_plataforma || !$plano || $plano->ehGratuito()) {
                    continue;
                }

                $chave = "renovacao_3d_ass_{$ass->id}_{$ass->proxima_cobranca}";
                $d = $this->disparar('renovacao_3d', $emp->telefone, [
                    'nome' => $emp->nome_fantasia ?: $emp->razao_social,
                    'cervejaria' => $emp->nome_fantasia ?: $emp->razao_social,
                    'plano' => $plano->nome,
                    'data_vencimento' => (string) $ass->proxima_cobranca,
                    'link_assinatura' => url('/contratar/' . ($plano->slug ?: $plano->id)),
                ], ['empresa_id' => $emp->id, 'assinatura_id' => $ass->id], $chave);
                if ($d) {
                    $renovacaoEnviados++;
                }
            }
        }

        return ['basico_enviados' => $basicoEnviados, 'renovacao_enviados' => $renovacaoEnviados];
    }
}
